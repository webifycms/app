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

namespace App\Test\Unit\Infrastructure\Provider;

use App\Infrastructure\Bootstrap\RegisterRoutes;
use App\Infrastructure\Presentation\Http\Controller\{Home, UiReference};
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Administration\AdministrationInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\Config;

/**
 * RegisterRoutesTest tests the routes registration provider.
 *
 * @internal
 */
#[CoversClass(RegisterRoutes::class)]
final class RegisterRoutesTest extends TestCase
{
	/**
	 * Test that the provider maps the application routes into the router.
	 */
	#[Test]
	public function testBootstrapMapsApplicationRoutes(): void
	{
		$routes = [];

		new RegisterRoutes()->bootstrap($this->container($this->router($routes), 'production'));

		self::assertSame(Home::class, $routes['/'] ?? null);
	}

	/**
	 * Test that the admin route group is registered under the configured path.
	 */
	#[Test]
	public function testBootstrapGroupsTheAdminRoutes(): void
	{
		$groups = [];
		$router = self::createMock(RouterInterface::class);
		$router->method('get')->willReturnSelf();
		$router->expects(self::once())
			->method('group')
			->with('admin', self::isCallable())
			->willReturnCallback(static function (
				string $path,
				callable $callback
			) use (&$groups, $router): RouterInterface {
				$groups[] = $path;

				return $router;
			})
		;

		new RegisterRoutes()->bootstrap($this->container($router, 'production'));

		self::assertSame(['admin'], $groups);
	}

	/**
	 * Test that the theme's UI reference route is registered in development.
	 *
	 * It is a development aid, not part of a site's document set, so the route
	 * must exist outside production and be absent inside it.
	 */
	#[Test]
	public function testBootstrapRegistersTheUiReferenceOutsideProduction(): void
	{
		$routes = [];

		new RegisterRoutes()->bootstrap($this->container($this->router($routes), 'development'));

		self::assertSame(UiReference::class, $routes['/ui'] ?? null);
	}

	/**
	 * Test that production does not answer the UI reference route.
	 */
	#[Test]
	public function testBootstrapOmitsTheUiReferenceInProduction(): void
	{
		$routes = [];

		new RegisterRoutes()->bootstrap($this->container($this->router($routes), 'production'));

		self::assertArrayNotHasKey('/ui', $routes);
	}

	/**
	 * Builds a router that records the paths registered on it.
	 *
	 * @param array<string, mixed> $routes captured by reference
	 */
	private function router(array &$routes): RouterInterface
	{
		$router = self::createStub(RouterInterface::class);
		$router->method('get')->willReturnCallback(
			static function (string $path, mixed $handler) use (&$routes, $router): RouterInterface {
				$routes[$path] = $handler;

				return $router;
			}
		);
		$router->method('group')->willReturnSelf();

		return $router;
	}

	/**
	 * Builds the container stub the provider is bootstrapped against.
	 *
	 * @param RouterInterface $router      the router the provider must register into
	 * @param string          $environment one of the configured environment names
	 */
	private function container(RouterInterface $router, string $environment): ContainerInterface
	{
		$appRoot = dirname(__DIR__, 4);

		// The administration path is what the app's admin routes are grouped
		// under, so the provider reaches for the contract and the router's
		// `group()`.
		$administration = self::createStub(AdministrationInterface::class);
		$administration->method('getPath')->willReturn('admin');

		$container = self::createStub(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id): mixed => match ($id) {
				ConfigInterface::class         => new Config([
					'basePath'    => $appRoot,
					'configPath'  => $appRoot . '/config',
					'runtimePath' => $appRoot . '/runtime',
				]),
				AdministrationInterface::class => $administration,
				RouterInterface::class         => $router,
				Environment::class             => Environment::prepare(new Config([
					'environment' => $environment,
				])),
				default                        => null,
			}
		);

		return $container;
	}
}
