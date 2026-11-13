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

namespace App\Test\Unit\Infrastructure\Provider;

use App\Infrastructure\Provider\Assets;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Service\Config;
use Webify\Base\Infrastructure\ValueObject\Assets\Owner;

use function file_put_contents;
use function is_dir;
use function mkdir;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

/**
 * AppAssetsTest tests the stable id reported by the application assets provider.
 *
 * The provider no longer derives anything: the published directory is the
 * kernel's {@see Owner}'s job, fed by this id alone. What is worth
 * guarding here is that the id is exactly the fixed `app` role and never drifts
 * with the configured application id, name, version or asset contents.
 *
 * @internal
 */
#[CoversClass(Assets::class)]
#[UsesClass(Config::class)]
final class AppAssetsTest extends TestCase
{
	/**
	 * Temporary directory standing in for the application root.
	 */
	private string $tempDir;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->tempDir = sys_get_temp_dir() . '/webify_app_asset_test_' . uniqid('', true);

		mkdir($this->tempDir . '/assets', 0o755, true);
	}

	/**
	 * {@inheritdoc}
	 */
	protected function tearDown(): void
	{
		$this->removeDirectory($this->tempDir);
	}

	/**
	 * Test that the provider reports the fixed `app` owner id, and nothing
	 * derived from it: the published directory is named by the kernel's
	 * `Owner::fromString($id)->directory()`, never computed here.
	 */
	#[Test]
	public function testGetIdReturnsTheAppOwnerId(): void
	{
		self::assertSame('app', $this->createProvider()->getId());
	}

	/**
	 * Test that two instances built from the same id report the same id.
	 */
	#[Test]
	public function testGetIdIsTheSameForTwoInstancesWithTheSameId(): void
	{
		self::assertSame(
			$this->createProvider()->getId(),
			$this->createProvider()->getId()
		);
	}

	/**
	 * Test that editing assets does not change the reported id.
	 *
	 * The id alone names the published directory, so a content-derived id would
	 * strand the previous directory on every save. The publisher's digest is
	 * what notices changed contents; this provider must never care.
	 */
	#[Test]
	public function testGetIdIsUnaffectedByAssetContentChanges(): void
	{
		$this->writeAsset('app.css', 'body { margin: 0; }');
		$before = $this->createProvider()->getId();

		$this->writeAsset('app.css', 'body { padding: 0; }');
		$after = $this->createProvider()->getId();

		self::assertSame($before, $after);
	}

	/**
	 * Test that the owner id is independent of the configured application id.
	 *
	 * The app is the ladder's first rung by role, so a renamed installation
	 * keeps publishing to the same directory and `app:<path>` pins keep
	 * resolving — renaming is not a new identity.
	 */
	#[Test]
	public function testGetIdIgnoresTheConfiguredApplicationId(): void
	{
		self::assertSame(
			$this->createProvider()->getId(),
			$this->createProvider(['id' => 'other-app'])->getId()
		);
	}

	/**
	 * Test that the name and the version play no part in the id: bumping either
	 * reconciles the same published directory instead of stranding it.
	 */
	#[Test]
	public function testGetIdIsUnaffectedByNameAndVersion(): void
	{
		self::assertSame(
			'app',
			$this->createProvider(['name' => 'Renamed App', 'version' => '9.9.9'])->getId()
		);
	}

	/**
	 * Test that the assets are sourced from the base path assets directory —
	 * the provider hands out the source path, not a derived target.
	 */
	#[Test]
	public function testGetDirectory(): void
	{
		self::assertSame($this->tempDir . '/assets', $this->createProvider()->getDirectory());
	}

	/**
	 * Test that building the provider never reads the assets directory.
	 *
	 * A missing source is reported by the assets publisher as
	 * `AssetPublishException::sourceNotFound()`, which names the path that was
	 * actually missing — the provider itself must construct happily either way.
	 */
	#[Test]
	public function testConstructorDoesNotRequireTheAssetsDirectory(): void
	{
		self::assertInstanceOf(
			Assets::class,
			new Assets(new Config(['basePath' => $this->tempDir . '/empty']))
		);
	}

	/**
	 * Creates the provider under test against the current temp directory.
	 *
	 * @param array<string, string> $overrides config values replacing the defaults
	 */
	private function createProvider(array $overrides = []): Assets
	{
		return new Assets(new Config([
			'basePath' => $this->tempDir,
			'id'       => 'webifycms',
			'name'     => 'WebifyCMS',
			'version'  => '0.0.1',
			...$overrides,
		]));
	}

	/**
	 * Writes an asset file into the temp assets directory.
	 */
	private function writeAsset(string $name, string $content): void
	{
		file_put_contents($this->tempDir . '/assets/' . $name, $content);
	}

	/**
	 * Recursively removes a directory and its contents.
	 */
	private function removeDirectory(string $path): void
	{
		if (!is_dir($path)) {
			return;
		}

		$items = scandir($path);

		if (false === $items) {
			return;
		}

		foreach ($items as $item) {
			if ('.' === $item || '..' === $item) {
				continue;
			}

			$itemPath = $path . DIRECTORY_SEPARATOR . $item;

			if (is_dir($itemPath)) {
				$this->removeDirectory($itemPath);
			} else {
				unlink($itemPath);
			}
		}

		rmdir($path);
	}
}
