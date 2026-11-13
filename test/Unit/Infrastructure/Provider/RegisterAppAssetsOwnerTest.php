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

use App\Infrastructure\Bootstrap\RegisterAssetsOwner;
use App\Infrastructure\Provider\Assets;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\BootstrapperInterface;
use Webify\Base\Infrastructure\Service\Config;

use function sys_get_temp_dir;

/**
 * RegisterAppAssetsOwnerTest tests the application assets owner bootstrap step.
 *
 * @internal
 */
#[CoversClass(RegisterAssetsOwner::class)]
#[UsesClass(Assets::class)]
#[UsesClass(Config::class)]
final class RegisterAppAssetsOwnerTest extends TestCase
{
	/**
	 * The assets provider registered as the ladder's first rung.
	 */
	private Assets $appAssets;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->appAssets = new Assets(new Config([
			'basePath' => sys_get_temp_dir() . '/webify_register_app_assets_owner_test',
			'id'       => 'webifycms',
			'name'     => 'WebifyCMS',
			'version'  => '0.0.1',
		]));
	}

	/**
	 * Test that the provider implements the bootstrap service provider interface.
	 */
	#[Test]
	public function testImplementsBootstrapperInterface(): void
	{
		self::assertInstanceOf(
			BootstrapperInterface::class,
			new RegisterAssetsOwner()
		);
	}

	/**
	 * Test that bootstrap registers the app provider as the owner ladder's first
	 * rung — `setApplicationProvider()` on the kernel's registry, with this
	 * very `AppAssets` instance — and that it resolves nothing else.
	 */
	#[Test]
	public function testBootstrapRegistersAppAsTheLaddersFirstRung(): void
	{
		$registry = self::createMock(OwnerRegistryInterface::class);
		$registry->expects(self::once())
			->method('setApplicationProvider')
			->with(self::identicalTo($this->appAssets))
		;

		$container = self::createStub(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			fn (string $id): mixed => match ($id) {
				Assets::class                       => $this->appAssets,
				OwnerRegistryInterface::class       => $registry,
				default                             => null,
			}
		);

		new RegisterAssetsOwner()->bootstrap($container);
	}
}
