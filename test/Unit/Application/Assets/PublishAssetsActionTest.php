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

namespace App\Test\Unit\Application\Assets;

use App\Application\Assets\{
	AssetsFilters,
	AssetsQueryInterface,
	PublishAssetsAction,
	PublishAssetsDto,
	PublishAssetsResult,
};
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Contract\Assets\PublisherInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;

/**
 * PublishAssetsActionTest tests the publish assets use case.
 *
 * @internal
 */
#[CoversClass(PublishAssetsAction::class)]
#[UsesClass(AssetsFilters::class)]
#[UsesClass(PublishAssetsDto::class)]
#[UsesClass(PublishAssetsResult::class)]
final class PublishAssetsActionTest extends TestCase
{
	/**
	 * Test that the DTO is turned into filters and every provider the query
	 * returns is published, in order, then reported with its id.
	 */
	#[Test]
	public function testPublishesEveryProviderInOrderAndReportsIt(): void
	{
		$first  = $this->createProvider('app');
		$second = $this->createProvider('canvas');

		$query = self::createMock(AssetsQueryInterface::class);
		$query->expects(self::once())
			->method('all')
			->with(self::callback(
				static fn (AssetsFilters $filters): bool => 'canvas' === $filters->theme
					&& ['ext-user'] === $filters->extensions
			))
			->willReturn([$first, $second])
		;

		$published = [];

		$publisher = self::createMock(PublisherInterface::class);
		$publisher->expects(self::exactly(2))
			->method('publish')
			->willReturnCallback(static function (AssetsInterface $provider) use (&$published): void {
				$published[] = $provider;
			})
		;

		$result = (new PublishAssetsAction($query, $publisher))(
			new PublishAssetsDto('canvas', ['ext-user'])
		);

		self::assertSame([$first, $second], $published);
		self::assertSame(
			[
				['label' => $first::class, 'id' => 'app'],
				['label' => $second::class, 'id' => 'canvas'],
			],
			$result->published
		);
	}

	/**
	 * Test that a query returning nothing publishes nothing and is not an error.
	 */
	#[Test]
	public function testPublishesNothingWhenNoProviderIsReturned(): void
	{
		$query = self::createStub(AssetsQueryInterface::class);
		$query->method('all')->willReturn([]);

		$publisher = self::createMock(PublisherInterface::class);
		$publisher->expects(self::never())->method('publish');

		$result = (new PublishAssetsAction($query, $publisher))(new PublishAssetsDto());

		self::assertSame([], $result->published);
	}

	/**
	 * Creates an asset provider stub reporting the given owner id.
	 */
	private function createProvider(string $id): AssetsInterface
	{
		$provider = self::createStub(AssetsInterface::class);
		$provider->method('getId')->willReturn($id);

		return $provider;
	}
}
