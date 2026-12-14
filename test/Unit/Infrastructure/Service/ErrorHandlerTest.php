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

use App\Infrastructure\Presentation\Http\Controller\Error;
use App\Infrastructure\Service\ErrorHandler;
use League\Route\Http\Exception as HttpException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Exception\RouteNotFoundException;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;
use Webify\Base\Infrastructure\Service\Config;

/**
 * ErrorHandlerTest tests the error handler middleware.
 *
 * @internal
 */
#[CoversClass(ErrorHandler::class)]
#[CoversClass(Error::class)]
#[UsesClass(Psr17Factory::class)]
#[UsesClass(Config::class)]
#[UsesClass(Controller::class)]
final class ErrorHandlerTest extends TestCase
{
	/**
	 * The latest template rendered by the error view.
	 */
	private string $renderedTemplate = '';

	/**
	 * The latest data passed to the error view.
	 *
	 * @var array<array-key, mixed>
	 */
	private array $renderedData = [];

	/**
	 * Test that a not found exception maps to a 404 response.
	 */
	#[Test]
	public function testHandleNotFound(): void
	{
		$response = $this->handler()->handle(
			self::createStub(ServerRequestInterface::class),
			RouteNotFoundException::unmatchedRequest()
		);

		self::assertSame(404, $response->getStatusCode());
		self::assertSame('Page Not Found', $this->renderedData['statusText']);
	}

	/**
	 * Test that an HTTP exception maps to its status code.
	 */
	#[Test]
	public function testHandleHttpException(): void
	{
		$this->handler()->handle(
			self::createStub(ServerRequestInterface::class),
			new HttpException(405, 'Method Not Allowed')
		);

		self::assertSame(405, $this->renderedData['statusCode']);
		self::assertSame('Method Not Allowed', $this->renderedData['statusText']);
	}

	/**
	 * Test that a forbidden HTTP exception maps to the forbidden status text.
	 */
	#[Test]
	public function testHandleForbidden(): void
	{
		$response = $this->handler()->handle(
			self::createStub(ServerRequestInterface::class),
			new HttpException(403, 'Forbidden')
		);

		self::assertSame(403, $response->getStatusCode());
		self::assertSame('Forbidden', $this->renderedData['statusText']);
	}

	/**
	 * Test that an unknown HTTP status falls back to the generic error text.
	 */
	#[Test]
	public function testHandleUnknownHttpStatus(): void
	{
		$this->handler()->handle(
			self::createStub(ServerRequestInterface::class),
			new HttpException(418, 'I Am a Teapot')
		);

		self::assertSame(418, $this->renderedData['statusCode']);
		self::assertSame('Error', $this->renderedData['statusText']);
	}

	/**
	 * Test that a generic throwable maps to a 500 response.
	 */
	#[Test]
	public function testHandleUnexpectedThrowable(): void
	{
		$response = $this->handler()->handle(
			self::createStub(ServerRequestInterface::class),
			new RuntimeException('boom')
		);

		self::assertSame(500, $response->getStatusCode());
		self::assertSame('Internal Server Error', $this->renderedData['statusText']);
		self::assertSame('error', $this->renderedTemplate);
	}

	/**
	 * Test that the error handler exposes the error body and content type on the response.
	 */
	#[Test]
	public function testHandleProducesHtmlResponse(): void
	{
		$response = $this->handler()->handle(
			self::createStub(ServerRequestInterface::class),
			RouteNotFoundException::unmatchedRequest()
		);

		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
		self::assertStringContainsString('404', (string) $response->getBody());
	}

	/**
	 * Creates the error handler under test with a recording view.
	 */
	private function handler(): ErrorHandlerInterface
	{
		$view = self::createStub(ViewInterface::class);
		$view->method('render')->willReturnCallback(
			function (string $template, array $data = []): string {
				$this->renderedTemplate = $template;
				$this->renderedData     = $data;

				$statusCode = $data['statusCode'] ?? '';

				return sprintf('<html>%s</html>', is_scalar($statusCode) ? (string) $statusCode : '');
			}
		);

		return new ErrorHandler(new Psr17Factory(), $view);
	}
}
