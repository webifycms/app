# Theme attributes

A theme page is plain HTML. The kernel parses it and fills in real values at
render time; the file never runs code on the server. The only extra language is a
small set of `data-webify-*` attributes. This page is the contract for every
theme, application template and extension template.

For where those files live and what data a controller must pass, see
[theme authoring](theme-authoring.md).

## The attributes

| Attribute | Example | What it does |
| --- | --- | --- |
| `data-webify-text` | `<h1 data-webify-text="post.title">Sample</h1>` | Replaces the element's contents with escaped text. |
| `data-webify-html` | `<div data-webify-html="post.body"></div>` | Inserts raw HTML, but only when the value was marked trusted by the server. A plain string is refused in every environment. |
| `data-webify-attr-{name}` | `<a data-webify-attr-href="post.url">` | Writes that attribute. A missing value removes it; `true` writes an empty attribute. |
| `data-webify-each` | `<li data-webify-each="post in posts">` | Repeats the element once per item. |
| `data-webify-if` | `<img data-webify-if="post.thumbnail">` | Keeps the element only when the value is true. |
| `data-webify-unless` | `<p data-webify-unless="posts">No posts yet.</p>` | The opposite of `data-webify-if`. |
| `data-webify-include` | `<header data-webify-include="header"></header>` | Puts `partials/header.html` inside the element. |
| `data-webify-region` | `<main data-webify-region="content">` | Marks a hole in a layout. |
| `data-webify-fill` | `<article data-webify-fill="content">` | Moves the element into the named hole. |
| `data-webify-preview` | `<li data-webify-preview>Dummy row</li>` | Visible when the file is opened directly; removed on a render. |

Anything else that starts with `data-webify-` is a typo: an error while
debugging, stripped and ignored in production. The kernel removes every
`data-webify-*` attribute before sending the response.

## Trusted HTML

`data-webify-html` never accepts a plain string. A controller that prints markup
it produced itself wraps it in `SafeHtml`. A controller that prints markup from
a visitor, a stored page or any other untrusted source first passes it through
`HtmlSanitizerInterface`; only then does it wrap the result in `SafeHtml`.

The sanitizer removes scripts, event handlers, styling, embedded documents,
active vector markup and addresses that a browser could follow as code. It also
removes any `data-webify-*` attribute from the cleaned markup, so inserted
content cannot add a new instruction to the page.

## Paths

Every attribute value is a **path**, not an expression. There are no
comparisons, arithmetic, filters, function calls or quoted strings. A value that
needs working out is prepared by the server and arrives as an ordinary field.

A path is dot notation such as `post.title` or `page.author.name`. Each part
starts with a letter or an underscore and continues with letters, digits and
underscores. `post.title | upper`, `posts[0]` and `post.title ?? ''` are
malformed.

A path may read:

- an array key;
- a public property of an object;
- an `ArrayAccess` entry;
- a scalar or a `Stringable`.

Getters, magic properties, static methods and services are never called. A view
model with private properties exposes nothing; use public readonly properties.

A value is true when it is `true`, a non-empty string other than `'0'`, a
non-zero number, a non-empty array or collection, or any object. Everything else
is false, including `null`, `0`, `''`, `'0'` and an empty array.

## Repeats

`data-webify-each="post in posts"` makes `post` available inside the repeated
element, together with:

| Name | Meaning |
| --- | --- |
| `loop.position` | The 1-based position. |
| `loop.isFirst` | True on the first item. |
| `loop.isLast` | True on the last item. |

The collection may be a list, a keyed array or any iterable. Keys are not
positions: a keyed array still produces copies numbered 1, 2, 3 in the order the
values were given. A value that cannot be walked is an error while debugging and
produces no copies in production.

There is no `index`, `length`, `parent` or arithmetic. A condition on the same
element as a repeat tests the collection once, not each item; put the condition
on a child to filter per item.

## Which attributes may be written

`data-webify-attr-{name}` is a closed set. The target name may be one of these
inert HTML or SVG attributes:

`abbr`, `alt`, `autocomplete`, `checked`, `class`, `cols`, `colspan`, `content`,
`cx`, `cy`, `d`, `datetime`, `decoding`, `dir`, `disabled`, `download`, `fill`,
`for`, `height`, `href`, `hreflang`, `id`, `inputmode`, `lang`, `loading`, `max`,
`maxlength`, `min`, `minlength`, `name`, `offset`, `pattern`, `placeholder`,
`points`, `poster`, `preserveaspectratio`, `r`, `readonly`, `rel`, `required`,
`role`, `rows`, `rowspan`, `rx`, `ry`, `selected`, `size`, `src`,
`stop-color`, `stroke`, `stroke-linecap`, `stroke-linejoin`, `stroke-width`,
`tabindex`, `target`, `title`, `transform`, `type`, `value`, `viewbox`, `width`,
`x`, `x1`, `x2`, `xmlns`, `y`, `y1`, `y2`.

Any `aria-*` or `data-*` name is also allowed. The following are refused:

- names starting with `on`, because the browser runs them as code;
- `srcdoc`, `style`, `formaction` and `http-equiv`, because they can write a
  whole document, restyle a page, submit a form or change the response headers;
- names containing a colon, such as `xlink:href`, which would write a
  namespaced attribute the template language does not know;
- engine names such as `data-webify-text`, which would let a template write
  another binding;
- any other name outside the list above.

A refused name is an error while debugging. In production the value is skipped,
the rest of the page still renders, and a warning is logged.

Values written into `href`, `src` and `poster` are checked as well. Relative
paths and `http`/`https` addresses are allowed; `mailto:` and `tel:` are allowed
only in `href`. Hidden line breaks and other control characters are removed
before the address is read, so they cannot hide a scheme such as `javascript:`.
Other schemes are refused in the same way as a refused name. The `content` of a
static `<meta http-equiv="refresh">` cannot be written from data, because it
would move the page without showing the address in the markup.

`srcset` and `imagesrcset` cannot be data-bound in v1. Their values name files
to fetch, and only static markup has its asset references rewritten.

## Asset references in static markup

A `src`, `href`, `poster`, `srcset` or `imagesrcset` value that starts with
`assets/` names a file in the package that wrote the template. The kernel
replaces it with the published address, including the cache marker, before any
markup moves between files. A missing file is an error in every environment.

Other addresses are left alone. In a `srcset` or `imagesrcset`, each candidate is
handled on its own: an `assets/…` candidate is rewritten and a candidate that
already points somewhere keeps its meaning. Descriptors such as `2x` and
`400w` are preserved.

Values written through `data-webify-attr-*` are **not** asset references and are
never rewritten. Pass the final address from the controller if a value must come
from data.

## `<template>` is a carrier

Only `data-webify-include` may sit on a `<template>` element. Nothing inside one
is read or bound, because the HTML parser does not expose its children to the
renderer. Use a normal element for a region, a repeat or a binding.

The same rule applies to elements that keep their contents as text: `script`,
`style`, `xmp`, `iframe`, `noembed`, `noframes`, `plaintext` and `noscript`. A
binding on one of them, or on a real element inside one, is refused while
debugging and ignored with a warning in production. Keep ordinary markup and
bindings outside these elements.

## The order things happen in

1. Find the template and its layout.
2. Rewrite each file's static `assets/…` references against the package that
   wrote that file.
3. Move marked fills into the layout's regions.
4. Insert partials, depth-first.
5. Run `if` and `unless`.
6. Run `each`.
7. Write `text`, `html` and `attr-*` values.
8. Remove preview-only elements.
9. Strip every remaining `data-webify-*` attribute.
10. Add the kernel's own additions, such as the import map.
11. Serialize the document once.

So an include inside a repeat is repeated with it, and an asset file must exist
even if a later condition removes the element that references it.

## Mistakes and what happens

| Situation | While debugging | In production |
| --- | --- | --- |
| A path has no value | Error naming the file, line and path | The value is empty |
| A malformed path | Error naming the file, line and attribute | The attribute is ignored |
| An unknown `data-webify-*` attribute | Error | Stripped and ignored |
| A forbidden or unsupported bound attribute name | Error naming the name | Skipped, warning logged |
| An unsafe address written into `href`, `src` or `poster` | Error naming the address | Skipped, warning logged |
| A refresh header's `content` written from data | Error | Skipped, warning logged |
| Raw HTML that is not trusted | Error in every environment | Error in every environment |
| A binding on or inside a raw-text element | Error | Ignored, warning logged |
| A repeat value that cannot be walked | Error | No copies are made |
| A binding on or inside `<template>` | Error | Ignored |
| A missing partial or asset file | Error in every environment | Error in every environment |
