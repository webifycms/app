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

namespace App\Infrastructure\Presentation\Http;

use Webify\Base\Infrastructure\Contract\Administration\AdministrationInterface;
use Webify\Base\Infrastructure\Contract\Routing\{RouterInterface, RoutesInterface};

/**
 * Routes for the administration area.
 */
final readonly class AdminRoutes implements RoutesInterface
{
	public function __construct(
		private AdministrationInterface $administration,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register(RouterInterface $router): void
	{
		// Use the normalized path (no leading or trailing slash). The router
		// tidies group prefixes, and this is the value used to tell whether a
		// request is for the administration area.
		$router->group($this->administration->getPath(), function (RouterInterface $router) {
			// Add admin routes here.
		});
	}
}
