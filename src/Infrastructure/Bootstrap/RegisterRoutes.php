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

use App\Infrastructure\Presentation\Http\{AdminRoutes, Routes};
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Administration\AdministrationInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\HttpBootstrapperInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;

/**
 * Adds the site's routes.
 */
final readonly class RegisterRoutes implements HttpBootstrapperInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		/** @var RouterInterface $router */
		$router = $container->get(RouterInterface::class);

		/** @var AdministrationInterface $administration */
		$administration = $container->get(AdministrationInterface::class);

		new Routes()->register($router);
		new AdminRoutes($administration)->register($router);
	}
}
