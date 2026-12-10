# Direct links to headings and sections: page anchors

Read this page if visitors, editors or other sites should be able to link straight to a part of a page:
`https://example.com/about#history`. It explains what Exponential 6.0.15 adds for that, how a siteaccess switches it
on, every setting, how a site styles it in light and dark, how templates and rich text use it, and what stays as it
was.

Related: [Page anchors](../../guides/page-anchors.md) (the guide: switching it on, offsets, every setting with
examples), [Testing and troubleshooting page anchors](../../guides/page-anchors-testing-and-troubleshooting.md),
[Page anchors on an older kernel](../../guides/page-anchors-backport.md),
[Styling page anchors](../../help/designers/theme-design/page-anchors-styling.md),
[anchors and anchor_id](../../help/designers/templates/anchors.md) (template operators),
[Upgrading to 6.0.15: page anchors](../../bc/6.0/page-anchors.md),
[Linking to a section of a page](../../help/page-anchors.md) (for editors),
[Pages that expire on time: cache_until](cache-until.md) (another output-time feature).

## In short

- Every heading `h1` to `h4` of a page gets an **id**, the slug of its text (`Coming from another stack` becomes
  `coming-from-another-stack`), and a small **`#` link** after it: shown when the heading is hovered or focused,
  always on touch screens, with the label "Link to this section" for screen readers. It is only a link.
- Every **section and card** (`section`, `article`, `.card`, or any selector the site names) gets an id when it has
  none, the slug of its first heading, and that heading's `#` links to the section. A blog line or project list item
  can get a prefix: `#post-hello-world`.
- On request (`Toc=enabled`, off by default), a page with **four or more** `h2`/`h3` headings in its content gets an
  **"On this page"** list right before the first of them. On phones it is a closed list behind a button.
- **Ids a template already wrote are never changed**, and a new id never takes one that is on the page anywhere: a
  second "Prices" becomes `prices-2`, a third `prices-3`.
- It works on the **whole page at render time**: templates, Exponential Layouts blocks and rich text alike. No
  template has to change. A page filter does it after the pagelayout is rendered (`response/preoutput`), so cached
  content views get it too.
- A followed link stops **below a fixed or sticky header**, scrolls smoothly unless the visitor asked for reduced
  motion, and the section it lands on **flashes** once. The `#` links and the list are hidden in **print**.
- **Off by default.** A siteaccess switches it on with one setting:
  `site.ini [PageAnchorSettings] PageAnchors=enabled`.

## Contents

1. [Switching it on](#switching-it-on)
2. [What the page gets](#what-the-page-gets)
3. [Settings](#settings)
4. [Styling](#styling)
5. [Templates and rich text](#templates-and-rich-text)
6. [Examples](#examples)
7. [How it works](#how-it-works)
8. [OPML outlines](#opml-outlines)
9. [What stays as it was](#what-stays-as-it-was)
10. [Checking a site](#checking-a-site)

## Switching it on

In the siteaccess's `site.ini.append.php` (or a design extension's `settings/site.ini.append.php` for every
siteaccess that uses it):

```ini
[PageAnchorSettings]
PageAnchors=enabled
```

Then clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini`). The next page has the anchors. Under
Velocity, restart it as for any setting change. Keep it off for the administration interface: the admin designs have
their own headings and do not need it.

The filter also adds the feature's stylesheet and script to the page head
(`design/standard/stylesheets/exp_anchors.css`, `design/standard/javascript/exp_anchors.js`). A site that loads them
itself sets `InjectAssets=disabled`.

## What the page gets

A heading without an id:

```html
<h2>Getting started</h2>
```

becomes

```html
<h2 id="getting-started">Getting started <a class="exp-anchor" href="#getting-started" aria-label="Link to this section">#</a></h2>
```

A heading with an id keeps it, and its link uses it. A section with an id is what its first heading links to, as on
the exponential.earth home page:

```html
<section class="stack" id="coming-from-another-stack" aria-labelledby="sc-title">
  <h2 id="sc-title">Coming from another stack <a class="exp-anchor" href="#coming-from-another-stack" aria-label="Link to this section">#</a></h2>
```

A section or card without an id gets the slug of its first heading:

```html
<div id="fast-delivery" class="card"><h3>Fast delivery <a class="exp-anchor" href="#fast-delivery" ...>#</a></h3>
```

The "On this page" list:

```html
<nav class="exp-toc" aria-label="On this page">
  <p class="exp-toc-title"><button type="button" class="exp-toc-toggle" aria-expanded="true" aria-controls="exp-toc-list">On this page</button><span class="exp-toc-heading">On this page</span></p>
  <ol class="exp-toc-list" id="exp-toc-list">
    <li class="exp-toc-item exp-toc-level-2"><a href="#getting-started">Getting started</a>
      <ol><li class="exp-toc-item exp-toc-level-3"><a href="#requirements">Requirements</a></li></ol></li>
  </ol>
</nav>
```

Left out on purpose:

- headings inside `nav`, `.no-anchors`, `[data-anchors=off]` and the "On this page" list (`ExcludeSelectors`);
- a heading with `class="no-anchor"` or `data-anchor="off"`;
- a heading without text (an image only);
- everything in `script`, `style`, `textarea`, `template`, `pre`, `code`, `svg`, `math`, `noscript`, `iframe` and in
  comments: code boxes keep their own markup and ids;
- a heading that already has a `#` link of class `exp-anchor` or `home-anchor` (`ExistingLinkClasses`) keeps it; the
  list uses its target;
- a heading inside a link or a button (a card that is one big link) gets its id but no `#`: a link inside a link is
  not valid HTML;
- anything that is not an HTML page: feeds, JSON, OPML outlines, downloads.

Slugs: lower case ASCII letters, digits and dashes, at most 64 characters, cut at a dash. German umlauts become `ae`,
`oe`, `ue`, `ß` becomes `ss`, other letters are transliterated (`Café` -> `cafe`), `&` becomes `and`. A heading of
signs only becomes `section`.

## Settings

All in `site.ini [PageAnchorSettings]`, per siteaccess. List settings take one value per line or several separated by
`;`.

| Setting | Default | Meaning |
|---|---|---|
| `PageAnchors` | `disabled` | `enabled`: the siteaccess filters every HTML page it sends |
| `HeadingLevels[]` | `1..4` | levels that get ids and `#` links: single levels (`2`) or a range (`2..3`) |
| `ContainerSelectors[]` | `section`, `article`, `.card` | sections and cards: their first heading links to them |
| `ContainerIdPrefix[<selector>]` | none | a prefix for the ids of a kind of container: `ContainerIdPrefix[.line-blog_post]=post` |
| `ExcludeSelectors[]` | `nav`, `.exp-toc`, `.no-anchors`, `[data-anchors=off]` | nothing inside is touched |
| `ExcludeLayouts[]` | `print`, `outline` | layouts the anchors stay out of (`/layout/set/print/...`) |
| `ExistingLinkClasses[]` | `exp-anchor`, `home-anchor` | `#` links a template wrote itself |
| `ContentSelector` | `main` | the page's own content: the list counts its headings; empty: no automatic list |
| `Toc` | `disabled` | the "On this page" list, opt-in: `enabled` switches it on |
| `TocLevels[]` | `2`, `3` | the levels the list shows |
| `TocMinimum` | `4` | the number of headings a page needs for the list |
| `OffsetSelectors[]` | none | what covers the top of the window on this siteaccess (header, sub-navigation, notice bar, `#ezwt`): measured when fixed or sticky; none: any fixed or sticky bar across the top |
| `OffsetFallback` | none | the offset (px, rem, em) when none of them is on screen, e.g. a header that becomes fixed only after scrolling |
| `OffsetGap` | `8` | pixels between that bar and the target |
| `LinkText` | `#` | the text of the link |
| `LinkLabel` | `Link to this section` | its label for screen readers (translated, context `kernel/pageanchors`) |
| `TocTitle` | `On this page` | the title of the list (translated) |
| `InjectAssets` | `enabled` | add the stylesheet and script below to the page head |
| `Stylesheet` | `/design/standard/stylesheets/exp_anchors.css` | path from the web root, or a URL |
| `Script` | `/design/standard/javascript/exp_anchors.js` | path from the web root, or a URL |

Selectors are simple: `tag`, `.class`, `#id`, `[attr]`, `[attr=value]` and combinations of them (`div.card`,
`article.line[data-kind=post]`). Descendant selectors (`main .card`) are not supported; a selector of another form
is ignored.

A siteaccess whose content sits in `<div id="content">` instead of `<main>`:

```ini
[PageAnchorSettings]
PageAnchors=enabled
ContentSelector=#content
ContainerSelectors[]
ContainerSelectors[]=section
ContainerSelectors[]=article
ContainerSelectors[]=.card
ContainerSelectors[]=.content-view-line
ContainerIdPrefix[.class-blog_post]=post
ExcludeSelectors[]=footer
```

## Styling

The kernel stylesheet sets the behavior (hidden until hover, the flash, the phone list, print) and reads the look
from custom properties. A site sets them in its own design extension stylesheet, for light and dark:

| Property | Default | Use |
|---|---|---|
| `--exp-anchor-color` | `currentColor` | the `#` link, the focus ring, the base of the flash |
| `--exp-anchor-highlight` | 18 % of the link color | the flash on the section a link lands on |
| `--exp-anchor-offset` | measured | the height of the fixed or sticky header plus a gap |
| `--exp-toc-bg`, `--exp-toc-border`, `--exp-toc-color`, `--exp-toc-radius` | transparent, a light line, inherit, 8px | the list |

```css
/* extension/mysite/design/mysite/stylesheets/site.css */
:root {
  --exp-anchor-color: var(--brand-accent);
  --exp-anchor-highlight: rgba(37, 99, 235, 0.16);
  --exp-anchor-offset: 88px;              /* the sticky header is 72px */
  --exp-toc-bg: var(--surface-2);
  --exp-toc-border: var(--line);
}
@media (max-width: 767px) { :root { --exp-anchor-offset: 64px; } }
html[data-theme="dark"] { --exp-anchor-highlight: rgba(147, 197, 253, 0.18); }
```

With JavaScript the script measures what covers the top of the window (`OffsetSelectors`, per siteaccess) right
before every jump, on resize and whenever it changes size, follows links to anchors of the same page itself, gives a
section near the end of a short page room to reach the top, and puts the target back when images or fonts above it
change the layout. Without JavaScript `--exp-anchor-offset` applies: set it per breakpoint to the height of the
header plus a gap. Per-element `scroll-margin-top` of the design adds to the offset; a design that has some sets
`[id] { scroll-margin-top: 0 !important; }` in its anchors stylesheet.

The classes to style further: `.exp-anchor`, `.exp-toc`, `.exp-toc-title`, `.exp-toc-toggle`, `.exp-toc-heading`,
`.exp-toc-list`, `.exp-toc-item`, `.exp-toc-level-2`, `.exp-toc-level-3`. `html.exp-anchors-js` is set by the
script before the page is drawn. Keep all of it in stylesheets: no `style=""` in templates.

Reduced motion: no smooth scrolling and no flash. Touch screens (`hover: none`): the `#` is always visible, a little
faded. Print: the `#` links and the list are hidden.

## Templates and rich text

Nothing has to change: the filter sees the finished page. The headings of rich text (XML text and every other text
datatype) get their ids when the page is sent, not when the object is published, so changing a heading's text
changes its id. A link that has to last uses an id the template or the editor sets.

Markers a template can write (they are HTML comments, the page looks the same without the feature):

| Marker | Effect |
|---|---|
| `<!--exp-anchors:toc-->` | the "On this page" list goes here (replaces the marker), even outside the content element |
| `<!--exp-anchors:no-toc-->` | no list on this page (a front page with its own structure) |
| `<!--exp-anchors:off-->` | the page is sent as it is |

Attributes: `class="no-anchor"` or `data-anchor="off"` on a heading, `class="no-anchors"` or `data-anchors="off"` on
any element (nothing inside is touched).

The template operators, for a siteaccess that keeps the filter off or for an id the filter cannot derive:

```
{* ids and # links for the headings of a fragment, unique in the request *}
{$node.data_map.body.content.output.output_text|anchors}
{$text|anchors( hash( 'levels', array( 2, 3 ) ) )}

{* an id from a text, unique in the request: post-hello-world, then post-hello-world-2 *}
<article class="line-blog_post" id="{$node.name|anchor_id( 'post' )}">
```

`anchors` takes the siteaccess settings, then the options of its hash: `levels`, `containers`, `exclude`,
`link_text`, `link_label`, `toc` (`true()` puts a list at the start of the fragment), `toc_levels`, `toc_minimum`.
Ids from `anchor_id` in a cached template (a view cache, a `{cache-block}`) are fixed in the cache; give them a text
that is unique on the page already, such as the node's URL alias.

## Examples

A link to a section from another page:

```
<a href={concat( $node.url_alias, '#getting-started' )|ezurl}>Getting started</a>
```

A list of blog posts whose lines can be linked (`/blog#post-hello-world`): set
`ContainerIdPrefix[.line-blog_post]=post` and keep the line template as it is, or write the id in the template with
`anchor_id`.

The list of sections in a sidebar instead of before the first section:

```
<aside class="sidebar"><!--exp-anchors:toc--></aside>
```

A front page with its own anchors (the exponential.earth home page writes `home-anchor` links itself): they are kept,
the other headings get theirs, and `<!--exp-anchors:no-toc-->` keeps the list off.

## How it works

`expPageAnchors` (kernel/classes/exppageanchors.php) attaches to `response/preoutput` when the siteaccess switched it
on; under Velocity the listener of the request before is replaced each request. The filter works on the page as
text: a small tag scanner finds headings, sections and excluded parts and inserts the ids, links and the list. The
page is never parsed into a document and written out again, so every byte it does not add stays as the templates
wrote it. A page of 250 KB takes about 50 ms; a typical page 15 to 30 ms.

The role-aware HTTP cache stores the page after the filter (on `response/output`), so a cached page has the anchors
too and they cost nothing on a cache hit.

## OPML outlines

The OPML outline of a page (`page_outline`, the opml layout) links the node of each section to its anchor on the page:
`<outline text="Getting started" type="link" url="https://example.com/guide#getting-started"/>`. The anchor is the one
the section's `#` link names (page anchors, or a template's own `.home-anchor`), else the heading's id; a heading that
is itself a link keeps its link. With `PageAnchors=enabled` the outline computes the same ids as the page; a heading
without any id has no link.

## What stays as it was

- A siteaccess without `PageAnchors=enabled`: nothing changes, byte for byte.
- Ids, `name` attributes and `#` links a template or an editor wrote.
- Code boxes, scripts, styles, forms (`textarea`) and inline SVG.
- Feeds, JSON, OPML and every response that is not `text/html`.

## Checking a site

For every page type of the site (front page, folder, article, blog post, product, search, a user page): ids are
unique on the page, every `href="#..."` has a target, the list appears on long pages and opens on phones, the page
does not move while it loads, the browser console is clean, light and dark look right, at 1440px and 390px wide, and
the print preview has no `#`.

Where an anchor lands is tested per domain (each host name of an installation, with its own siteaccess and design)
in Chromium: every same-page link of real pages (the front page, long pages, pages with anchors near the end, blog
posts) at 1440, 1024, 768, 390 and 320 pixels and at 200 % zoom, with and without JavaScript, from the top of the
page. An anchor passes when the target's top edge is 0 to 16 pixels below what covers the top of the window, or,
when the page cannot scroll further, the target is fully visible and highlighted. A domain passes when all its
anchors pass. WebKit and Firefox are not part of the test (Chromium only). The method, how to measure the offsets
without JavaScript and the usual problems:
[Testing and troubleshooting page anchors](../../guides/page-anchors-testing-and-troubleshooting.md).
