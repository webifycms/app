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

namespace App\Infrastructure\Container;

use App\Application\Assets\AssetsQueryInterface;
use App\Infrastructure\Query\ConfigAssetsQuery;
use App\Infrastructure\Service\ErrorHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;

use function DI\{autowire, factory};

/**
 * Description.
 */
final class ServiceDefinitions implements DefinitionsInterface
{
	/**
	 * {@inheritDoc}
	 */
	public static function getDefinitions(): array
	{
		return [
			AssetsQueryInterface::class  => autowire(ConfigAssetsQuery::class),
			ErrorHandlerInterface::class => factory(
				static function (ContainerInterface $container) {
					/** @var Psr17Factory $factory */
					$factory = $container->get(Psr17Factory::class);

					/** @var ViewInterface $view */
					$view = $container->get(ViewInterface::class);

					return new ErrorHandler($factory, $view);
				}
			),
		];
	}
}
