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
	'bootstrappers'    => [
		RegisterRoutes::class,
		RegisterConsoleCommands::class,
		RegisterAssetsOwner::class,
	],
	'providers'        => [
		AppServiceProvider::class,
	],
	'adminPath'        => $_ENV['ADMIN_PATH'] ?? null,
	// 'adminHost'        => 'admin.example.com', // use a dedicated host for the admin
	// 'adminScheme'      => 'https', // optional scheme when using a dedicated host
	// 'adminPort'        => 443, // optional port when using a dedicated host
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
	'database'         => [
		'illuminate' => [
			'default'     => 'primary',
			'connections' => [
				'primary' => [
					'driver'    => $_ENV['DATABASE_DRIVER'] ?? null,
					'host'      => $_ENV['DATABASE_HOST'] ?? 'localhost',
					'port'      => $_ENV['DATABASE_PORT'] ?? 3306,
					'database'  => $_ENV['DATABASE_NAME'] ?? 'webifycms',
					'username'  => $_ENV['DATABASE_USER'] ?? 'webifycms',
					'password'  => $_ENV['DATABASE_PASSWORD'] ?? 'webifycms',
					'charset'   => 'utf8',
					'collation' => 'utf8_unicode_ci',
					'prefix'    => 'webify_',
				],
			],
			// Where migration history is stored. "connection" is optional; when it is
			// omitted, migrations use the default database connection.
			'migrations'  => [
				'table'      => 'migrations',
				'connection' => 'primary',
			],
		],
	],
];
