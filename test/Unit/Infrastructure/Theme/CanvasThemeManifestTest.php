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

namespace App\Test\Unit\Infrastructure\Theme;

use PHPUnit\Framework\Attributes\{CoversClass, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\Theme\{ThemeFactory, ThemeManifestValidator};

/**
 * Checks the theme the site actually ships, not a small copy of it.
 *
 * A fixture can stay correct after the real manifest drifts. Building Canvas
 * through the kernel here means a missing layout file or a region named in only
 * one place fails the application's suite.
 *
 * @internal
 */
#[CoversClass(ThemeFactory::class)]
#[CoversClass(ThemeManifestValidator::class)]
final class CanvasThemeManifestTest extends TestCase
{
	/**
	 * Test that Canvas's real manifest and layout files agree.
	 */
	#[Test]
	public function testTheCanvasManifestDescribesTheShippedLayouts(): void
	{
		$config = new Config(['basePath' => dirname(__DIR__, 4)]);
		$theme  = new ThemeFactory($config)->fromConfig('canvas');

		self::assertSame('canvas', $theme->getId());

		$layouts = [];

		foreach ($theme->getLayouts() as $layout) {
			$layouts[$layout->identifier->toNative()] = $layout;
		}

		self::assertSame(['default', 'admin'], array_keys($layouts));
		self::assertTrue($layouts['default']->isDefault);
		self::assertFalse($layouts['admin']->isDefault);
		self::assertSame(['content'], $layouts['default']->regions);
		self::assertSame(['content'], $layouts['admin']->regions);
		self::assertSame([], $layouts['default']->requiredData);
		self::assertSame(['year'], $layouts['admin']->requiredData);
	}
}
