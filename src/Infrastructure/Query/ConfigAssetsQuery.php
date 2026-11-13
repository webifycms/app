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

namespace App\Infrastructure\Query;

use App\Application\Assets\{AssetsFilters, AssetsQueryInterface};
use Webify\Base\Infrastructure\Contract\Assets\OwnerRegistryInterface;

/**
 * Resolves the publishable asset providers by delegating discovery to the
 * kernel's owner ladder.
 *
 * Discovery now equals resolution order exactly — the ladder is application →
 * active theme → default theme → configured extensions — which also fixes a
 * latent bug: the old hand-rolled walk asked only for the *active* theme's
 * provider, so the default theme was never published and its assets went
 * missing whenever the active theme fell back to it. Owner directories are
 * disjoint, so the order is a reporting concern rather than an overwrite risk.
 */
final readonly class ConfigAssetsQuery implements AssetsQueryInterface
{
	public function __construct(
		private OwnerRegistryInterface $owners
	) {}

	/**
	 * {@inheritDoc}
	 *
	 * The filters are accepted for the interface's sake but not applied yet: the
	 * only caller publishes everything, so there is nothing to narrow.
	 */
	public function all(AssetsFilters $filters): array
	{
		return $this->owners->ladder();
	}
}
