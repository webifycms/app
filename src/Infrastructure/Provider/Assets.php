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

use Webify\Base\Application\Service\ConfigInterface;
use Webify\Base\Infrastructure\Contract\Provider\AssetsInterface;

/**
 * The source of files for the application itself.
 *
 * Its files live under `assets/` and are copied into `public/assets/` like
 * any other owner's files. The id is always `app` (the role in the ladder),
 * not the name of the site — the application is always the first place looked
 * at, no matter what the site is called.
 *
 * The published folder is named from that id alone and stays the same across
 * changes and releases; the publisher notices when files change and updates
 * what is served, without moving the folder or leaving old folders behind.
 */
final readonly class Assets implements AssetsInterface
{
	/**
	 * The id used in the ladder: always `app`.
	 */
	private const string ID = 'app';

	public function __construct(
		private ConfigInterface $config
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function getId(): string
	{
		return self::ID;
	}

	/**
	 * {@inheritDoc}
	 */
	public function getDirectory(): string
	{
		return $this->config->basePath . '/assets';
	}
}
