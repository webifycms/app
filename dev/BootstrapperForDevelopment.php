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
use Webify\Base\Infrastructure\Contract\Bootstrap\BootstrapperInterface;
use Whoops\Handler\PrettyPageHandler;
use Whoops\Run;

/**
 * Adds better error pages while developing the site.
 */
final class BootstrapperForDevelopment implements BootstrapperInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		new Run()
			->pushHandler(new PrettyPageHandler())
			->register()
		;
	}
}
