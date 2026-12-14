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

namespace App\Test\Unit\Infrastructure\Service;

use App\Infrastructure\Service\{ErrorHandler, LazyErrorHandler};
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;

/**
 * Proves the error page is built only after a request has failed.
 *
 * @internal
 */
#[CoversClass(LazyErrorHandler::class)]
#[UsesClass(ErrorHandler::class)]
#[UsesClass(Psr17Factory::class)]
final class LazyErrorHandlerTest extends TestCase
{
	/**
	 * A successful request never asks for the real handler, so its view and
	 * template files are not built.
	 */
	#[Test]
	public function testDoesNotResolveTheHandlerUntilItIsNeeded(): void
	{
		$container = $this->createMock(ContainerInterface::class);
		$container->expects(self::never())->method('get');

		$lazy = new LazyErrorHandler($container);

		self::assertInstanceOf(LazyErrorHandler::class, $lazy);
	}

	/**
	 * A failed request still gets the same response the real handler would
	 * have produced.
	 */
	#[Test]
	public function testResolvesTheHandlerWhenTheRequestFails(): void
	{
		$request   = self::createStub(ServerRequestInterface::class);
		$throwable = new RuntimeException('Something went wrong');
		$response  = new Psr17Factory()->createResponse(500);

		$handler = $this->createMock(ErrorHandlerInterface::class);
		$handler->expects(self::once())->method('handle')
			->with($request, $throwable)
			->willReturn($response)
		;

		$container = $this->createMock(ContainerInterface::class);
		$container->expects(self::once())->method('get')
			->with(ErrorHandler::class)
			->willReturn($handler)
		;

		$lazy = new LazyErrorHandler($container);

		self::assertSame($response, $lazy->handle($request, $throwable));
	}
}
