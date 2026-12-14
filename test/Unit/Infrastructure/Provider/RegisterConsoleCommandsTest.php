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

use App\Infrastructure\Bootstrap\RegisterConsoleCommands;
use App\Infrastructure\Presentation\Console\Command\Home;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;

/**
 * RegisterConsoleCommandsTest tests the application's command registration.
 *
 * @internal
 */
#[CoversClass(RegisterConsoleCommands::class)]
#[UsesClass(Home::class)]
final class RegisterConsoleCommandsTest extends TestCase
{
	/**
	 * Test that the application registers its own command and leaves the kernel
	 * commands to the kernel's console bootstrapper.
	 */
	#[Test]
	public function testBootstrapRegistersOnlyTheApplicationCommand(): void
	{
		$consoleApplication = new ConsoleApplication();

		$container = self::createStub(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id): mixed => match ($id) {
				ConsoleApplication::class => $consoleApplication,
				Home::class               => new Home(),
				default                   => null,
			}
		);

		new RegisterConsoleCommands()->bootstrap($container);

		self::assertTrue($consoleApplication->has('app:home'));
		self::assertFalse($consoleApplication->has('assets:publish'));
		self::assertFalse($consoleApplication->has('cache:clear'));
		self::assertFalse($consoleApplication->has('cache:warmup'));
		self::assertFalse($consoleApplication->has('theme:validate'));
	}
}
