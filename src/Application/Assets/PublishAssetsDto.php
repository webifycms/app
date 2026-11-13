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
 * Input of the assets publishing use case, built from the command line.
 */
final readonly class PublishAssetsDto
{
	/**
	 * @param list<string> $extensions
	 */
	public function __construct(
		public ?string $theme = null,
		public array $extensions = [],
	) {}
}
