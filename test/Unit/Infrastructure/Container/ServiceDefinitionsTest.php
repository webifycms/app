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

use App\Infrastructure\Container\ServiceDefinitions;
use App\Infrastructure\Service\{ErrorHandler, LazyErrorHandler};
use DI\Definition\Helper\{CreateDefinitionHelper, FactoryDefinitionHelper};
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
#[UsesClass(ErrorHandler::class)]
#[UsesClass(ErrorHandlerInterface::class)]
#[UsesClass(FactoryDefinitionHelper::class)]
#[UsesClass(CreateDefinitionHelper::class)]
#[UsesClass(LazyErrorHandler::class)]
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
	 * The interface is a small holder so a successful request does not build
	 * the view and template files it would only need for an error page.
	 */
	#[Test]
	public function testGetDefinitionsContainsLazyErrorHandler(): void
	{
		$definitions = ServiceDefinitions::getDefinitions();

		self::assertArrayHasKey(ErrorHandlerInterface::class, $definitions);

		$definition = $definitions[ErrorHandlerInterface::class];

		self::assertInstanceOf(CreateDefinitionHelper::class, $definition);
		self::assertSame(
			LazyErrorHandler::class,
			$definition->getDefinition(ErrorHandlerInterface::class)->getClassName()
		);
	}

	/**
	 * The real handler still gets the response factory and the view from the
	 * container, so an error page is built the same way as before.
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

		$definition = ServiceDefinitions::getDefinitions()[ErrorHandler::class];

		self::assertInstanceOf(FactoryDefinitionHelper::class, $definition);

		$callable = $definition->getDefinition(ErrorHandler::class)->getCallable();

		self::assertIsCallable($callable);
		self::assertInstanceOf(ErrorHandler::class, $callable($container));
	}
}
