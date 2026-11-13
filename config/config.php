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

use App\Infrastructure\Bootstrap\{RegisterAssetsOwner, RegisterConsoleCommands, RegisterRoutes};
use App\Infrastructure\Provider\Service as AppServiceProvider;
use Webify\Admin\Infrastructure\Extension\AdminExtension;
use Webify\Base\Infrastructure\Provider\Service as BaseServiceProvider;
use Webify\User\Infrastructure\Extension\UserExtension;

return [
	'name'             => $_ENV['APP_NAME'] ?? 'WebifyCMS',
	'id'               => $_ENV['APP_ID'] ?? 'webifycms',
	'version'          => $_ENV['APP_VERSION'] ?? '0.0.1',
	'basePath'         => dirname(__DIR__),
	'runtimePath'      => dirname(__DIR__) . '/runtime',
	'configPath'       => dirname(__DIR__) . '/config',
	'baseUrl'          => $_ENV['APP_BASE_URL'] ?? 'http://localhost',
	'environment'      => $_ENV['APP_ENV'] ?? 'production',
	'debug'            => filter_var($_ENV['APP_DEBUG'] ?? true, FILTER_VALIDATE_BOOLEAN),
	'bootstrappers'    => [
		RegisterRoutes::class,
		RegisterConsoleCommands::class,
		RegisterAssetsOwner::class,
	],
	'providers'        => [
		BaseServiceProvider::class,
		AppServiceProvider::class,
	],
	// 'adminPath'        => 'administration', // path-based admin (default)
	// 'adminHost'        => 'admin.example.com', // use a dedicated host for the admin
	// 'adminScheme'      => 'https', // optional scheme when using a dedicated host
	// 'adminPort'        => 443, // optional port when using a dedicated host
	'adminPath'        => 'admin',
	'extensions'       => [
		UserExtension::class,
		AdminExtension::class,
	],
	'themes'           => [
		'default' => 'canvas', // a theme id resolved under {basePath}/themes
		// 'active' => 'other-theme-id', // optional — falls back to the `default` theme
	],
	'templates'        => [
		'path' => dirname(__DIR__) . '/templates',
	],
];
