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
use Webify\Base\Infrastructure\Contract\Administration\AdministrationInterface;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\{Application, Config};

/**
 * Smoke tests over the booted application.
 *
 * These boot the real container from `config/config.php` and dispatch real
 * requests, so they are the only tests in the package that exercise the wiring
 * as a whole: a template resolved through the shared ladder, the layout it is
 * wrapped in, and the document the error handler produces when nothing matches.
 *
 * Black-box on purpose: the assertions are on markers each owner writes into the
 * document — the theme's doctype, the theme's inlined icon symbols, the theme's
 * error copy — and never on hashed asset filenames or on which file a source
 * happened to supply.
 *
 * The assets must be published before these cases run, and `composer test` does
 * that first (`php bin/console assets:publish`): publishing is a build step, not
 * part of starting the site.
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
	 * The home page is the theme's template inside the theme's public layout.
	 */
	#[Test]
	public function testHomePageIsTheThemeTemplateInsideTheThemeLayout(): void
	{
		$response = $this->request('/');

		self::assertSame(200, $response->getStatusCode());

		$body = (string) $response->getBody();
		$data = [
			'page'     => ['title' => 'WebifyCMS, a content management system built to grow.'],
			'features' => [
				['title' => 'Extensible', 'body' => 'Add only the pieces a site needs, and leave the rest out.'],
				['title' => 'Modular', 'body' => 'Every part is a package, so it can be replaced on its own.'],
				['title' => 'Open source', 'body' => 'Released under the MIT licence, with nothing held back.'],
			],
		];
		$bare = $this->view()->render('home', $data, LayoutSelection::None);

		// The document shell is the theme's: the layout opens it and marks the
		// site column. The bare render below has no such column, which shows the
		// difference is the layout's doing rather than the page's.
		self::assertStringStartsWith('<!DOCTYPE html>', $body);
		self::assertStringNotContainsString('<main class="canvas-site"', $bare);
		self::assertStringContainsString('<main class="canvas-site"', $body);

		// The title the application supplied fills the document head, and the
		// landing content is the theme's own, so the bare render shares it too.
		self::assertStringContainsString('<title>WebifyCMS, a content management system built to grow.</title>', $body);
		self::assertStringContainsString('A clean foundation for building what matters.', $body);
		self::assertStringContainsString('A clean foundation for building what matters.', $bare);
	}

	/**
	 * The admin dashboard is the extension's template inside the theme's admin layout.
	 */
	#[Test]
	public function testAdminDashboardIsTheExtensionTemplateInsideTheThemeAdminLayout(): void
	{
		$administration = self::container()->get(AdministrationInterface::class);

		self::assertInstanceOf(AdministrationInterface::class, $administration);

		$response = $this->request($administration->getPathPrefix());

		self::assertSame(200, $response->getStatusCode());

		$body = (string) $response->getBody();

		// `<symbol id="icon-plus">` is defined in the icon partial the admin layout
		// includes; the dashboard only references it as `<use href="#icon-plus">`.
		// The definition therefore proves the theme's admin layout wrapped the
		// extension's page.
		self::assertStringContainsString('<symbol id="icon-plus"', $body);
		self::assertStringContainsString('<title>Dashboard — WebifyCMS</title>', $body);

		// The figures and cards the extension supplied arrive in the page.
		self::assertStringContainsString('Published articles', $body);
		self::assertStringContainsString('Quick actions', $body);
		self::assertStringContainsString('Write an article', $body);
	}

	/**
	 * A request nothing matches is answered with the theme's error document.
	 */
	#[Test]
	public function testUnmatchedRequestIsAnsweredWithTheThemeErrorDocument(): void
	{
		$response = $this->request('/no-such-route');

		self::assertSame(404, $response->getStatusCode());
		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));

		$body = (string) $response->getBody();

		// The error page is a complete document supplied by Canvas, so it looks
		// like the site instead of a browser default.
		self::assertStringStartsWith('<!DOCTYPE html>', $body);
		self::assertStringContainsString('<title>Page Not Found</title>', $body);
		self::assertStringContainsString('class="canvas-error__code"', $body);
		self::assertStringContainsString('>404<', $body);
		self::assertStringContainsString('Back to the home page', $body);

		// The theme's stylesheet is rewritten through the asset pipeline, so the
		// error page still uses the theme's design rather than inline styling.
		self::assertStringContainsString('css/main.css?v=', $body);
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
	 * The view service, for rendering a template without any chrome around it.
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
