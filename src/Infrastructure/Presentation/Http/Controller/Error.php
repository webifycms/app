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
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;

/**
 * Shows the error page.
 */
final readonly class Error extends Controller
{
	/**
	 * Shows the page for an error.
	 *
	 * The page is a complete document of its own, resolved through the normal
	 * sources: the active theme supplies a designed one, and the application or
	 * an extension may override it with its own `error.html`.
	 */
	public function __invoke(ServerRequestInterface $request, int $statusCode, string $statusText): ResponseInterface
	{
		return $this->html(
			$this->view->render(
				'error',
				[
					'statusCode' => $statusCode,
					'statusText' => $statusText,
				],
				LayoutSelection::None,
			),
			$statusCode,
		);
	}
}
