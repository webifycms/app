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

namespace App\Infrastructure\Service;

use App\Infrastructure\Presentation\Http\Controller\Error;
use League\Route\Http\Exception\HttpExceptionInterface;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Throwable;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;

/**
 * Builds the page shown when something goes wrong.
 *
 * While debugging, the error is passed on so the development error handler
 * can show full details. Otherwise, a plain error page is shown to the
 * visitor.
 */
final readonly class ErrorHandler implements ErrorHandlerInterface
{
	public function __construct(
		private Psr17Factory $factory,
		private ViewInterface $view,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function handle(ServerRequestInterface $request, Throwable $throwable): ResponseInterface
	{
		$statusCode = 500;

		if ($throwable instanceof RouteNotFoundException) {
			$statusCode = 404;
		}

		if ($throwable instanceof HttpExceptionInterface) {
			$statusCode = $throwable->getStatusCode();
		}

		$statusText = match ($statusCode) {
			403     => 'Forbidden',
			404     => 'Page Not Found',
			405     => 'Method Not Allowed',
			500     => 'Internal Server Error',
			default => 'Error',
		};

		return new Error($this->factory, $this->factory, $this->view)($request, $statusCode, $statusText);
	}
}
