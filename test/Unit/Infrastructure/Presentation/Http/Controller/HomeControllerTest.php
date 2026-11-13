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

use App\Infrastructure\Presentation\Http\Controller\Home;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Webify\Base\Infrastructure\Contract\Template\Layout;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;
use Webify\Base\Infrastructure\Presentation\Http\Controller\Controller;

/**
 * HomeControllerTest tests the home page controller.
 *
 * @internal
 */
#[CoversClass(Home::class)]
#[UsesClass(Controller::class)]
#[UsesClass(Psr17Factory::class)]
final class HomeControllerTest extends TestCase
{
	/**
	 * Test that the home page renders with the assets hash and returns a 200 response.
	 */
	#[Test]
	public function testInvokeRendersHomePage(): void
	{
		$factory = new Psr17Factory();

		// No asset data is threaded through: `home` and the layout wrapping it are
		// theme-supplied templates, and the renderer scopes asset resolution to
		// whichever source each template is rendered from.
		$view = self::createMock(ViewInterface::class);
		$view->expects(self::once())->method('render')
			->with('home', [], Layout::Theme)
			->willReturn('<h1>Home</h1>')
		;

		$response = (new Home($factory, $factory, $view))(
			self::createStub(ServerRequestInterface::class)
		);

		self::assertSame(200, $response->getStatusCode());
		self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
		self::assertSame('<h1>Home</h1>', (string) $response->getBody());
	}
}
