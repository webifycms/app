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

use App\Infrastructure\Presentation\Http\Controller\Home;
use Webify\Base\Infrastructure\Contract\Routing\{RouterInterface, RoutesInterface};

/**
 * The site's main routes.
 */
final class Routes implements RoutesInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function register(RouterInterface $router): void
	{
		$router->get('/', Home::class);
	}
}
