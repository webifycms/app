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

use App\Application\Assets\{AssetsFilters,
	AssetsQueryInterface,
	PublishAssetsAction,
	PublishAssetsDto,
	PublishAssetsResult};
use App\Infrastructure\Bootstrap\RegisterConsoleCommands;
use App\Infrastructure\Presentation\Console\Command\{Home, PublishAssets};
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Infrastructure\Contract\Assets\PublisherInterface;

/**
 * RegisterConsoleCommandsTest tests the console commands registration provider.
 *
 * @internal
 */
#[CoversClass(RegisterConsoleCommands::class)]
#[UsesClass(Home::class)]
#[UsesClass(PublishAssets::class)]
#[UsesClass(PublishAssetsAction::class)]
#[UsesClass(PublishAssetsDto::class)]
#[UsesClass(PublishAssetsResult::class)]
#[UsesClass(AssetsFilters::class)]
final class RegisterConsoleCommandsTest extends TestCase
{
	/**
	 * Test that the provider registers both application console commands.
	 */
	#[Test]
	public function testBootstrapRegistersApplicationCommands(): void
	{
		$consoleApplication = new ConsoleApplication();
		$query              = self::createStub(AssetsQueryInterface::class);
		$query->method('all')->willReturn([]);

		$publishAssets = new PublishAssets(
			new PublishAssetsAction($query, self::createStub(PublisherInterface::class))
		);

		$container = self::createStub(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id): mixed => match ($id) {
				ConsoleApplication::class => $consoleApplication,
				PublishAssets::class      => $publishAssets,
				default                   => null,
			}
		);

		new RegisterConsoleCommands()->bootstrap($container);

		self::assertTrue($consoleApplication->has('app:home'));
		self::assertTrue($consoleApplication->has('assets:publish'));
	}
}
