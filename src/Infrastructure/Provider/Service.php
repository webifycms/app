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

namespace App\Infrastructure\Provider;

use App\Infrastructure\Container\ServiceDefinitions;
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;

/**
 * The application service provider gives the application services.
 */
final class Service implements ServiceInterface
{
	/**
	 * {@inheritDoc}
	 */
	public function getDefinitions(): array
	{
		return [
			...ServiceDefinitions::getDefinitions(),
		];
	}
}
