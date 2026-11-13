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
	 */
	public function __invoke(ServerRequestInterface $request): ResponseInterface
	{
		// The page comes from the theme, and files are looked for in the
		// places the theme says to look.
		return $this->render('home');
	}
}
