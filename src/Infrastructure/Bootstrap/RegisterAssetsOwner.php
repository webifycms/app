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

use App\Infrastructure\Provider\Assets;
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\{ConsoleBootstrapperInterface, HttpBootstrapperInterface};

/**
 * Adds the application as the first place to look for files.
 *
 * The rest of the places are found from the settings. This does nothing more
 * than register the application; no files are copied at startup. Both entry
 * points run it, so a publishing command sees the same list as a web request.
 */
final readonly class RegisterAssetsOwner implements ConsoleBootstrapperInterface, HttpBootstrapperInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		/** @var OwnerRegistryInterface $registry */
		$registry = $container->get(OwnerRegistryInterface::class);

		/** @var Assets $assets */
		$assets = $container->get(Assets::class);

		$registry->setApplicationProvider($assets);
	}
}
