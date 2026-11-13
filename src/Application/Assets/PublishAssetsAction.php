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

namespace App\Application\Assets;

use Webify\Base\Infrastructure\Contract\Assets\PublisherInterface;

/**
 * Write use case of the publish assets feature.
 *
 * Asks the query which providers exist, then publishes each of them through the
 * kernel's write port, in ladder order (application → themes → extensions).
 * Every owner publishes into a directory named by its own id, so the
 * directories are disjoint and the order carries no overwrite risk — it only
 * keeps the report reading in the same order the runtime resolves.
 */
final readonly class PublishAssetsAction
{
	public function __construct(
		private AssetsQueryInterface $assetsQuery,
		private PublisherInterface $publisher,
	) {}

	/**
	 * Publishes every provider the filters select.
	 */
	public function __invoke(PublishAssetsDto $dto): PublishAssetsResult
	{
		$published = [];

		foreach ($this->assetsQuery->all(new AssetsFilters($dto->theme, $dto->extensions)) as $provider) {
			$this->publisher->publish($provider);

			$published[] = [
				'label' => $provider::class,
				'id'    => $provider->getId(),
			];
		}

		return new PublishAssetsResult($published);
	}
}
