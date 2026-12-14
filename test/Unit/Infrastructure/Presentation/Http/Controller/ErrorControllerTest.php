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

namespace App\Test\Unit\Infrastructure\Presentation\Http\Controller;

use App\Infrastructure\Presentation\Http\Controller\Error;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Webify\Base\Infrastructure\Contract\Template\LayoutSelection;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;

/**
 * ErrorControllerTest tests the error page controller.
 *
 * @internal
 */
#[CoversClass(Error::class)]
#[UsesClass(Psr17Factory::class)]
#[UsesClass(Controller::class)]
final class ErrorControllerTest extends TestCase
{
	/**
	 * Test that the error page renders the status information and returns the status code.
	 */
	#[Test]
	public function testInvokeRendersErrorPage(): void
	{
		$factory = new Psr17Factory();

		// The page is a complete document of its own, so the failure page never
		// depends on the theme resolving. Neither the view nor the page calls
		// `asset()`.
		$view = self::createMock(ViewInterface::class);
		$view->expects(self::once())->method('render')
			->with(
				'error',
				[
					'statusCode' => 404,
					'statusText' => 'Page Not Found',
				],
				LayoutSelection::None
			)
			->willReturn('<h1>404</h1>')
		;

		$response = (new Error($factory, $factory, $view))(
			self::createStub(ServerRequestInterface::class),
			404,
			'Page Not Found'
		);

		self::assertSame(404, $response->getStatusCode());
		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
		self::assertSame('<h1>404</h1>', (string) $response->getBody());
	}
}
