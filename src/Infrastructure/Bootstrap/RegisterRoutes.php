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
use App\Infrastructure\Presentation\Http\Controller\UiReference;
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Administration\AdministrationInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\BootstrapperInterface;
use Webify\Base\Infrastructure\Contract\Routing\RouterInterface;
use Webify\Base\Infrastructure\Environment\Environment;

/**
 * Adds the site's routes.
 */
final readonly class RegisterRoutes implements BootstrapperInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function bootstrap(ContainerInterface $container): void
	{
		/** @var AdministrationInterface $administration */
		$administration = $container->get(AdministrationInterface::class);

		/** @var RouterInterface $router */
		$router = $container->get(RouterInterface::class);

		new Routes()->register($router);
		new AdminRoutes($administration)->register($router);

		// The theme's interface reference is only for development, so it is
		// added only when not running in production.
		/** @var Environment $environment */
		$environment = $container->get(Environment::class);

		if ($environment->isDevelopment()) {
			$router->get('/ui', UiReference::class);
		}
	}
}
