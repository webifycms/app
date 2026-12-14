# WebifyCMS Architecture

The document covers the architecture of the WebifyCMS application and
provides a reference for developers who want to extend the application or
build a new extension.

---

- [Architecture](#architecture)
    - [Dependency Rules](#dependency-rules)
    - [Adding Classes to a Layer](#adding-classes-to-a-layer)
    - [Architecture Tests](#architecture-tests)
- [Directory Structure](#directory-structure)
- [Design Patterns](#design-patterns)
    - [Domain Layer](#domain-layer)
    - [Application Layer](#application-layer)
    - [Infrastructure Layer](#infrastructure-layer)
    - [Contract Layer](#contract-layer)

---

## Architecture

The extension follows a **Domain-Driven Design (DDD)** layered architecture with
a **Clean Architecture** dependency rule set. The source code is organised into
four top-level namespaces under `Webify\Base`:

| Layer              | Namespace                    | Purpose                                                                                                                                       |
|--------------------|------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------|
| **Domain**         | `Webify\Base\Domain`         | Enterprise business rules — entities, value objects, domain events, domain services, and domain contracts (interfaces defined by the domain). |
| **Application**    | `Webify\Base\Application`    | Use cases and their ports, such as `Assets\PublishAssetsAction` and `Service\ConfigInterface`. Thin glue; no infrastructure references. |
| **Infrastructure** | `Webify\Base\Infrastructure` | Framework and library implementations — container, kernels, error handling, database repositories, Symfony/League integrations. |
| **Contract**       | `Webify\Base\Contract`       | Technical utilities and interfaces (e.g. `Collection`, `KeyValueReaderInterface`, `ArraySearchHelper`) that any layer may use. Depends on no layer. |

### Dependency Rules

The following rules are enforced by automated architecture tests
(see [Architecture Tests](#architecture-tests)):

```
┌──────────┐
│ Contract │  ← used by any layer, depends on nothing
└──────────┘

  ┌───────────┐
  │  Domain   │  ← innermost — entities, business rules
  └─────┬─────┘
        │
  ┌─────▼───────┐
  │ Application │  ← thin glue, no infrastructure
  └─────┬───────┘
        │
  ┌─────▼──────────┐
  │ Infrastructure │  ← implements domain & app contracts
  └────────────────┘
```

| Rule                                                                | Description                                                                                                                                                |
|---------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Domain** must not depend on **Application** or **Infrastructure** | The domain layer is the innermost ring. It may use **Contract** utilities but must not reference application or infrastructure code.                       |
| **Application** must not depend on **Infrastructure**               | Application interfaces sit between domain and infrastructure. They define contracts (e.g. `ConfigInterface`) without referencing concrete implementations. |
| **Contract** must not depend on any layer                           | Contract contains purely technical utilities. It must be completely independent of domain, application, and infrastructure code.                           |
| **Infrastructure** may depend on any layer                          | Infrastructure implements domain and application interfaces. This is the Dependency Inversion Principle in action.                                         |

### Adding Classes to a Layer

When extending the application or building a new extension, place your classes
in the appropriate namespace:

**Domain layer** — business logic, entities, and domain-specific interfaces:

```php
namespace Webify\Base\Domain\ValueObject;

use Webify\Base\Domain\Service\SomeDomainInterface;

final readonly class SomeValueObject
{
    public function __construct(
        private string $value,
    ) {}

    public function asString(): string
    {
        return $this->value;
    }
}
```

**Application layer** — application-level contracts:

```php
namespace Webify\Base\Application\Service;

interface SomeAppInterface
{
    public function execute(string $input): string;
}
```

**Infrastructure layer** — framework implementations of domain or application contracts:

```php
namespace Webify\Base\Infrastructure\Service;

use Webify\Base\Application\Service\SomeAppInterface;

final readonly class SomeImplementation implements SomeAppInterface
{
    public function execute(string $input): string
    {
        return strtoupper($input);
    }
}
```

**Contract layer** — technical utilities with zero dependencies on other layers:

```php
namespace Webify\Base\Contract;

interface SomeTechnicalInterface
{
    public function transform(mixed $input): mixed;
}
```

### Architecture Tests

Architecture rules live in `test/Architecture/ArchitectureSpec.php` and are
enforced through [phpat](https://github.com/phpat/phpat), running as part of
the PHPStan analysis pipeline:

```bash
vendor/bin/phpstan analyse
```

phpat rules use a fluent API. Example:

```php
public function testDomainDoesNotDependOnApplicationOrInfrastructure(): Rule
{
    return PHPat::rule()
        ->classes(Selector::inNamespace('Webify\Base\Domain'))
        ->shouldNot()
        ->dependOn()
        ->classes(
            Selector::inNamespace('Webify\Base\Application'),
            Selector::inNamespace('Webify\Base\Infrastructure'),
        )
        ->because('Domain is the innermost layer and must not depend on outer layers');
}
```

When you add a new class, ensure it does not introduce unwanted dependencies
between layers. The architecture tests will flag violations.

---

## Directory Structure

```
src/
├── Application/
│   ├── Assets/
│   │   ├── ProviderInterface.php            ← A source of browser files
│   │   ├── PublisherInterface.php           ← Copies one source into the web root
│   │   ├── ProviderQueryInterface.php       ← Lists the sources to publish
│   │   ├── PublishAssetsAction.php          ← Publishes every source
│   │   └── PublishAssetsResult.php          ← What the action reports
│   └── Service/
│       └── ConfigInterface.php              ← Application-wide contracts
│
├── Contract/
│   ├── ArraySearchHelper.php               ← Dot-notation array access trait
│   ├── EscaperInterface.php                 ← HTML escaping contract
│   ├── KeyValueReaderInterface.php          ← Read-only key-value contract
│   ├── Collection/
│   │   └── Collection.php                  ← Generic type-safe collection
│   ├── Exception/
│   │   ├── InvalidCollectionIndexException.php
│   │   ├── InvalidCollectionItemTypeException.php
│   │   └── TranslatableExceptionInterface.php
│   └── Translation/
│       └── ExceptionTranslation.php        ← i18n exception DTO
│
├── Domain/
│   ├── Contract/                           ← Domain-defined interfaces
│   │   ├── Authentication/                 ← Credentials, strategies, ACL
│   │   ├── Authorization/                  ← Resources, subjects, rules
│   │   └── Identity/                       ← Password hashing
│   ├── Entity/
│   │   └── AggregateRoot.php               ← Base aggregate with event recording
│   ├── Event/
│   │   ├── DomainEventInterface.php
│   │   └── DomainEventPublisherInterface.php
│   ├── Exception/                          ← Domain-specific exceptions
│   ├── Service/                            ← Domain service contracts
│   │   ├── SlugifyInterface.php
│   │   └── UlidGeneratorInterface.php
│   └── ValueObject/                        ← Immutable self-validating wrappers
│
└── Infrastructure/
    ├── Container/                          ← DI container building
    │   ├── Definitions/                    ← One file per area of the kernel
    │   │   ├── ConsoleDefinitions.php
    │   │   ├── EventDefinitions.php
    │   │   ├── HttpDefinitions.php
    │   │   ├── LoggingDefinitions.php
    │   │   └── ServiceDefinitions.php
    │   └── PhpDiBuilder.php                ← The default container builder
    ├── Contract/                           ← Infrastructure-level contracts
    │   ├── Assets/                         ← Import map, owner registry, pipeline
    │   ├── Bootstrap/
    │   │   ├── BootstrapContext.php
    │   │   ├── ConsoleBootstrapperInterface.php
    │   │   └── HttpBootstrapperInterface.php
    │   ├── Container/
    │   │   ├── BuilderInterface.php
    │   │   └── DefinitionsInterface.php
    │   ├── Error/
    │   │   └── ErrorHandlerInterface.php
    │   ├── Extension/
    │   │   ├── ExtensionInterface.php
    │   │   └── ExtensionRegistryInterface.php
    │   ├── Http/                           ← The current request, read and write
    │   ├── Kernel/
    │   │   ├── ConsoleInterface.php
    │   │   └── HttpInterface.php
    │   ├── Provider/
    │   │   ├── AssetsInterface.php
    │   │   └── ServiceInterface.php
    │   ├── Routing/
    │   ├── Template/
    │   │   ├── DocumentInjectorInterface.php
    │   │   ├── LayoutResolverInterface.php
    │   │   ├── LayoutSelection.php
    │   │   ├── RendererInterface.php
    │   │   └── ResolverInterface.php
    │   ├── Theme/
    │   ├── Url/
    │   └── View/
    │       └── ViewInterface.php
    ├── Environment/                        ← Runtime environment detection
    │   ├── Environment.php
    │   └── Type.php
    ├── Event/                              ← Domain event publishing (League)
    │   └── LeagueDomainEventPublisher.php
    ├── Exception/                          ← Infrastructure exceptions
    ├── Helper/                             ← Shared helpers (escaping)
    ├── Kernel/                             ← Entry points (HTTP, Console)
    │   ├── Http.php
    │   └── Console.php
    ├── Presentation/
    │   ├── Console/Command/                ← PublishAssets, ClearCache, WarmCache, ValidateTheme
    │   └── Http/                           ← Shared controller base and middleware
    ├── Provider/                           ← Service providers
    │   ├── AssetsDirectory.php
    │   └── Service.php                     ← The kernel's own provider
    ├── Service/                            ← Implementations (config, slug, ULID, rendering, …)
    │   ├── Application.php
    │   ├── Config.php
    │   ├── SymfonyAsciiSlugify.php
    │   └── SymfonyUlidGenerator.php
    ├── Theme/                              ← Manifest reading and validation
    └── ValueObject/                        ← Resolved templates and asset identities
```

---

## Assets

The asset system is a small pipeline plus one registry, and it has **no build
step**: every owner ships plain files under a conventional `assets/` directory.

| Concern | Where | Responsibility |
|---------|-------|----------------|
| **Owner identity** | `Infrastructure\ValueObject\Assets\Owner` | An id (a slug) and the published directory it maps to — `Hash::identity($id)`, crc32, six hex chars. The single hashing policy. |
| **Asset name** | `Infrastructure\ValueObject\Assets\Name` | Parses `owner:path`; validates the id charset and refuses a climbing path. |
| **Discovery** | `OwnerRegistryInterface` | The ladder, highest priority first: application → active theme → default theme → configured extensions. A theme or extension is discovered at `<root>/assets/`. |
| **Resolution** | `PipelineInterface` / `NativeModulePipeline` | Turns a name into a URL or an entry-point tag; `<link>` for `.css`, `<script type="module">` for `.js`, `?v=` content hash for cache-busting. |
| **Import map** | `ImportMapInterface` | Merges each owner's `imports.json` declarations, first declaration wins. |
| **Publishing** | `Application\Assets\PublisherInterface` | Mirrors an owner's source into `public/assets/<hash>/`, fingerprints the source, prunes stale files, and never writes anything executable (`imports.json`, dotfiles, `.php`-like extensions). |

Two directions meet in the registry: **publishing** walks the ladder and copies each
owner in turn, and **runtime resolution** walks the same ladder and commits to the
first owner that publishes the file. The kernel's `assets:publish` command and
`$view->asset()` therefore agree by construction. See
[guide.md](guide.md#assets) for the developer-facing walkthrough and
`themes/theme-canvas/docs/ui-contract.md` for the styling contract built on top.

---

## Design Patterns

Each layer follows consistent patterns that make the code predictable and
easy to extend.

### Domain Layer

| Pattern                   | Where                                                           | Description                                                                                                                                                                           |
|---------------------------|-----------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Value Object**          | `Domain\ValueObject\*`                                          | Immutable wrappers that validate on construction. `Email`, `Slug`, `AggregateId`, `DateTime`, `SecureToken` all enforce their own invariants and expose behaviour — not just getters. |
| **Aggregate**             | `Domain\Entity\AggregateRoot`                                   | Base entity that records domain events during a transaction and releases them for publishing after the transaction completes.                                                         |
| **Domain Event**          | `Domain\Event\*`                                                | Immutable records of something that happened in the domain (`DomainEventInterface`). Published via `DomainEventPublisherInterface` so side effects are decoupled from business logic. |
| **Factory Method**        | `Domain\Exception\*`                                            | Static named constructors replace guesswork. Exceptions like `AccessDeniedException::deniedFor()` and `DateTimeException::forInvalidDatetime()` encode intent directly in the call.   |
| **Strategy**              | `Domain\Contract\Authentication\*`                              | Authentication strategies (`PasswordBaseInterface`, `ChallengeBasedInterface`) are interchangeable algorithms selected at runtime through `StrategyInterface`.                        |
| **Anti-Corruption Layer** | `Domain\Contract\Authentication\UserCredentialsLookupInterface` | Shields the domain from external user-store implementations by defining a narrow, domain-specific interface.                                                                          |
| **Translation DTO**       | `Domain\Contract\Translation\*`                                 | `ExceptionTranslation` carries a group, key, and parameters so exceptions can produce translated messages without coupling to any i18n library.                                       |

### Application Layer

| Pattern               | Where                   | Description                                                                                                    |
|-----------------------|-------------------------|----------------------------------------------------------------------------------------------------------------|
| **Service Interface** | `Application\Service\*` | Thin contracts like `ConfigInterface` that abstract infrastructure details behind a stable, non-framework API. |

### Infrastructure Layer

| Pattern                  | Where                                            | Description                                                                                                                                                                                                    |
|--------------------------|--------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Adapter**              | `Infrastructure\Service\*`                       | Wraps library classes behind domain interfaces. `SymfonyAsciiSlugify` → `SlugifyInterface`, `SymfonyUlidGenerator` → `UlidGeneratorInterface`, `LeagueDomainEventPublisher` → `DomainEventPublisherInterface`. |
| **Service Provider**     | `Infrastructure\Provider\*`                      | `getDefinitions()` adds container bindings before the container is built; a separate HTTP or console bootstrapper wires routes, middleware, and commands afterwards.                                            |
| **Error Handler**       | `Infrastructure\Contract\Error\ErrorHandlerInterface` | Defines a contract for generating error responses. The HTTP kernel catches exceptions, logs them, and delegates to the `ErrorHandlerInterface` implementation to produce an appropriate response.               |
| **Builder**              | `Infrastructure\Container\PhpDiBuilder` | Encapsulates the construction of a fully configured PHP-DI container: autowiring, compilation mode, provider loading, and extension discovery.                                                                 |
| **Invokable Controller** | `Infrastructure\Presentation\Http\Controller\*`  | Controllers are single-action `__invoke(ServerRequestInterface): ResponseInterface` classes extending the kernel's base `Controller`, which supplies the view and the response plumbing; a page is built with `render()`, already-rendered markup with `html()`. |
| **Dependency Injection** | `Infrastructure\Container\Definitions\*`         | One definitions class per area of the kernel (HTTP, console, events, logging, services), merged by the kernel's provider.                                                                                      |

### Contract Layer

| Pattern                 | Where                              | Description                                                                                                                                                                                |
|-------------------------|------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Collection**          | `Contract\Collection\Collection`   | Generic abstract collection with type-safe `add`, `map`, `filter`, `reduce`, `merge`, `find`, `contains`, and iteration. The type of contained items is enforced in the concrete subclass. |
| **Key-Value Reader**    | `Contract\KeyValueReaderInterface` | Read-only key-value access (`has`, `get`) that keeps callers decoupled from the storage mechanism.                                                                                         |
| **Array Search Helper** | `Contract\ArraySearchHelper`       | Reusable trait for recursive dot-notation array lookups. Used by the `Config` implementation.                                                                                              |
