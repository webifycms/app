# Database

WebifyCMS uses `illuminate/database` for database connections, the query
builder, schema changes, and migrations. Eloquent models are not the default
persistence pattern. Domain code must not depend on Illuminate or ORM classes.

This page describes the database setup that ships with `webifycms/ext-base`.

---

- [Configuration](#configuration)
- [Repositories](#repositories)
- [Migrations](#migrations)
- [Console commands](#console-commands)

---

## Configuration

Database settings live in `config/config.php` under `database.illuminate`.

```php
'database' => [
    'illuminate' => [
        'default' => 'primary',
        'connections' => [
            'primary' => [
                'driver' => $_ENV['DATABASE_DRIVER'] ?? null,
                'host' => $_ENV['DATABASE_HOST'] ?? 'localhost',
                'port' => $_ENV['DATABASE_PORT'] ?? 3306,
                'database' => $_ENV['DATABASE_NAME'] ?? 'webifycms',
                'username' => $_ENV['DATABASE_USER'] ?? 'webifycms',
                'password' => $_ENV['DATABASE_PASSWORD'] ?? 'webifycms',
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => 'webify_',
            ],
        ],
        // Optional. "connection" can be omitted to use the default connection.
        'migrations' => [
            'table' => 'migrations',
            'connection' => 'primary',
        ],
    ],
],
```

- `default` names the connection used when no name is given.
- `connections` contains the connection settings passed to Illuminate's
  connection factory. `driver` is required: when `DATABASE_DRIVER` is unset,
  the first database connection attempt fails instead of assuming `mysql`.
- `migrations.table` is the table that records which migrations have run. It
  defaults to `migrations`.
- `migrations.connection` selects the connection used for migration tracking and
  migration work. When it is omitted, migrations use the default connection.

## Repositories

Keep Domain interfaces free of database details. Put the query-builder code in
Infrastructure and map rows to domain objects.

`Webify\Base\Infrastructure\Persistence\Illuminate\Repository` provides a
`connection()` helper that returns the configured Illuminate connection.

```php
<?php

declare(strict_types=1);

namespace Webify\User\Infrastructure\Persistence\Illuminate;

use Webify\Base\Infrastructure\Persistence\Illuminate\Repository;
use Webify\User\Domain\Entity\User;
use Webify\User\Domain\Repository\UserRepositoryInterface;
use Webify\User\Domain\ValueObject\UserId;

final readonly class UserRepository extends Repository implements UserRepositoryInterface
{
    public function getById(UserId $id): User
    {
        $row = $this->connection()->table('users')->where('id', $id->toNative())->first();

        if (null === $row) {
            // throw an exception
        }

        return User::reconstitute(/* map row to domain values */);
    }

    public function persist(User $user): void
    {
        $this->connection()->table('users')->updateOrInsert(
            ['id' => $user->id->toNative()],
            [
                'email' => $user->email->toNative(),
                // map other fields
            ],
        );
    }
}
```

Use `ConnectionRegistryInterface` when you need a named connection outside a
repository. For read-heavy screens, prefer query-builder DTO/read-model queries
instead of loading whole aggregates.

## Migrations

Create timestamp-prefixed migration files in the extension's Infrastructure
folder, for example:

```text
src/Infrastructure/Persistence/Migration/2026_12_20_100000_create_users_table.php
```

Migrations extend `Webify\Base\Infrastructure\Persistence\Illuminate\Migration`.
The runner injects the connection registry before `up()` or `down()` runs, so
schema and query-builder work use a configured connection instead of a facade.

```php
<?php

declare(strict_types=1);

use Webify\Base\Infrastructure\Persistence\Illuminate\Migration;

return new class extends Migration {
    public function up(): void
    {
        $this->schema()->create('users', static function ($table): void {
            $table->char('id', 26)->primary(); // ULID
            $table->string('email')->unique();
            $table->timestamps();
        });

        // Query builder access is also available:
        // $this->connections()->get()->table('users')->insert([...]);
    }

    public function down(): void
    {
        $this->schema()->dropIfExists('users');
    }
};
```

Register the migration folder from a console bootstrapper so the runner can find
it:

```php
<?php

declare(strict_types=1);

namespace Webify\User\Infrastructure\Bootstrap;

use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\ConsoleBootstrapperInterface;
use Webify\Base\Infrastructure\Persistence\Illuminate\MigrationPathRegistry;

final class RegisterMigrations implements ConsoleBootstrapperInterface
{
    public function bootstrap(ContainerInterface $container): void
    {
        $container->get(MigrationPathRegistry::class)
            ->add(__DIR__ . '/../Persistence/Migration');
    }
}
```

Use ULID string keys (`char(26)`) for primary keys when IDs are generated with
`UlidGeneratorInterface`.

## Console commands

The base extension registers these commands:

```bash
php bin/console migrate
php bin/console migrate --pretend
php bin/console migrate:rollback
php bin/console migrate:rollback --step=2 --pretend
php bin/console migrate:status
```

- `migrate` runs pending migrations from every registered path.
- `migrate --pretend` shows the SQL without changing data.
- `migrate:rollback` reverses the last migration batch.
- `migrate:rollback --step=N` reverses the last `N` batches.
- `--pretend` on rollback shows the SQL without changing data.
- `migrate:status` shows which registered migrations have run.
