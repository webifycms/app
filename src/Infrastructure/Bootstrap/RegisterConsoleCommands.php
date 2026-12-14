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

namespace App\Infrastructure\Bootstrap;

use App\Infrastructure\Presentation\Console\Command\Home;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Infrastructure\Contract\Bootstrap\ConsoleBootstrapperInterface;

/**
 * Adds the site's own console commands.
 *
 * The kernel adds its own commands from its console bootstrapper, so this list
 * holds only classes the site itself ships. A class is named and the container
 * builds it, which keeps a command's dependencies in its constructor instead of
 * here.
 */
final class RegisterConsoleCommands implements ConsoleBootstrapperInterface
{
	/**
	 * Adds the site's commands to the console application.
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		/** @var ConsoleApplication $consoleApplication */
		$consoleApplication = $container->get(ConsoleApplication::class);

		foreach ([Home::class] as $commandId) {
			/** @var callable $command */
			$command = $container->get($commandId);

			$consoleApplication->addCommand($command);
		}
	}
}
