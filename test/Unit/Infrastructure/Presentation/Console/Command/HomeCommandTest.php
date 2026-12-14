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

namespace App\Test\Unit\Infrastructure\Presentation\Console\Command;

use App\Infrastructure\Presentation\Console\Command\Home;
use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * HomeCommandTest tests the home console command.
 *
 * @internal
 */
#[CoversClass(Home::class)]
final class HomeCommandTest extends TestCase
{
	/**
	 * Test that the command writes its message and returns a success code.
	 */
	#[Test]
	public function testInvokeWritesMessage(): void
	{
		$output = new BufferedOutput();

		self::assertSame(
			Command::SUCCESS,
			(new Home())($output)
		);
		self::assertStringContainsString('Hello, World! Thank You for Trying WebifyCMS!', $output->fetch());
	}
}
