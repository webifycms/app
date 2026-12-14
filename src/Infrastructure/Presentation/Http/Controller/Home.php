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

namespace App\Infrastructure\Presentation\Http\Controller;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;

/**
 * Shows the home page.
 */
final readonly class Home extends Controller
{
	/**
	 * Shows the home page.
	 *
	 * The page is the active theme's `home` template, so the words below are
	 * the only thing the application supplies; the theme decides how they
	 * look.
	 */
	public function __invoke(ServerRequestInterface $request): ResponseInterface
	{
		return $this->render('home', [
			'page'     => ['title' => 'WebifyCMS, a content management system built to grow.'],
			'features' => [
				[
					'title' => 'Extensible',
					'body'  => 'Add only the pieces a site needs, and leave the rest out.',
				],
				[
					'title' => 'Modular',
					'body'  => 'Every part is a package, so it can be replaced on its own.',
				],
				[
					'title' => 'Open source',
					'body'  => 'Released under the MIT licence, with nothing held back.',
				],
			],
		]);
	}
}
