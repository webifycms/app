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
  Query/                          # ConfigAssetsQuery (discovery delegates to the kernel's
                                  #   owner ladder)
  Service/                        # ErrorHandler
  Presentation/Console/Command/   # invocable commands
  Presentation/Http/Routes.php    # the application's routes
  Presentation/Http/AdminRoutes.php  # admin route group skeleton (add routes here)
  Presentation/Http/Controller/   # invocable controllers
src/Application/Assets/           # the publish-assets use case:
                                  #   PublishAssetsAction (write), PublishAssetsDto/Result,
                                  #   AssetsQueryInterface + AssetsFilters (read side)
src/Domain/                       # empty (reserved placeholder)
templates/                        # app-owned templates: the error view and layouts/,
                                  #   plus the developer override location
templates/layouts/                # app-owned chrome (the self-contained error shell)
runtime/                          # cache + logs (gitignored)
extensions/, themes/              # composer symlinks (installer-paths)
```

## Conventions

- Namespace `App\*` (autoload `App\` → `src/`); tests `App\Test\` → `test/`.- Delivery code lives in `App\Infrastructure\`; `App\Domain\` stays empty. `App\Application\`
  holds use cases that must not depend on `App\Infrastructure` — the app architecture spec
  enforces that direction.
- Controllers/commands are invocable (`__invoke`).
- Service providers implement `Webify\Base\Infrastructure\Contract\{Provider\ServiceInterface,Bootstrap\BootstrapperInterface}`.
- New providers must be registered in `config/config.php` `providers` array.
- New routes go in `src/Infrastructure/Presentation/Http/Routes.php` (application routes)
  or `AdminRoutes.php` (the admin route-group skeleton); `RegisterRoutes` registers both.
- The administration area can be placed on a dedicated host via `adminHost` (with
  optional `adminScheme`/`adminPort`) and/or a custom path via `adminPath`. When a host is
  configured, the application must serve that host (separate vhost or reverse proxy) —
  routing remains path-based and host matching is enforced by `Administration::isAdministration()`.
- `RegisterRoutes` also registers `GET /ui` — the theme's UI reference page (every
  element, component and `--canvas-*` token in one document) — but **only when
  `Environment::isDevelopment()`**. It is a development aid, so production must not
  answer it; the controller is
  `App\Infrastructure\Presentation\Http\Controller\UiReference`.
- **`assets:publish` is a required build step.** Publishing is no longer on the request path:
  `BootstrapperInterface::bootstrap()` implementations do no filesystem work, and
  the kernel's `Service` only contributes container definitions. `PublishAssets`
  (`php bin/console assets:publish`) runs `App\Application\Assets\PublishAssetsAction`, which
  asks `ConfigAssetsQuery` for the providers — and that query now delegates discovery to the
  kernel's `OwnerRegistryInterface` ladder (application → active theme → default theme →
  configured extensions), then publishes each through the kernel's `PublisherInterface`.
  Delegating fixes a latent bug: the old hand-rolled walk asked only for the *active* theme, so
  the default theme was never published. Owner directories are disjoint (each named by its
  owner id), so ladder order needs no overwrite caveat — it is only the order the report reads.
  A deployment that skips the command serves no assets beyond what an earlier publish left in
  `public/assets/<hash>/`.
- Published directories are named by `Hash::identity($ownerId)` (crc32, six hex chars) over the
  owner id alone — `app`, `canvas`, an extension id — never id + name + version;
  `Owner::fromString($id)->directory()` in the kernel is the one hashing place, so a
  provider only reports `getId()`. Editing assets or bumping the version reconciles that same
  directory (the publisher's digest notices the change): no orphaned directories on upgrade and
  no pruner needed. The id + name + version era left its own directories behind (e.g.
  `public/assets/9e6c33/`); clearing those is a one-time `rm -rf public/assets/*` before the
  first republish under the id-only naming.
- The theme is configured by manifest **id** in `config/config.php` —
  `'themes' => ['default' => 'canvas']` — and the kernel locates that id by matching each
  `themes/*/theme.json`'s `id`, so a theme directory's name need not match (the symlink here
  is `themes/theme-canvas`, the id is `canvas`). A directory path works as a configured value
  too. The theme's `theme.json` declares the PHP it contributes (an optional
  `serviceProvider` class) and its `layout` name. It declares **no assets**: every owner's
  `assets/` directory is discovered conventionally by the kernel, so the manifest has no
  `vite` section and no build declaration.
- `RegisterAppAssetsOwner` is the only assets work left at bootstrap, and it writes nothing: it
  registers `AppAssets` with the kernel's `OwnerRegistryInterface` as the ladder's first
  rung (`setApplicationProvider()`). Registering is a plain assignment — zero filesystem work,
  DP4 intact — and publishing still happens only in `assets:publish`.
- Publishing is **not** wired into Composer. The `post-install-cmd` / `post-update-cmd`
  hooks were removed deliberately: publishing is a build step that writes into the web root,
  and a deploy that has not yet run it should fail at request time rather than a `composer
  install` silently doing filesystem work. `assets-publish` stays available as an explicit
  script (`composer assets-publish`), and the installer and CI run `php bin/console
  assets:publish` after installing. A deployment that skips it serves only what an earlier
  publish left in `public/assets/<hash>/`.
- Controllers extend `Webify\Base\Infrastructure\Presentation\Http\Controller\Controller`, which
  owns the response plumbing, and render through its protected helpers: `render($template,
  $data, $layout)` produces a document under a layout (defaulting to `Template\Layout::Theme`), and
  `html($body, $status)` wraps already-rendered markup. The layout is passed to that one
  `render()` call and released when it finishes, so a later document in the same process —
  an error page after a controller's page failed — starts without it. Templates never call
  `render()` — they compose with `partial()`, which cannot be given a layout, and contribute
  behaviour with `pushScript()`/`pushStyle()` for the layout to emit.

## Comment rules

Every comment in this package follows the project rules in
[`docs/comment-rules.md`](../docs/comment-rules.md): a comment says what the
code does and why it exists, in plain words a non-programmer can follow. A
comment that only restates the code is deleted.

## Verification

```bash
composer test          # PHPUnit
composer analyse       # PHPStan level 8
composer sniff         # PHP-CS-Fixer dry-run
composer code-check    # analyse + sniff
composer code-format   # PHP-CS-Fixer fix
php -S localhost:8000 -t public/   # dev server
php bin/console app:home           # CLI smoke test
php bin/console assets:publish     # publish theme + extension + app assets (build step)
```
