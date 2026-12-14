# WebifyCMS Guide

A practical walkthrough of bootstrapping, configuring, and extending a
WebifyCMS application. This guide covers the infrastructure layer —
everything from environment variables and configuration to service
providers, extensions, assets, templates, kernels, controllers, and error
handling.

---

- [Environment Variables](#environment-variables)
    - [Available Variables](#available-variables)
    - [Setup](#setup)
- [Configuration](#configuration)
    - [The Config Interface](#the-config-interface)
    - [Creating a Config Instance](#creating-a-config-instance)
    - [Reading Values](#reading-values)
    - [Immutability with `with()`](#immutability-with-with)
- [Environment](#environment)
    - [Factory Method](#factory-method)
    - [Runtime Checks](#runtime-checks)
- [Application Lifecycle](#application-lifecycle)
    - [Phase 1: Instantiation](#phase-1-instantiation)
    - [Phase 2: Bootstrap](#phase-2-bootstrap)
    - [Phase 3: Run](#phase-3-run)
- [Container Building](#container-building)
    - [Container Builder Interface](#container-builder-interface)
    - [PHP-DI Builder](#php-di-builder)
    - [Cached Container and Deployments](#cached-container-and-deployments)
- [Service Providers](#service-providers)
    - [ServiceInterface](#serviceinterface)
    - [Bootstrappers](#bootstrappers)
    - [Registration Methods](#registration-methods)
    - [Constructor Constraints](#constructor-constraints)
- [Extensions](#extensions)
    - [Extension Interface](#extension-interface)
    - [Registration](#registration)
- [Assets](#assets)
    - [The Asset Directory](#the-asset-directory)
    - [The Import Map](#the-import-map)
    - [Publishing](#publishing)
    - [Referencing an Asset](#referencing-an-asset)
- [Templates](#templates)
    - [Kinds of file](#kinds-of-file)
    - [Which file wins](#which-file-wins)
    - [Filling a page](#filling-a-page)
- [Kernels](#kernels)
    - [HTTP Kernel](#http-kernel)
    - [Console Kernel](#console-kernel)
- [Controllers](#controllers)
    - [Structure](#structure)
    - [Rendering a page](#rendering-a-page)
    - [Registration](#registration)
- [Error Handling](#error-handling)
    - [Error Handler Interface](#error-handler-interface)
    - [Flow](#flow)
- [Complete Bootstrap Example](#complete-bootstrap-example)
- [Architecture Tests](#architecture-tests)
    - [Running Tests](#running-tests)
    - [Writing Rules](#writing-rules)

---

## Environment Variables

Sensitive and environment-specific values are managed through `.env` files
using [vlucas/phpdotenv](https://github.com/vlucas/phpdotenv). The `.env` file
is loaded **before** the config array, so `$_ENV` values are available when
`config/config.php` is evaluated.

### Available Variables

The supported variables are documented in `.env.example`:

| Variable      | Default       | Description                                         |
|---------------|---------------|-----------------------------------------------------|
| `APP_NAME`    | `WebifyCMS`   | Application name                                    |
| `APP_ID`      | `webifycms`   | Application identifier                              |
| `APP_VERSION` | `0.0.1`       | Application version                                 |
| `APP_ENV`     | `production`  | Runtime environment (`production` or `development`) |

### Setup

Copy `.env.example` to `.env` and adjust as needed:

```bash
cp .env.example .env
```

> **Note:** `.env` is gitignored. Never commit secrets or environment-specific
> values to the repository.

> **Important:** Don't try to read an environment variable outside the config file,
> it should be read from the config array only.

---

## Configuration

The configuration system is built around the `ConfigInterface` and its concrete
implementation `Config`.

### The Config Interface

`ConfigInterface` (`Webify\Base\Application\Service\ConfigInterface`) defines
the application configuration contract using PHP 8.4 property hooks:

```php
interface ConfigInterface extends KeyValueReaderInterface
{
    public const string CACHE_DIR = 'cache';
    public const string LOG_DIR   = 'log';

    public string $basePath { get; }
    public string $runtimePath { get; }
    public string $configPath { get; }
    public string $cachePath { get; }
    public string $logPath { get; }
    public string $baseUrl { get; }

    public function with(array $config): ConfigInterface;
}
```

### Creating a Config Instance

The concrete implementation `Webify\Base\Infrastructure\Service\Config` accepts
an associative array and computes `cachePath` and `logPath` from `runtimePath`:

```php
use Webify\Base\Infrastructure\Service\Config;

$config = new Config([
    'basePath'    => '/var/www/app',
    'runtimePath' => '/var/www/app/var',
    'configPath'  => '/var/www/app/config',
    'baseUrl'     => 'https://example.com',
    'id'          => 'my-app',
]);
```

### Reading Values

The config also supports arbitrary key-value storage via
`get(string $key, mixed $default = null): mixed` and
`has(string $key): bool`, inherited from `KeyValueReaderInterface`.

### Immutability with `with()`

The `with()` method returns a new instance with the given configuration
merged in, enabling immutable config overrides:

```php
$config = $baseConfig->with(['id' => 'my-app']);
```

---

## Environment

The environment is managed through `Webify\Base\Infrastructure\Environment\Environment`,
a final readonly class.

### Factory Method

The environment is created via the static factory `prepare()`:

```php
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Environment\Type;

$environment = Environment::prepare($config);
```

### Runtime Checks

The environment object provides several runtime checks:

```php
$environment->isProduction();   // true when Type::Production
$environment->isDevelopment();  // true when Type::Development
$environment->isDebugEnabled(); // controlled by config key 'debug'
```

The config must contain an `environment` key matching one of the `Type` enum
values (`'production'` or `'development'`). Debug mode follows that value:
`development` shows full error details, `production` never does.

The environment is sourced from the `.env` file via `$_ENV['APP_ENV']` and
defaults to `production` when unset, so an install without a `.env` file does
not expose error details. There is no debug setting to override it.

---

## Application Lifecycle

`Webify\Base\Infrastructure\Service\Application` is the central bootstrap
class. Its lifecycle follows three phases.

### Phase 1: Instantiation

Validate paths and create runtime directories.

```php
$app = new Application($config, $environment);
```

### Phase 2: Bootstrap

Build the DI container and run bootstrappers. Providers and bootstrappers must
be registered *before* bootstrapping.

```php
$app->registerProvider(new MyServiceProvider());
$app->registerBootstrapper(new MyBootstrapper());
$app->bootstrap(new PhpDiBuilder());
```

### Phase 3: Run

Dispatch the HTTP request or console command.

```php
$app->run();         // HTTP
$app->runConsole();  // CLI (returns exit code)
```

---

## Container Building

The container is built by implementations of
`Webify\Base\Infrastructure\Contract\Container\BuilderInterface`.

### Container Builder Interface

```php
interface BuilderInterface
{
    public function build(Application $app): ContainerInterface;
}
```

### PHP-DI Builder

The default is `PhpDiBuilder`, which uses PHP-DI. The builder receives the
`Application` instance, giving it access to the config, environment, and any
previously registered providers and bootstrappers:

- Autowiring is enabled
- `ConfigInterface` and `Environment` are pre-registered as shared services
- Service definitions are loaded from the `providers` config array
- Bootstrappers are registered from the `bootstrappers` config array
- Extension providers and bootstrappers are loaded from the `extensions` config array
- In production mode, compilation and proxy file generation are enabled,
  writing to the cache path defined in config

```php
use Webify\Base\Infrastructure\Container\PhpDiBuilder;

$app->bootstrap(new PhpDiBuilder());
```

### Cached Container and Deployments

In production the builder writes a compiled container into the configured cache
path, and the router keeps its compiled match data there as well. It also saves
the asset hashes. PHP-DI reads the compiled container as-is and never checks
whether the services still match the source, and old match data can point at
controllers that no longer exist. A deployment must therefore refresh them after
changing code or settings:

```bash
php bin/console cache:clear
php bin/console cache:warmup
php bin/console assets:publish
```

`cache:clear` removes the compiled container, the saved route match data and the
saved asset hashes. `cache:warmup` builds a fresh compiled container. The route
data is written on the first production request and rebuilt when the route list
changes, so there is no separate route command. Console bootstrappers never run
during a web request and web bootstrappers never run during a console command;
a bootstrapper needed by both implements both interfaces.

Editing an HTML template needs no cache step: there is no compiled-template
cache in v1. Run `assets:publish` after changing an asset.

After bootstrapping, the PSR-11 container is available anywhere in your
application by type-hinting `Psr\Container\ContainerInterface`. The container
registers itself as a shared service, so it can be injected into constructors
of controllers, service providers, or any other class resolved by the DI
container:

```php
use Psr\Container\ContainerInterface;

final readonly class SomeService
{
    public function __construct(
        private ContainerInterface $container,
    ) {}

    public function doSomething(): void
    {
        $router = $this->container->get(Router::class);
        // ...
    }
}
```

---

## Service Providers

Two contracts split the work: a **service provider** contributes container
definitions before the container is built, and a **bootstrapper** runs once it
has been built.

### ServiceInterface

`Webify\Base\Infrastructure\Contract\Provider\ServiceInterface` provides
container definitions **before** the container is built:

```php
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;

final class MyProvider implements ServiceInterface
{
    public function getDefinitions(): array
    {
        return [
            'my.service' => DI\autowire(MyService::class),
        ];
    }
}
```

### Bootstrappers

Web bootstrappers implement
`Webify\Base\Infrastructure\Contract\Bootstrap\HttpBootstrapperInterface`;
command bootstrappers implement `ConsoleBootstrapperInterface`. Both run
**after** the container is built, so routes, middleware, listeners and commands
can be added. A bootstrapper that both entry points need implements both
interfaces.

```php
use League\Route\Router;
use Psr\Container\ContainerInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\HttpBootstrapperInterface;

final class MyBootstrapper implements HttpBootstrapperInterface
{
    public function bootstrap(ContainerInterface $container): void
    {
        $router = $container->get(Router::class);
        $router->map('GET', '/hello', new HelloController());
    }
}
```

A single class may implement a service provider contract and a bootstrapper
contract. The base extension's
`Webify\Base\Infrastructure\Provider\Service` implements `ServiceInterface` and
merges the kernel's definition groups (HTTP, console, events, logging, services)
into one set:

```php
final class Service implements ServiceInterface
{
    public function getDefinitions(): array
    {
        return [
            ...HttpDefinitions::getDefinitions(),
            ...ConsoleDefinitions::getDefinitions(),
            ...EventDefinitions::getDefinitions(),
            ...LoggingDefinitions::getDefinitions(),
            ...ServiceDefinitions::getDefinitions(),
        ];
    }
}
```

### Registration Methods

Providers and bootstrappers can reach the application in two ways:

**Direct registration** — passed as an instance to `$app->registerProvider()` or
`$app->registerBootstrapper()`. The object may have any constructor dependencies
because you construct it yourself:

```php
$app->registerProvider(new MyProvider($someDependency));
$app->registerBootstrapper(new MyBootstrapper($someDependency));
```

**Config autodiscovery** — listed as class-strings in the `providers` and
`bootstrappers` config arrays. The container builder instantiates them with
`new $class()`.

```php
$config = new Config([
    'providers' => [
        MyProvider::class,
    ],
    'bootstrappers' => [
        MyBootstrapper::class,
    ],
]);
```

### Constructor Constraints

Providers listed in the config `providers` array and bootstrappers listed in the
`bootstrappers` array **must have a parameterless constructor** (or no explicit
constructor at all) since the builder does not resolve their dependencies from
the container.

The same applies to what an extension returns from `getProviders()` and
`getBootstrappers()` — they are also instantiated with `new $class()` and must
have no required constructor parameters.

If a bootstrapper needs container services, it pulls them from the
`ContainerInterface` argument passed to `bootstrap()` — not from its own
constructor.

Everything is registered before bootstrapping:

```php
$app->registerProvider(new MyProvider());
$app->registerBootstrapper(new MyBootstrapper());
$app->bootstrap(new PhpDiBuilder());
```

---

## Extensions

Extensions represent reusable packages that bundle multiple service providers.

### Extension Interface

They implement `ExtensionInterface`:

```php
use Webify\Base\Infrastructure\Contract\Bootstrap\ConsoleBootstrapperInterface;
use Webify\Base\Infrastructure\Contract\Bootstrap\HttpBootstrapperInterface;
use Webify\Base\Infrastructure\Contract\Extension\ExtensionInterface;
use Webify\Base\Infrastructure\Contract\Provider\ServiceInterface;

final class MyExtension implements ExtensionInterface
{
    public function getId(): string
    {
        return 'my_extension';
    }

    public function getSlug(): string
    {
        return 'my-extension';
    }

    public function getName(): string
    {
        return 'My Extension';
    }

    /** @return list<HttpBootstrapperInterface|ConsoleBootstrapperInterface> */
    public function getBootstrappers(): array
    {
        return [
            new MyExtensionBootstrapper(),
        ];
    }

    /** @return list<ServiceInterface> */
    public function getProviders(): array
    {
        return [
            new MyExtensionServiceProvider(),
        ];
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }
}
```

An extension also reports where its templates and files live: `getTemplatePath()`
is the folder searched for its views, `getRootPath()` locates the conventional
`assets/` directory, and `getAssetsProvider()` is only for files published from
somewhere else (return `null` for the ordinary case).

### Registration

Extensions are registered via the `extensions` config array:

```php
$config = new Config([
    'extensions' => [
        MyExtension::class,
    ],
]);
```

During container building, each extension's bootstrappers are registered and
each of its providers' definitions is added to the container — just like
directly registered ones.

---

## Assets

There is **no bundler** in the stack: every owner — the application, a theme, an
extension — ships plain files and the kernel serves them. Nothing about assets is
declared in PHP or in a manifest.

### Themes and installation (current)

Themes are separate packages. **Now**, themes are installed with Composer (package type `webifycms-theme`) and placed under the application’s `themes/` directory by the Composer installers configuration; the active theme is selected by manifest `id` in app config. A future **`ext-marketplace`** extension will provide admin install/uninstall (WordPress-style); until then Composer is the supported path. See `themes/theme-canvas/docs/usage/index.md` for the theme-canvas walkthrough.

### The Asset Directory

An owner ships assets at a conventional path: `<package-root>/assets/`. The kernel
discovers it for the application, the active theme, the default theme and every
configured extension; an owner without such a directory is simply skipped. For an
extension, `<package-root>` comes from `ExtensionInterface::getRootPath()`.

```
themes/theme-canvas/
└── assets/
    ├── imports.json        # optional import map (never published)
    ├── css/main.css
    └── js/main.js
```

Two things are never copied into the web root: the import map file (`imports.json`) and
dotfiles. The publisher also skips files a PHP-enabled host could execute
(`.php`, `.phtml`, `.phar`, `.cgi`, `.sh`, `.py`, …). Everything else is
published verbatim.

### The Import Map

Browsers have no bare specifiers — `import Alpine from 'alpinejs'` needs a mapping.
Declare one beside the assets in `assets/imports.json`:

```json
{
  "imports": {
    "alpinejs": "vendor/alpine.esm.js"
  }
}
```

Targets are relative to the owner's published directory. The kernel resolves each
target through the same pipeline as any other asset, merges the maps in ladder
order (first declaration wins) and injects the result into the document itself:
`ImportMapDocumentInjector` adds one `<script type="importmap">` to `<head>` when
an owner declares something, and adds nothing when none does. A page never writes
it and no template calls a helper for it. Declare `imports.json` only when you need
a bare specifier; a plain `<script type="module">` needs nothing.

### Publishing

Publishing is a command, not a request step — the application does **zero**
filesystem work at bootstrap:

```bash
php bin/console assets:publish
```

It walks the ladder and copies each owner's `assets/` to
`public/assets/<hash>/`, where `<hash>` derives from the owner id alone (`app`,
`canvas`, `webifycms-admin`, …), so the directory is stable across edits and version
bumps. The command is idempotent. **A deployment that skips it serves no assets.**

Publishing is deliberately not a Composer hook: it writes into the web root, and a
`composer install` should not do that. Run it explicitly after installing and after
any asset change.

In production, the content hashes used by `?v=` are cached in the same runtime
cache so a normal request does not read and hash each asset again. The cache
stores each file's size and modification time beside its hash and recalculates a
hash when either changes. `php bin/console cache:clear` removes that cache when a
deployment needs a clean start.

### Referencing an Asset

A template writes an ordinary relative path, and `assets/…` is the only form the
kernel rewrites:

```html
<link rel="stylesheet" href="assets/css/main.css">
<script type="module" src="assets/js/main.js"></script>
<img src="assets/img/logo.png" alt="">
```

Each reference is resolved against **the package whose file it is written in**,
before any node moves between documents, and replaced with that package's
published address:

```
assets/css/main.css  →  /assets/aab30b/css/main.css?v=3713df974e
```

The whole reference after `assets/` — query and fragment included — is handed to
the pipeline, which appends the content hash. That `?v=` value is what stops a
browser cache from surviving an asset change.

Rewriting before composition is what keeps a theme layout's stylesheet with the
theme even though the page inside it came from an extension, and a partial's
images with the partial wherever it lands. A path that does not start with
`assets/` is left exactly as written, so an absolute URL, a data URI or a
root-relative link is the author's own business. There is no template-side asset
helper: the reference in the HTML is the whole declaration.

A reference to an `assets/…` file the package does not ship throws
`AssetNotFoundException` in every environment — it is a mistake in the package,
not a data condition.

An extension that wants its own design rather than the theme's either ships its
own theme, or renders a complete document with `LayoutSelection::None`. There is
no `data-ext` wrapper. The theme's styling contract — the component vocabulary
and the `--canvas-*` tokens — is documented in
`themes/theme-canvas/docs/ui-contract.md`.

---

## Templates

Templates are **plain HTML**. Nothing is executed on the server: the kernel's
`HtmlRenderer` parses the file, binds values into it and serializes it. A page
that needs a different look changes a file, not a PHP class.

### Kinds of file

| File | What it is |
| --- | --- |
| **Layout** | A complete document with named regions, owned by the active theme and listed in `theme.json`. |
| **Page** | A fragment that fills the layout's regions. |
| **Partial** | A named fragment included by a page or another partial, resolved as `partials/<name>.html`. |

If a page file is already a whole document, render it with
`LayoutSelection::None`. Canvas supplies the error page that way, so an unknown
address still looks like the site; an application or extension may override it
with its own `error.html`.

### Which file wins

Templates and partials resolve through one ordered list, first file found:

1. the application (`app/templates/`),
2. the active theme,
3. the default theme,
4. the configured extensions, in configuration order.

The suffix (`.html`) is added by the renderer, and a leading `/` is stripped as
noise, so `/home` and `home` are the same request. Layouts are the exception:
only the active theme offers them, because a layout is the theme's identity.

### Filling a page

Values arrive through a small set of `data-webify-*` attributes — `-text`,
`-html`, `-attr-*`, `-each`, `-if`, `-unless`, `-include`, `-region`, `-fill`
and `-preview`:

```html
<title data-webify-fill="document-head" data-webify-text="page.title">Home</title>

<h1 data-webify-text="page.heading">Welcome</h1>

<tr data-webify-each="article in articles">
    <td data-webify-text="article.title">Getting started</td>
</tr>
```

Attribute values are **paths only**: no comparisons, arithmetic, filters or
function calls. A value that needs working out — a badge class, a trend
direction, a formatted number — is computed by the controller and arrives ready
to print. `data-webify-html` accepts only a `Webify\Base\Contract\Html\SafeHtml`:
markup the site produced can be wrapped directly, while markup from a visitor
or a stored page must first pass through
`Webify\Base\Contract\Html\HtmlSanitizerInterface`.

The renderer strips every `data-webify-*` attribute before the response is sent,
so none appears in the rendered HTML. The canonical references are
[theme attributes](theme-attributes.md) for the attribute language and
[theme authoring](theme-authoring.md) for manifests, regions and layout data.
Canvas's own vocabulary is documented in
`themes/theme-canvas/docs/ui-contract.md`.

---

## Kernels

Two kernels handle the application's entry points.

### HTTP Kernel

`Webify\Base\Infrastructure\Kernel\Http` creates a PSR-7 server request from
PHP globals, dispatches it through the League router, and emits the response.
Errors are handled internally — logged, then passed to `ErrorHandlerInterface`
to produce an appropriate HTTP response.

In development only, non-404 exceptions are re-thrown so a development tool
like Whoops can render a diagnostic page. Production never shows those details:

```php
// Registered by interface in ext-base's HttpDefinitions
$app->run();
```

### Console Kernel

`Webify\Base\Infrastructure\Kernel\Console` wraps the Symfony Console
application and runs it:

```php
// Registered by interface in ext-base's ConsoleDefinitions
$app->runConsole(); // returns exit code
```

---

## Controllers

Controllers live in `Infrastructure\Presentation\Http\Controller\` and follow
a consistent pattern.

### Structure

- **Single action** — each controller is an invokable class (`__invoke`).
  No `IndexController` with five methods; use one class per route.
- **Readonly** — controllers are `final readonly class` instances.
- **PSR-7 in, PSR-7 out** — they receive `ServerRequestInterface` and return
  `ResponseInterface`.
- **Minimal dependencies** — a page controller inherits the response plumbing and
  the view from the kernel's `Controller`, so it usually declares no constructor
  at all. A controller that builds a response by hand injects only a PSR-17
  factory (usually `Psr17Factory`).

```php
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\{ResponseFactoryInterface, ResponseInterface, ServerRequestInterface, StreamFactoryInterface};

final readonly class Home
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory
    ) {}

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->responseFactory->createResponse(200);
        $body     = $this->streamFactory->createStream('Hello, world!');

        return $response
            ->withBody($body)
            ->withHeader('Content-Type', 'text/plain')
        ;
    }
}
```

### Rendering a page

A controller that shows a page extends
`Webify\Base\Infrastructure\Presentation\Http\Controller\Controller`, which owns
the response plumbing and the view, and calls one of its two protected helpers:

```php
final readonly class Home extends Controller
{
    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        return $this->render('home', [
            'page'     => ['title' => 'Welcome'],
            'features' => $features,
        ]);
    }
}
```

- `render($template, $data, $layout)` builds a whole document. The layout
  defaults to `LayoutSelection::Auto` (the active theme's default layout); pass
  an identifier such as `'admin'` to choose another, or
  `LayoutSelection::None` when the template is already a complete document.
- `html($body, $status)` wraps markup that is already rendered.

`ViewInterface::render()` is the only rendering entry point. There is no
`partial()`, no `pushScript()`/`pushStyle()` and no `importMap()`: a page composes
itself with `data-webify-*` attributes and the kernel injects the import map.
Templates are plain HTML under `templates/` — see [Templates](#templates).

### Registration

Controllers are registered as routes inside an HTTP bootstrapper
implementation:

```php
public function bootstrap(ContainerInterface $container): void
{
    $router = $container->get(Router::class);
    $router->map('GET', '/', [Home::class, '__invoke']);
}
```

The PSR-17 factory is autowired by the container, so you never need to register
it — just type-hint it in the controller's constructor.

---

## Error Handling

Error handling is managed through `Webify\Base\Infrastructure\Contract\Error\ErrorHandlerInterface`.

### Error Handler Interface

```php
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Throwable;

interface ErrorHandlerInterface
{
    public function handle(ServerRequestInterface $request, Throwable $throwable): ResponseInterface;
}
```

### Flow

The interface is consumed by the HTTP kernel, not as middleware. When a
`Throwable` is caught during request dispatch:

1. The error is **logged** with full context (message, file, line, URI, method).
2. In **development** (`isDebugEnabled()` returns `true`): the exception is
   re-thrown so Whoops (or a similar tool) renders a diagnostic page. 404
   exceptions are always handled gracefully and never re-thrown.
3. In **production**: the exception is passed to the `ErrorHandlerInterface`
   implementation, which returns an appropriate HTTP error response.

Applications provide their own `ErrorHandlerInterface` implementation. The
base extension does not ship a concrete error handler — it only defines the
contract.

---

## Complete Bootstrap Example

The following is the actual bootstrap sequence used by the application's
entry point (`public/index.php`):

```php
use App\Dev\BootstrapperForDevelopment;
use Dotenv\Dotenv;
use Webify\Base\Infrastructure\Container\PhpDiBuilder;
use Webify\Base\Infrastructure\Environment\Environment;
use Webify\Base\Infrastructure\Service\{Application, Config};

// 0. Load environment variables from .env (optional — falls back to defaults)
Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();

// 1. Load configuration array and create the Config instance
$config = new Config(require __DIR__ . '/../config/config.php');

// 2. Environment
$environment = Environment::prepare($config);

// 3. Application
$app = new Application($config, $environment);

// 4. Register additional bootstrappers (e.g. development-only)
// Core providers and bootstrappers are auto-discovered from the config
// 'providers' and 'bootstrappers' arrays during bootstrap
if ($environment->isDevelopment()) {
    $app->registerBootstrapper(new BootstrapperForDevelopment());
}

// 5. Bootstrap (builds container, runs bootstrappers)
$app->bootstrap(new PhpDiBuilder());

// 6. Run
$app->run();
```

Core providers and bootstrappers (including the base extension's `Service` and
the app's route/console/assets registration) are loaded automatically from the
config's `providers` and `bootstrappers` arrays, so direct registration is only
needed for objects outside those lists (such as environment-specific ones).

---

## Architecture Tests

Architecture rules are enforced by **phpat** as part of the PHPStan analysis
pipeline.

### Running Tests

Run them with:

```bash
vendor/bin/phpstan analyse
```

### Writing Rules

The `ArchitectureSpec` class in `test/Architecture/` defines all rules.
Tests follow a fluent pattern:

```php
public function testRuleName(): Rule
{
    return PHPat::rule()
        ->classes(Selector::inNamespace('Webify\Base\Domain'))
        ->shouldNot()
        ->dependOn()
        ->classes(Selector::inNamespace('Webify\Base\Infrastructure'))
        ->because('description of the rule');
}
```

Adding a new rule is straightforward — create a new method returning `Rule`
in `ArchitectureSpec.php`.
