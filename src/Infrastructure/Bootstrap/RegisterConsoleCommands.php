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

use App\Infrastructure\Presentation\Console\Command\{Home, PublishAssets};
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Application as ConsoleApplication;
use Webify\Base\Infrastructure\Contract\Bootstrap\BootstrapperInterface;

/**
 * Adds the site's console commands.
 */
final class RegisterConsoleCommands implements BootstrapperInterface
{
	/**
	 * Adds the commands, taking those with dependencies from the container.
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		/** @var ConsoleApplication $consoleApplication */
		$consoleApplication = $container->get(ConsoleApplication::class);

		/** @var PublishAssets $publishAssets */
		$publishAssets = $container->get(PublishAssets::class);

		$consoleApplication->addCommands([
			new Home(),
			// Resolved from the container because it has constructor dependencies.
			$publishAssets,
		]);
	}
}
