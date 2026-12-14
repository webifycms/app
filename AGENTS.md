# WebifyCMS App — Composition Root

Package `webifycms/app`. The application skeleton that wires the WebifyCMS stack
together. It is NOT a framework — it bootstraps the base extension and registers
app-specific providers, routes, and DI definitions.

## Layout

```
bin/console                       # CLI entry point
public/index.php                  # HTTP entry point
config/config.php                 # app name/id/version, providers, extensions, themes
src/Infrastructure/
  Bootstrap/                      # RegisterRoutes, RegisterConsoleCommands,
                                  #   RegisterAssetsOwner
  Container/                      # ServiceDefinitions (PHP-DI definitions)
  Provider/                       # Service (app service provider), Assets (the app's
                                  #   own asset provider)
  Service/                        # ErrorHandler
  Presentation/Console/Command/   # Home (the skeleton's example command)
  Presentation/Http/Routes.php    # the application's routes
  Presentation/Http/AdminRoutes.php  # admin route group skeleton (add routes here)
  Presentation/Http/Controller/   # invocable controllers (Home, Error)
src/Application/                  # empty (reserved for use cases)
src/Domain/                       # empty (reserved for domain rules)
templates/                        # the developer's override location (plain HTML)
                                  #   e.g. home.html or error.html wins over a theme
runtime/                          # cache + logs (gitignored)
extensions/, themes/              # composer symlinks (installer-paths)
```

## Conventions

- Namespace `App\*` (autoload `App\` → `src/`); tests `App\Test\` → `test/`.
- Delivery code lives in `App\Infrastructure\`; `App\Domain\` and
  `App\Application\` are empty placeholders. The app architecture spec keeps
  both layer rules as guardrails: a use case must not depend on any package's
  Infrastructure.
- Controllers/commands are invocable (`__invoke`). `Home` is the example; the
  kernel registers the general commands (`assets:publish`, `assets:watch`,
  `cache:clear`, `cache:warmup`, `theme:validate`) through its own console
  bootstrapper. This package's `RegisterConsoleCommands` only adds `app:home`,
  naming the class and letting the container build it.
- Service providers implement `Webify\Base\Infrastructure\Contract\Provider\ServiceInterface`;
  bootstrappers implement `Webify\Base\Infrastructure\Contract\Bootstrap\HttpBootstrapperInterface`,
  `ConsoleBootstrapperInterface`, or both.
- New providers must be registered in `config/config.php` `providers` array.
- New routes go in `src/Infrastructure/Presentation/Http/Routes.php` (application
  routes) or `AdminRoutes.php` (the admin route-group skeleton); `RegisterRoutes`
  registers both.
- The administration area can be placed on a dedicated host via `adminHost` (with
  optional `adminScheme`/`adminPort`) and/or a custom path via `adminPath`. When a
  host is configured, the application must serve that host (separate vhost or
  reverse proxy) — routing remains path-based and host matching is enforced by
  `Administration::isAdministration()`.
- Controllers extend `Webify\Base\Infrastructure\Presentation\Http\Controller\Controller`,
  which owns the response plumbing, and use its two protected helpers:
  `render($template, $data, $layout)` builds a document under a layout (default
  `LayoutSelection::Auto`, the theme's default layout), and `html($body, $status)`
  wraps already-rendered markup. `ViewInterface::render()` is the only rendering
  entry point: there is **no** `partial()`, `pushScript()`, `pushStyle()` or
  `importMap()`. Pages are plain HTML and compose themselves with
  `data-webify-*` attributes; the import map is injected by the kernel.
- **Templates are plain HTML.** A page file that fills a theme layout is a
  fragment with `data-webify-fill`, not a document. A complete document is
  rendered with `LayoutSelection::None`; the active theme supplies the error
  page that way, and `app/templates/error.html` (or an extension's copy) wins
  when a site wants a different one.
- **The theme is configured by manifest id** in `config/config.php` —
  `'themes' => ['default' => 'canvas']` — and the kernel locates that id by
  matching each `themes/*/theme.json`'s `id`, so a theme directory's name need
  not match (the symlink here is `themes/theme-canvas`, the id is `canvas`). A
  directory path works too. The manifest declares its `layouts` (identifier,
  file, regions, optional `templateTypes` and `requiredData`, one `default`);
  it declares **no PHP** and **no assets**: there is no `serviceProvider`, no
  `layout` key and no `vite` section. Every owner's `assets/` directory is
  discovered conventionally.
- `php bin/console theme:validate <id|path>` checks a manifest and every layout
  file it names, in both directions: a region marked in only one place fails.
  Canvas declares `requiredData: ["year"]` on `admin`, so a missing year is
  caught before its footer is bound. The author contract lives in
  `app/docs/theme-attributes.md` and `app/docs/theme-authoring.md`.
- **`assets:publish` is a required build step.** Publishing is not on the request
  path: bootstrappers do no filesystem work, and the kernel's `Service` only
  contributes container definitions.
  The kernel's `Webify\Base\Infrastructure\Presentation\Console\Command\PublishAssets`
  runs `Webify\Base\Application\Assets\PublishAssetsAction`, which asks
  `ProviderQueryInterface` for the providers — backed by the kernel's
  `OwnerRegistryInterface` ladder (application → active theme → default theme →
  configured extensions) — then publishes each through `PublisherInterface`.
  A deployment that skips the command serves no assets beyond what an earlier
  publish left in `public/assets/<hash>/`.
- Published directories are named by `Hash::identity($ownerId)` (crc32, six hex
  chars) over the owner id alone — `app`, `canvas`, an extension id — never
  id + name + version; `Owner::fromString($id)->directory()` in the kernel is the
  one hashing place, so a provider only reports `getId()`. Editing assets or
  bumping the version reconciles that same directory: no orphaned directories on
  upgrade and no pruner needed.
- `RegisterAssetsOwner` is the only assets work left at bootstrap, and it writes
  nothing: it registers `AppAssets` with the kernel's `OwnerRegistryInterface` as
  the ladder's first rung. Publishing still happens only in `assets:publish`.
- Publishing is **not** wired into Composer's install or update hooks. The
  `post-install-cmd` / `post-update-cmd` hooks were removed deliberately:
  publishing writes into the web root, and a deploy that has not run it should
  fail at request time rather than a `composer install` silently doing filesystem
  work. `assets-publish` stays available as an explicit script, the installer
  runs `php bin/console assets:publish` after installing, and `composer test`
  runs it before PHPUnit so a fresh checkout is testable.
- The application ships only what it owns. `/ui` is gone: the administration is
  the theme's reference page, and there is no development-only reference route.

## Comment rules

Every comment in this package follows the project rules in
[`docs/comment-rules.md`](../docs/comment-rules.md): a comment says what the
code does and why it exists, in plain words a non-programmer can follow. A
comment that only restates the code is deleted.

## Verification

```bash
composer test          # PHPUnit
composer analyse       # PHPStan level 10
composer sniff         # PHP-CS-Fixer dry-run
composer code-check    # analyse + sniff
composer code-format   # PHP-CS-Fixer fix
php -S localhost:8000 -t public/   # dev server
php bin/console app:home           # CLI smoke test
php bin/console theme:validate canvas  # check a theme manifest and its layouts
php bin/console assets:publish     # publish theme + extension + app assets (build step)
```
