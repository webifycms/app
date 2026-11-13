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

namespace App\Test\Unit\Infrastructure\Container;

use App\Application\Assets\AssetsQueryInterface;
use App\Infrastructure\Container\ServiceDefinitions;
use App\Infrastructure\Query\ConfigAssetsQuery;
use App\Infrastructure\Service\ErrorHandler;
use DI\Definition\Helper\FactoryDefinitionHelper;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\{CoversClass, Test, UsesClass};
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Container\DefinitionsInterface;
use Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface;
use Webify\Base\Infrastructure\Contract\View\ViewInterface;

/**
 * ServiceDefinitionsTest tests the application's container definitions.
 *
 * @internal
 */
#[CoversClass(ServiceDefinitions::class)]
#[UsesClass(AssetsQueryInterface::class)]
#[UsesClass(ConfigAssetsQuery::class)]
#[UsesClass(ErrorHandler::class)]
#[UsesClass(ErrorHandlerInterface::class)]
#[UsesClass(FactoryDefinitionHelper::class)]
#[UsesClass(Psr17Factory::class)]
final class ServiceDefinitionsTest extends TestCase
{
	/**
	 * The definitions must fit the contract the container builder reads.
	 */
	#[Test]
	public function testImplementsDefinitionsInterface(): void
	{
		self::assertInstanceOf(DefinitionsInterface::class, new ServiceDefinitions());
	}

	/**
	 * The assets query is the read side of the publishing use case, so the
	 * container has to be able to find it.
	 */
	#[Test]
	public function testGetDefinitionsWiresTheAssetsQuery(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(AssetsQueryInterface::class, $definitions);
	}

	/**
	 * The error handler has dependencies, so it is registered as a factory
	 * that the container can call.
	 */
	#[Test]
	public function testGetDefinitionsContainsErrorHandler(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(ErrorHandlerInterface::class, $definitions);
		self::assertInstanceOf(FactoryDefinitionHelper::class, $definitions[ErrorHandlerInterface::class]);
	}

	/**
	 * Test that the resolved error handler is properly wired by the DI definitions.
	 */
	#[Test]
	public function testDefinitionBuildsErrorHandler(): void
	{
		$view      = self::createStub(ViewInterface::class);
		$container = self::createStub(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			fn (string $id): mixed => match ($id) {
				Psr17Factory::class  => new Psr17Factory(),
				ViewInterface::class => $view,
				default              => null,
			}
		);

		$definition = ServiceDefinitions::getDefinitions()[ErrorHandlerInterface::class];

		self::assertInstanceOf(FactoryDefinitionHelper::class, $definition);

		$callable = $definition->getDefinition(ErrorHandlerInterface::class)->getCallable();

		self::assertIsCallable($callable);
		self::assertInstanceOf(ErrorHandler::class, $callable($container));
	}
}
