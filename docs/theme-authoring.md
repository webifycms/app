# Theme authoring

A theme is data. It supplies complete HTML layouts, page fragments and partials,
and one `theme.json` that names the layouts. It ships no PHP, no service
provider and no build tool. The kernel parses the HTML, inserts values from the
controller and writes the response.

This page describes the files and the data a theme can rely on. The attribute
language itself is documented in [theme attributes](theme-attributes.md). Canvas's
class names, tokens and Alpine components are a separate, versioned contract in
`themes/theme-canvas/docs/ui-contract.md`.

## The manifest

`theme.json` carries identity and the layout list:

```json
{
    "id": "canvas",
    "name": "Canvas",
    "version": "0.1.0-alpha",
    "description": "The default WebifyCMS theme.",
    "layouts": [
        {
            "identifier": "default",
            "label": "Default",
            "file": "layouts/default.html",
            "regions": ["content"],
            "templateTypes": ["page", "home"],
            "default": true
        },
        {
            "identifier": "admin",
            "label": "Administration",
            "file": "layouts/admin.html",
            "regions": ["content"],
            "templateTypes": ["dashboard", "administration"],
            "requiredData": ["year"],
            "default": false
        }
    ]
}
```

- `id`, `name`, `version` and `description` describe the theme. The application
  selects the theme by `id`; the directory name does not have to match.
- `identifier` is a slug and must be unique. A controller asks for this name
  when it renders with a layout.
- `file` is relative to `templates/`, must end in `.html`, must exist and may not
  climb out of that folder.
- `regions` is a non-empty list. It must match the layout's
  `data-webify-region` names in **both** directions, except for the reserved
  `document-head`. A name marked in only one of them is a manifest error.
- `templateTypes` is optional and is metadata about which pages the layout suits.
- `requiredData` is optional. It lists paths the layout or its partials read.
  See [layout data](#layout-data).
- Exactly one layout has `"default": true`.

Checking a theme from the command line:

```bash
php bin/console theme:validate canvas
php bin/console theme:validate themes/my-theme
```

The command reads the manifest and layout files only. It does not render pages
or publish assets.

## Files

```
templates/
├── home.html                  # a page fragment
├── error.html                 # a complete document rendered without a layout
├── layouts/
│   ├── default.html           # a complete document
│   └── admin.html
└── partials/
    ├── header.html
    └── admin/footer.html
```

A **layout** is a complete document with holes marked by `data-webify-region`.
Only the active theme supplies layouts. A **page** is usually a fragment that
moves its marked elements into those holes; a page rendered with
`LayoutSelection::None` is already a complete document, as Canvas's `error.html`
is. A **partial** is included with `data-webify-include="name"` and found at
`partials/name.html`.

Templates and partials resolve in this order, first file found:

1. the application (`app/templates/`),
2. the active theme,
3. the default theme,
4. the configured extensions, in configuration order.

A leading `/` is stripped, so `home` and `/home` ask for the same file. The
`.html` suffix is added by the renderer. Layouts are not in this ladder: they
come from the active theme's manifest alone.

## Regions and fills

A layout marks a hole like this:

```html
<main data-webify-region="content">
    <p>Preview content</p>
</main>
```

The layout's children in a region are preview content, visible when the file is
opened directly and removed on a render. A page fills the hole with a sibling at
the top level of its document:

```html
<article data-webify-fill="content">Real content</article>
```

The filled element moves with its whole subtree and keeps its own attributes. A
page with no `data-webify-fill` at all sends its ordinary top-level body nodes to
`content`, so the common page needs no wrapper.

A fill must be a direct child of `<head>` or `<body>` in the page file. A fill
inside another element, or inside another fill, is an authoring mistake: the
outer element already carries the whole subtree into its region, so moving the
inner one too would copy the same markup twice. The inner marker is reported
while debugging and ignored in production, where the element stays where it was
written. To fill two regions, use two sibling fills. A partial cannot fill a
layout region, because includes run after composition.

`document-head` is reserved. The layout marks its `<title>` with it, and a page
replaces that element with its own marked `<head>` nodes. Head nodes that are
not marked are not copied.

## Layout data

Values come from the controller's render call. A page reads its own values by
path, and the controller is responsible for providing them. Paths, repeating and
the attribute names are described in [theme attributes](theme-attributes.md).

A layout and the partials it includes also read values. Those are different:
the controller may render many pages through one layout, so the requirement
belongs to the layout, not to each page. `requiredData` declares them in
`theme.json`. It is a list of unique, non-empty dotted paths, and each path must
follow the same grammar as a binding path. Canvas's `admin` layout declares
`year`, because `partials/admin/footer.html` prints the copyright year; every
administration controller must pass it.

The kernel checks the list after choosing a layout and before binding:

- while debugging, a missing path raises an error naming the path, layout and
  page;
- in production, it logs a warning and renders on, so one missing value does
  not take a public page down.

Page-specific values are not listed in `requiredData`. A page and its controller
agree on those directly; the manifest only describes what the shared chrome
needs.

## Assets and the import map

Every owner's `assets/` directory is discovered automatically. The manifest
does not declare assets, and there is no `vite` section. A static reference that
starts with `assets/` is rewritten against the package that wrote the file; see
[theme attributes](theme-attributes.md#asset-references-in-static-markup).

Publishing is a separate build step and is required before assets are served:

```bash
cd app
php bin/console assets:publish
```

The import map is declared in `assets/imports.json`, a small JSON file read from
the source folder. It is never published. Templates do not print the map
themselves: the kernel injects one import-map script into the finished document.

There is no compiled-template cache in v1. The renderer parses the files on
each request, so a change to a layout, page or partial is visible without a
cache-clearing step. The production container and asset hashes are cached
separately; `php bin/console cache:clear` removes those after a deployment.

## Mistakes and what happens

| Situation | While debugging | In production |
| --- | --- | --- |
| A manifest region is not marked in the layout, or a marked region is not declared | Error from `theme:validate` and from loading the theme | Error from `theme:validate` and from loading the theme |
| A fill names a region the layout does not offer | Error naming the fill and layout | The piece is dropped and a warning is logged |
| A fill is not at the top level of the page | Error naming its region and file | The marker is ignored and the element stays in place |
| A layout's `requiredData` path is missing | Error naming the path, layout and page | Warning logged; the page still renders |
| A named layout does not exist | Error | The default layout is used and a warning is logged |
| A missing asset file or partial | Error in every environment | Error in every environment |
