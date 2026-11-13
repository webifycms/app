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

/**
 * Filter criteria narrowing which asset providers a query returns.
 *
 * A `null` theme means "whatever theme is active"; an empty extension list
 * means "every configured extension". The defaults are the whole set, which is
 * what `assets:publish` asks for.
 */
final readonly class AssetsFilters
{
	/**
	 * @param list<string> $extensions
	 */
	public function __construct(
		public ?string $theme = null,
		public array $extensions = [],
	) {}
}
