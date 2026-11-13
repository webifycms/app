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

namespace App\Test\Unit\Infrastructure\Query;

use App\Application\Assets\AssetsFilters;
use App\Infrastructure\Provider\Assets;
use App\Infrastructure\Query\ConfigAssetsQuery;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;
use Webify\Base\Infrastructure\Service\Config;

/**
 * ConfigAssetsQueryTest tests that discovery delegates to the kernel's owner
 * ladder.
 *
 * @internal
 */
#[CoversClass(ConfigAssetsQuery::class)]
#[UsesClass(AssetsFilters::class)]
#[UsesClass(Assets::class)]
#[UsesClass(Config::class)]
final class ConfigAssetsQueryTest extends TestCase
{
	/**
	 * The application's own provider — the ladder's first rung.
	 */
	private Assets $appAssets;

	/**
	 * {@inheritdoc}
	 */
	protected function setUp(): void
	{
		$this->appAssets = new Assets(new Config([
			'basePath' => sys_get_temp_dir() . '/webify_config_assets_query_test',
			'id'       => 'webifycms',
			'name'     => 'WebifyCMS',
			'version'  => '0.0.1',
		]));
	}

	/**
	 * Test that the query hands back the ladder untouched, in ladder order —
	 * application → themes → extensions — which is the kernel's resolution
	 * order exactly.
	 */
	#[Test]
	public function testDelegatesDiscoveryToTheOwnerLadderInLadderOrder(): void
	{
		$ladder = [
			$this->appAssets,
			self::createStub(AssetsInterface::class),
			self::createStub(AssetsInterface::class),
		];

		self::assertSame($ladder, $this->createQuery($ladder)->all(new AssetsFilters()));
	}

	/**
	 * Test that an empty ladder publishes nothing rather than falling back to a
	 * hand-rolled walk: discovery is the ladder, full stop.
	 */
	#[Test]
	public function testReturnsAnEmptyListWhenTheLadderIsEmpty(): void
	{
		self::assertSame([], $this->createQuery([])->all(new AssetsFilters()));
	}

	/**
	 * Test that the filters are accepted but not applied: the only caller
	 * publishes the whole provider set, and the ladder does not narrow.
	 */
	#[Test]
	public function testIgnoresTheFiltersForNow(): void
	{
		$ladder = [$this->appAssets];

		self::assertSame(
			$ladder,
			$this->createQuery($ladder)->all(new AssetsFilters('some-other-theme', ['ext-user']))
		);
	}

	/**
	 * Builds the query against a registry stub returning the given ladder.
	 *
	 * @param list<AssetsInterface> $ladder
	 */
	private function createQuery(array $ladder): ConfigAssetsQuery
	{
		$owners = self::createStub(OwnerRegistryInterface::class);
		$owners->method('ladder')->willReturn($ladder);

		return new ConfigAssetsQuery($owners);
	}
}
