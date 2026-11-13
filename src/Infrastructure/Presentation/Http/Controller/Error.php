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
 * Shows the error page.
 */
final readonly class Error extends Controller
{
	/**
	 * Shows the page for an error.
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
				'error',
			),
			$statusCode,
		);
	}
}
