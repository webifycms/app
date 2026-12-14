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

use Psr\Container\ContainerInterface;
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Throwable;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;

/**
 * Builds the error page only when a request actually fails.
 *
 * A successful page never uses an error page. Waiting until the failure happens
 * keeps the view, templates and assets out of that request's work.
 */
final readonly class LazyErrorHandler implements ErrorHandlerInterface
{
	public function __construct(
		private ContainerInterface $container
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function handle(ServerRequestInterface $request, Throwable $throwable): ResponseInterface
	{
		/** @var ErrorHandlerInterface $handler */
		$handler = $this->container->get(ErrorHandler::class);

		return $handler->handle($request, $throwable);
	}
}
