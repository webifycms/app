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

namespace App\Test\Unit\Config;

use Illuminate\Container\Container;
use Illuminate\Database\Connectors\ConnectionFactory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\{CoversNothing, Test};
use PHPUnit\Framework\TestCase;
use Webify\Base\Infrastructure\Persistence\Illuminate\ConnectionRegistry;

/**
 * The primary database connection gets its driver and host from the environment.
 *
 * @internal
 */
#[CoversNothing]
final class ConfigTest extends TestCase
{
	/**
	 * An unset driver stays unset while the host keeps its localhost default.
	 */
	#[Test]
	public function testDatabaseDriverStaysUnsetAndHostKeepsDefault(): void
	{
		$this->withDatabaseEnvironment([], function (array $connection): void {
			self::assertNull($connection['driver']);
			self::assertSame('localhost', $connection['host']);
		});
	}

	/**
	 * Getting a connection without DATABASE_DRIVER fails instead of using mysql.
	 */
	#[Test]
	public function testDatabaseConnectionFailsWhenDriverIsUnset(): void
	{
		$this->withDatabaseEnvironment([], function (array $connection): void {
			$registry = new ConnectionRegistry(
				new ConnectionFactory(new Container()),
				[
					'primary' => [
						'driver'   => $connection['driver'],
						'host'     => $connection['host'],
						'database' => 'webifycms',
					],
				],
				'primary',
			);

			$this->expectException(InvalidArgumentException::class);
			$registry->get();
		});
	}

	/**
	 * DATABASE_DRIVER and DATABASE_HOST override the primary connection values.
	 */
	#[Test]
	public function testDatabaseDriverAndHostComeFromTheEnvironment(): void
	{
		$environment = [
			'DATABASE_DRIVER' => 'pgsql',
			'DATABASE_HOST'   => 'database.internal',
		];

		$this->withDatabaseEnvironment($environment, function (array $connection) use ($environment): void {
			self::assertSame($environment['DATABASE_DRIVER'], $connection['driver']);
			self::assertSame($environment['DATABASE_HOST'], $connection['host']);
		});
	}

	/**
	 * Runs a test with the given database environment values and restores what
	 * was set before it.
	 *
	 * @param array<string, string>                                    $environment
	 * @param callable(array{driver: null|string, host: string}): void $assertion
	 */
	private function withDatabaseEnvironment(array $environment, callable $assertion): void
	{
		$original = [];
		$keys     = ['DATABASE_DRIVER', 'DATABASE_HOST'];

		foreach ($keys as $key) {
			$original[$key] = array_key_exists($key, $_ENV) ? $_ENV[$key] : null;
			unset($_ENV[$key]);
		}

		try {
			foreach ($environment as $key => $value) {
				$_ENV[$key] = $value;
			}

			$assertion($this->primaryConnection());
		} finally {
			foreach ($original as $key => $value) {
				if (null === $value) {
					unset($_ENV[$key]);
				} else {
					$_ENV[$key] = $value;
				}
			}
		}
	}

	/**
	 * Loads the application configuration and returns the primary connection.
	 *
	 * @return array{driver: null|string, host: string}
	 */
	private function primaryConnection(): array
	{
		/** @var array{database: array{illuminate: array{connections: array{primary: array{driver: null|string, host: string}}}}} $config */
		$config  = require dirname(__DIR__, 3) . '/config/config.php';
		$primary = $config['database']['illuminate']['connections']['primary'];

		return [
			'driver' => $primary['driver'],
			'host'   => $primary['host'],
		];
	}
}
