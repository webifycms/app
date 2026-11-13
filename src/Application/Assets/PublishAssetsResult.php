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
 * Outcome of the assets publishing use case: one entry per provider that was published.
 */
final readonly class PublishAssetsResult
{
	/**
	 * @param list<array{label: string, id: string}> $published
	 */
	public function __construct(public array $published) {}
}
