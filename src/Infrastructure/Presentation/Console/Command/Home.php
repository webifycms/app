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

namespace App\Infrastructure\Presentation\Console\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints a message.
 */
#[AsCommand(
	name: 'app:home',
	description: 'Example command just outputs a message to the console.',
)]
final class Home
{
	/**
	 * Prints the message.
	 */
	public function __invoke(OutputInterface $output): int
	{
		$output->writeln($this->message());

		return Command::SUCCESS;
	}

	/**
	 * The message to print.
	 */
	private function message(): string
	{
		return 'Hello, World! Thank You for Trying WebifyCMS!';
	}
}
