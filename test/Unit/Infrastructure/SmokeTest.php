<?php

/**
 * The file is part of the "webifycms/app", WebifyCMS extension package.
 *
 * @see https://webifycms.com
 *
 * @copyright Copyright (c) 2023 - Present WebifyCMS
 * @license https://webifycms.com/license
 * @author Mohammed Shifreen <mshifreen@gmail.com>
 */
declare(strict_types=1);

namespace App\Test\Unit\Infrastructure;

use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\{CoversNothing, Test};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Webify\Base\Infrastructure\Container\PhpDiBuilder;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Contract\Template\Layout;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\{Application, Config};

/**
 * Smoke tests over the booted application.
 *
 * These boot the real container from `config/config.php` and dispatch real
 * requests, so they are the only tests in the package that exercise the wiring
 * as a whole: a view resolved through the global ladder, the chrome it is
 * wrapped in, and the document the error handler produces when nothing matches.
 *
 * Black-box on purpose: the assertions are on markers each owner writes into the
 * document — the theme's doctype, the theme's inlined icon sprite, the app's
 * error copy — and never on hashed asset filenames or on which file a source
 * happened to supply. Each case also renders the same view bare (`Layout::None`)
 * to pin down what the chrome contributes, so the wrapped-document assertion
 * cannot pass on the view's own markup.
 *
 * The container is booted once for the three cases: booting publishes the
 * configured assets and, in production, compiles the container into
 * `runtime/cache`, so it is a side effect worth paying for once.
 *
 * @internal
 */
#[CoversNothing]
final class SmokeTest extends TestCase
{
	/**
	 * The booted application container, shared by the cases.
	 */
	private static ?ContainerInterface $container = null;

	/**
	 * The home page is the theme's view inside the theme's public layout.
	 *
	 * Before the theme owned the page it was an application template emitting its
	 * own document; that content must not come back, because the application sits
	 * above every theme in the ladder and would shadow the theme's page.
	 */
	#[Test]
	public function testHomePageIsTheThemeViewInsideTheThemeLayout(): void
	{
		$response = $this->request('/');

		self::assertSame(200, $response->getStatusCode());

		$body = (string) $response->getBody();
		$bare = $this->view()->render('home', [], Layout::None);

		// The document shell is the theme's: `layouts/main.php` opens it, and the
		// `home` view emits no doctype of its own — the bare render below shows the
		// difference is the layout's doing rather than the view's.
		self::assertStringStartsWith('<!DOCTYPE html>', $body);
		self::assertStringNotContainsString('<!DOCTYPE html>', $bare);

		self::assertStringContainsString(
			'A modern, extensible content management system built for developers.',
			$body
		);
		self::assertStringContainsString(
			'A modern, extensible content management system built for developers.',
			$bare
		);

		// The app's `templates/home.php` from before the move — still in `HEAD` — is
		// what would be served instead if the application source shadowed the theme.
		self::assertStringNotContainsString('Thank you for trying WebifyCMS!', $body);
	}

	/**
	 * The admin dashboard is the extension's view inside the theme's admin shell.
	 */
	#[Test]
	public function testAdminDashboardIsTheExtensionViewInsideTheThemeAdminShell(): void
	{
		$response = $this->request('/admin');

		self::assertSame(200, $response->getStatusCode());

		$body = (string) $response->getBody();
		$bare = $this->view()->render('dashboard/index', ['currentPage' => 'dashboard'], Layout::None);

		// `<symbol id="plus-lg">` is defined in the sprite the shell inlines as
		// `<symbol>` elements; the dashboard view only references it as
		// `<use href="#plus-lg"/>`. The definition therefore proves the theme's admin
		// shell — not the public layout — wrapped the extension's view, and that no
		// sprite URL was requested across sources.
		self::assertStringContainsString('<symbol id="plus-lg"', $body);
		self::assertStringNotContainsString('<symbol id="plus-lg"', $bare);
		self::assertStringNotContainsString('<symbol', $bare);

		// The shell's own head, and the content the extension supplied inside it.
		self::assertStringContainsString('<title>WebifyCMS Admin</title>', $body);
		self::assertStringContainsString("Welcome back. Here's what's happening today.", $body);
		self::assertStringContainsString("Welcome back. Here's what's happening today.", $bare);
	}

	/**
	 * A request nothing matches is answered with the app's own error document.
	 */
	#[Test]
	public function testUnmatchedRequestIsAnsweredWithTheAppErrorDocument(): void
	{
		$response = $this->request('/no-such-route');

		self::assertSame(404, $response->getStatusCode());
		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));

		$body = (string) $response->getBody();
		$bare = $this->view()->render(
			'error',
			['statusCode' => 404, 'statusText' => 'Page Not Found'],
			Layout::None
		);

		// `templates/layouts/error.php`, the app's self-contained shell — inline
		// styling, no `asset()` call — holding `templates/error.php`.
		self::assertStringContainsString('<title>Error</title>', $body);
		self::assertStringNotContainsString('<title>Error</title>', $bare);
		self::assertStringContainsString('<div class="code">404</div>', $body);

		self::assertStringContainsString(
			'Sorry, something went wrong. The page you are looking for might have been moved or no longer exists.',
			$body
		);
	}

	/**
	 * Dispatches a GET request and returns what the HTTP kernel would emit.
	 *
	 * A dispatch that throws never reaches the client: the kernel logs the
	 * failure and hands it to the registered error handler, so a missing route
	 * surfaces as the error document rather than as an uncaught exception.
	 */
	private function request(string $path): ResponseInterface
	{
		$request = new ServerRequest('GET', 'http://localhost' . $path);

		try {
			return $this->router()->dispatch($request);
		} catch (Throwable $throwable) {
			/** @var ErrorHandlerInterface $errorHandler */
			$errorHandler = self::container()->get(ErrorHandlerInterface::class);

			return $errorHandler->handle($request, $throwable);
		}
	}

	/**
	 * The router the application registered its routes on.
	 */
	private function router(): RouterInterface
	{
		$router = self::container()->get(RouterInterface::class);

		self::assertInstanceOf(RouterInterface::class, $router);

		return $router;
	}

	/**
	 * The view service, for rendering a view without any chrome around it.
	 */
	private function view(): ViewInterface
	{
		$view = self::container()->get(ViewInterface::class);

		self::assertInstanceOf(ViewInterface::class, $view);

		return $view;
	}

	/**
	 * Boots the application from its own configuration and returns its container.
	 *
	 * Nothing is stubbed: the container is built exactly as `public/index.php`
	 * builds it, so an unregistered provider, route or definition fails here.
	 */
	private static function container(): ContainerInterface
	{
		$container = self::$container;

		if (null === $container) {
			$appRoot = dirname(__DIR__, 3);

			/** @var array<string, mixed> $configData */
			$configData = require $appRoot . '/config/config.php';

			$config      = new Config($configData);
			$application = new Application($config, Environment::prepare($config));

			$application->bootstrap(new PhpDiBuilder());

			$container = self::$container = $application->getContainer();
		}

		return $container;
	}
}
