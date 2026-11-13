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

use App\Dev\BootstrapperForDevelopment;
use Dotenv\Dotenv;
use Webify\Base\Infrastructure\Container\PhpDiBuilder as ContainerBuilder;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\{Application, Config};

// Bring in the autoloaded classes.
require __DIR__ . '/../vendor/autoload.php';

// Load values from .env if present.
Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

// Read the settings and set up the application.
$config      = new Config(require __DIR__ . '/../config/config.php');
$environment = Environment::prepare($config);
$app         = new Application($config, $environment);

// In development, add the extra tools that make errors easier to see.
if ($environment->isDevelopment() && class_exists(BootstrapperForDevelopment::class)) {
	$app->registerBootstrapper(new BootstrapperForDevelopment());
}

// Start the application for the web.
$app->bootstrap(new ContainerBuilder());
$app->run();
