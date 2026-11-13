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

use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;

/**
 * Read side of the publishing use case: which asset providers exist.
 *
 * Implemented in Infrastructure, which is where configuration, the container
 * and theme resolution live. The use case asks for providers without knowing
 * where they come from.
 */
interface AssetsQueryInterface
{
	/**
	 * Returns every publishable asset provider matching the given filters.
	 *
	 * @return list<AssetsInterface>
	 */
	public function all(AssetsFilters $filters): array;
}
