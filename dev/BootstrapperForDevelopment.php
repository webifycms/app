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

namespace App\Dev;

use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\{ConsoleBootstrapperInterface, HttpBootstrapperInterface};
use Webify\Tools\Whoops\Whoops;

/**
 * Adds better error pages while developing the site.
 */
final class BootstrapperForDevelopment implements ConsoleBootstrapperInterface, HttpBootstrapperInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		new Whoops()->register();
	}
}
