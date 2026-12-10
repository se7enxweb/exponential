# The outline browser: /layout/set/outline/

Read this page if you want to show a page of your site, and everything under it, as an outline that a reader opens
and closes item by item: the headings, paragraphs, lists, links, images and dates of the page, and below them the
pages under it, each of which opens into its own outline in turn. It explains how to use it, how to configure it, how
to restyle it, how to use its parts on their own, and how to extend it.

Related: [Layout sets](../../guides/layout-sets.md) (every `/layout/set/` layout, how they work),
[Printing a page and its outline](../../help/printing-and-outlines.md) (print and OPML, for editors),
[Browsing a page as an outline](../../help/outline-browser.md) (the help page for readers and editors),
[OPML 2.0](http://opml.org/spec2.opml) (the outline format the browser shares its data with).

## In short

- Put `/layout/set/outline` in front of any address of the site: `https://example.com/layout/set/outline/about`.
- The page loads as a tree, **every item closed**. A wedge (▸) in front of an item opens it; the item's text, its
  link and its date stay on one line.
- The first items are the page's **own content**, read from the page as it is rendered (the same data as the OPML
  version at `/layout/set/opml/`): headings become items with what follows them inside, paragraphs and list items are
  items, links go to their pages, images are named by their description or their file name, dates are shown beside
  the item.
- The last item, **Sub items**, lists the pages below the page. Each of them opens into **its own content
  outline** and its own *Sub items*, loaded when it opens, as deep as the content goes, bounded by a
  setting.
- Works with a keyboard (a WAI-ARIA tree), with a screen reader, on a phone, at 200% zoom, light and dark, and without
  JavaScript (every item is then a `<details>` element the browser opens by itself).
- Everything is cached like the normal page and refreshed when content is published.
- Settings in `settings/layout.ini` `[outline]`; templates `outline_pagelayout.tpl` and `outline/children.tpl`;
  stylesheet `exp-outline.css`; script `exp-outline.js`; PHP class `expPageOutlineTree`; template operator
  `page_outline_tree`.

## 1. Usage

### Addresses

| Address | What it answers |
|---|---|
| `/layout/set/outline/<path>` | The outline browser of the page at `<path>` (any URL alias or system address such as `content/view/full/42`). `/layout/set/outline/` is the front page. |
| `/layout/set/outline/<path>/(fragment)/children` | Only what an item opens into: the page's content outline and *Sub items*, as HTML list items. The script loads it; it is a normal page address, so it is cached by every cache in front of the site. |
| `/layout/set/outline/<path>/(fragment)/children/(depth)/<n>` | The same at page level `n` (1 = the pages right under the page you started from). At `MaxSubtreeDepth` the pages are listed as links without a wedge. |
| `/layout/set/opml/<path>` | The same outline as OPML 2.0 (XML), `/(download)/1` saves it as a file. |

View parameters of the page (`/(offset)/20`, `/(tag)/music` ...) are kept: the outline shows the page as those
parameters render it. A redirecting URL alias redirects inside the layout (`/layout/set/outline/old-name` goes to
`/layout/set/outline/new-name`).

### What gets outlined

The page's **rendered content**, `$module_result.content`: what the content view of the page writes, without the
page layout around it (no header, menus or footer). From it:

| In the page | In the outline |
|---|---|
| `h1` to `h6` | An item; what follows it up to the next heading of the same or a higher level is inside it. |
| A heading inside a `section`, `article`, `aside` or `header` | Moved to the front of its section first, so a kicker, a show name or a date that stands before it in the markup is read as part of it. |
| `p`, `li`, `dt`, `dd`, `figcaption`, `blockquote`, table rows | An item each; a nested list is inside its list item. |
| A card or teaser (one heading that links somewhere: an article in a list, a grid item) | **One** item: the heading as a link to the card's address, a small image link (`exp-outline__image`) when it has an image, its date, and the rest of the card in a few words (author, duration, calories, a short summary) as a note beside it (`exp-outline__note`). A block title alone in its block ("Most popular this week") holds the cards after it. `layout.ini [LayoutSetSettings] OutlineCards=disabled` reads cards as other content; `OutlineCardImages=attribute\|child\|none` (see [the OPML layout](../../guides/layout-sets.md#the-opml-layout)). |
| A link (`a href`) | A link item; a paragraph with links has an item per link inside it. A link that only repeats the address of the item around it, or of a named link beside it, is left out. |
| An image | An item named by its `alt` text, else by its file name ("Image: Blue sky 2"). A **decorative image** (`alt=""`, `role="presentation"` or `"none"`, `aria-hidden="true"`) is left out. |
| `<time datetime="...">` | The date of the item it is in, shown beside the item (and `created="..."` in OPML). |
| `iframe`, `video`, `audio`, `embed`, `object` | A link item to what it shows. |
| `script`, `style`, `form`, `nav`, `svg` ... and the classes in `StripClasses[]` | Nothing. |
| An element with the class `exp-no-outline` | Nothing (the OPML and outline layouts leave it out; the normal page ignores the class). |

Then, when the page has pages under it and `Subtree=enabled`: the item **Sub items** with one item per
page, sorted as the page sorts its children (`sort_array`), at most `ChildLimit`, then a link "All N pages on the
page itself". Each page item shows the page's name (a link to it) and its publication date.

The labels reuse messages every complete translation already has, so no language loses completeness: the
link to the normal page is **Back**, the pages item **Sub items**, the no-JS link **Content structure**, the wedge
says **Show** and **Hide**, and a page item that opens into nothing says "The subtree list is empty.". Override the
templates to word them differently.

### Opening a card into its node

A card or item that links to a node of the site opens into that node's content: its attributes grouped by class
attribute category (*Content*, *Meta* ...), its page when it has a layout of its own, then its *Sub items*, each of
which opens the same way. The page's own node shows its groups after the page. All of it loads from
`/(fragment)/children` and is cached per node, depth, language, roles and siteaccess. Settings, permissions and the
datatype handlers: [the layout sets guide, "The content of a node"](../../guides/layout-sets.md#the-content-of-a-node).

### Opening and closing

- Click the wedge, or the text of an item that is not a link, to open or close it. A link opens its page.
- **Expand all** opens every item that is already loaded; pages that load on demand stay closed, so one click never
  sends dozens of requests. Open a page item, then Expand all again to open what it brought.
- **Collapse all** closes everything.
- What is open is remembered **per page and per tab** (`sessionStorage`, key `exp-outline:<address>`): a reload, or
  coming back with the Back button, shows the same items open. A new tab starts closed.

### Keyboard

The tree is one tab stop. Inside it:

| Key | Does |
|---|---|
| Down / Up | Next / previous visible item |
| Right | Opens a closed item; on an open item, goes to its first child |
| Left | Closes an open item; on a closed item or a leaf, goes to its parent |
| Home / End | First / last visible item |
| Space | Opens or closes |
| Enter | Follows the item's link; on an item without a link, opens or closes |
| `*` | Opens the item and its siblings |

The focused item has a visible focus ring. Screen readers announce the tree, the level, and "expanded" or
"collapsed" (`role="tree"`, `role="treeitem"`, `role="group"`, `aria-expanded`, `aria-busy` while a page loads).

### Without JavaScript

The server writes every item that has children as `<details><summary>…</summary><ul>…</ul></details>`. Without
JavaScript the browser opens and closes them itself; the page items contain a link "Content structure" to their
own outline browser instead of loading in place. Nothing needs the script to be read.

### The OPML version and the normal page

The header of the outline links to **Back** (the normal page) and to **OPML** (`/layout/set/opml/<path>`). The
head of the outline has `<link rel="canonical">` to the normal page, `<link rel="alternate" type="text/x-opml">` to
the OPML version and `<meta name="robots" content="noindex, follow">`: search engines index the page, not its
outline. Designs may add a link to the outline in their page footer:

```
<a href={concat( '/layout/set/outline/', $requested_uri_string|trim( '/' ) )|ezurl} rel="nofollow">Outline</a>
```

### Caching and purging

| What | Cache | Refreshed |
|---|---|---|
| The page's rendered content | The content view cache, as for the normal page (the layout is part of the key) | When the page is published, as always |
| The outline of the page and its first level of pages | A `cache-block` keyed by the address, the user's roles and limitations, and the siteaccess | On every publish (the default expiry of `cache-block`) |
| What an item opens into (`/(fragment)/children`) | A `cache-block` per node, page level, roles and siteaccess, with `subtree_expiry` of the node | When the node or anything under it is published, and on every publish |
| The whole response | HTTP caches in front of the site (Varnish, nginx, a CDN) cache `/layout/set/outline/...` like any page | Purge the outline addresses with the page: `/layout/set/outline/<path>` and `/layout/set/outline/<path>/(fragment)/children*` |

Clearing the template block cache (`php bin/php/ezcache.php --clear-id=template-block`) refreshes every outline.
Nothing runs a query per item: one item's children are one `content/list` fetch and one `list_count`, and they are
cached.

## 2. Configuration

### settings/layout.ini [outline]

Override it in `settings/override/layout.ini.append.php`, a siteaccess, or a design extension's
`settings/layout.ini.append.php`.

| Setting | Default | Meaning |
|---|---|---|
| `PageLayout` | `outline_pagelayout.tpl` | The page layout of the outline. |
| `UseAccessPass` | `false` | Links in the outline go to the normal pages (keep it `false`). |
| `UseFullUrl` | `false` | `true` writes full addresses (`https://...`) in the outline. |
| `MaxDepth` | `8` | How deep **the content outline of one page** nests. Deeper items are listed side by side under the item at this depth: nothing is lost. |
| `Subtree` | `enabled` | `disabled`: no *Sub items*; the browser shows only the page's own outline. |
| `ChildLimit` | `50` | Pages listed per level; the rest is one link to the page. |
| `MaxSubtreeDepth` | `6` | How many **page levels** open below the page you started from. At this level page items are plain links. |
| `SubtreeClassFilterType` | `exclude` | `include` or `exclude` the classes in `SubtreeClasses[]`. |
| `SubtreeClasses[]` | empty | Class identifiers for the filter. Empty: every class. |
| `DateFormat` | `M j, Y` | The date shown beside content items (a PHP `date()` format). |
| `DateFormatTemplate` | `%M %j, %Y` | The date shown beside page items (a locale format of the `datetime` operator, so month names are translated). |
| `StylesheetList[]` | empty | More stylesheets of the design (file names under `stylesheets/`), loaded after `exp-outline.css`. |
| `HeadScriptList[]` | empty | Scripts loaded in the head before the first paint (file names under `javascript/`), e.g. a theme switch. |
| `StripElements[]` | `form`, `button`, `input`, `select`, `textarea`, `dialog`, `nav`, `svg`, `canvas` | Elements left out of the content outline, with what they contain. `script`, `style`, `noscript` and `template` are always left out. |
| `StripClasses[]` | `exp-no-outline` | Classes whose elements are left out (a design adds its hero, share buttons, comment forms). |

Example, a documentation site that shows only articles and folders, three levels deep:

```ini
[outline]
SubtreeClassFilterType=include
SubtreeClasses[]
SubtreeClasses[]=folder
SubtreeClasses[]=article
MaxSubtreeDepth=3
ChildLimit=100
StripClasses[]
StripClasses[]=exp-no-outline
StripClasses[]=share-buttons
StripClasses[]=cookie-notice
```

### Turning it off

- **For one siteaccess**: in its `layout.ini.append.php`, remove the group's page layout so `/layout/set/outline/`
  answers like an unknown layout (the normal page):

  ```ini
  [outline]
  PageLayout=
  ```

  or deny the `layout` module's `set` view to the roles that should not use it (Roles and policies, module `layout`).
- **The pages part only**: `Subtree=disabled`.
- **For search engines**: nothing to do; the outline says `noindex` and names the normal page as canonical. To keep
  crawlers away entirely, add `Disallow: /layout/set/` to `robots.txt`.

### Permissions

The outline shows exactly what the reader may read: the content outline is the page as the reader's own content view
renders it, and the page lists are `content/list` fetches with the reader's permissions. The caches are keyed by the
reader's roles and role limitations, so an editor's outline is never served to an anonymous visitor. A page the reader
may not read answers as it does without the layout (the login page or "access denied").

## 3. Advanced styling

### Markup and class reference

```html
<body class="exp-outline-page">
<div class="exp-outline-wrap">
  <header>
    <p class="exp-outline-site"><a href="/">Site name</a></p>
    <h1 class="exp-outline-title">Page name</h1>
    <nav class="exp-outline-tools">
      <a href="/about">Back</a> <a href="/layout/set/opml/about" type="text/x-opml">OPML</a>
      <button class="exp-outline-button" data-exp-outline-action="expand">Expand all</button>
      <button class="exp-outline-button" data-exp-outline-action="collapse">Collapse all</button>
    </nav>
  </header>
  <main>
    <ul class="exp-outline" role="tree">                      <!-- role and tabindex: added by the script -->
      <li class="exp-outline__item" role="treeitem" aria-expanded="false">
        <div class="exp-outline__row">
          <button class="exp-outline__wedge" aria-label="Show"></button>
          <a class="exp-outline__link" href="...">Text</a>
          <a class="exp-outline__image" href="....jpg" aria-label="Image: Text"></a>   <!-- a card with an image -->
          <time class="exp-outline__date" datetime="2026-12-09T21:00:12+00:00">Dec 9, 2026</time>
          <span class="exp-outline__note">Jane Smith · 40 min · 33 cal</span>       <!-- a card's note -->
        </div>
        <ul class="exp-outline__group" role="group" hidden> ... </ul>
      </li>
      <li class="exp-outline__item exp-outline__item--section"> Sub items ... </li>
    </ul>
  </main>
</div>
</body>
```

| Class | Element |
|---|---|
| `exp-outline-page` | `<body>` of the outline page |
| `exp-outline-wrap` | The centered column |
| `exp-outline-site`, `exp-outline-title`, `exp-outline-tools`, `exp-outline-button` | The header: site name, page name, the links and buttons |
| `exp-outline` | The tree (`<ul>`) |
| `exp-outline__item` | Every item (`<li>`) |
| `exp-outline__item--node` | An item that is a page (from *Sub items*) |
| `exp-outline__item--section` | The *Sub items* item |
| `exp-outline__item--more` | "Show all (N)" |
| `exp-outline__item--empty` | "The subtree list is empty." (a page item that opened into nothing) |
| `exp-outline__row` | The line of an item: wedge, text, date (`<summary>` without JavaScript) |
| `exp-outline__wedge`, `exp-outline__wedge--leaf` | The wedge button; a leaf's dot |
| `exp-outline__text` | Text that is not a link |
| `exp-outline__link`, `exp-outline__link--image` | A link; a link to an image |
| `exp-outline__date` | The date |
| `exp-outline__image` | The image of a card, a small link in its row (an icon drawn by `::before`, named by `aria-label`) |
| `exp-outline__note` | The note of a card: author, duration, a short summary (OPML `_note`) |
| `exp-outline__group` | The children of an item |
| `exp-outline__details` | The `<details>` the server writes (replaced by the script) |

State attributes to style on: `[aria-expanded="true"]`, `[aria-busy="true"]` (loading), `[data-exp-outline-loaded]`,
`[data-exp-outline-src]` (opens by loading), `:focus-visible` on `[role="treeitem"]`.

### Design tokens

Every colour, font and size of `exp-outline.css` is a custom property on `:root`. Set them in your own stylesheet
(`StylesheetList[]`) to restyle the outline without touching its rules:

| Token | Default (light / dark) | Used for |
|---|---|---|
| `--exp-outline-bg` | `#ffffff` / `#121212` | Page background |
| `--exp-outline-ink` | `#1f1f1f` / `#ececea` | Text |
| `--exp-outline-ink-soft` | `#5c5c5c` / `#a8a8a4` | Site name, dates, tools |
| `--exp-outline-link` | `#0b57a3` / `#8cc4ff` | Links |
| `--exp-outline-guide` | `#dcdcd8` / `#333333` | The indentation guides |
| `--exp-outline-wedge` | `#6b6b6b` / `#a8a8a4` | Wedges and leaf dots |
| `--exp-outline-hover` | `#f2f2ef` / `#1d1d1d` | Row under the pointer |
| `--exp-outline-focus` | `#0b57a3` / `#8cc4ff` | Focus ring |
| `--exp-outline-font` | Georgia stack | Outline text |
| `--exp-outline-ui-font` | system-ui stack | Header, dates, buttons |
| `--exp-outline-size` | `1.0625rem` | Text size |
| `--exp-outline-line` | `1.75` | Line height |
| `--exp-outline-indent` | `1.35rem` (`1.05rem` on phones) | Indentation per level |
| `--exp-outline-max` | `46rem` | Column width |
| `--exp-outline-radius` | `4px` | Row hover and focus corners |

### Light and dark

The defaults follow the system (`prefers-color-scheme`). A site with its own theme switch sets the tokens for its
attribute, and loads a small script in `HeadScriptList[]` that applies the stored choice before the first paint:

```css
:root[data-mysite-theme="dark"] { --exp-outline-bg: #0b0b0b; --exp-outline-ink: #f2f2f0; /* ... */ color-scheme: dark; }
```

```js
/* javascript/mysite-outline-theme.js */
(function () { try { var t = localStorage.getItem('mysite-theme'); if (t) document.documentElement.setAttribute('data-mysite-theme', t); } catch (e) {} })();
```

Check every token pair for a contrast of at least 4.5:1 (text) in both themes.

### Overriding the templates in a design extension

Copy `design/standard/templates/outline_pagelayout.tpl` and/or `outline/children.tpl` to
`extension/<yours>/design/<your design>/templates/` and change them. Keep:

- the classes `exp-outline`, `exp-outline__item`, `exp-outline__row`, `exp-outline__group`, `exp-outline__details`
  and the attributes `data-exp-outline-src`, `data-exp-outline-action` (the script relies on them);
- the `/(fragment)/children` branch of the page layout (the script loads it);
- the `cache-block` keys with the user's roles (`$current_user.role_id_list`, `limited_assignment_value_list`).

After adding a new template file, clear the template override cache (`--clear-id=template-override`).

### Examples

**Compact** (a sidebar or a dense table of contents):

```css
:root { --exp-outline-size: .9375rem; --exp-outline-line: 1.45; --exp-outline-indent: 1rem; }
.exp-outline__date { display: none; }
```

**Documentation style** (sans serif, headings bold, guides stronger):

```css
:root { --exp-outline-font: var( --exp-outline-ui-font ); --exp-outline-guide: #b8c4d6; }
.exp-outline > .exp-outline__item > .exp-outline__row { font-weight: 600; }
.exp-outline__link { text-decoration: underline; text-underline-offset: .2em; }
```

**davewiner.com-like** (what the default already is; even quieter):

```css
:root { --exp-outline-font: Georgia, serif; --exp-outline-line: 1.85; --exp-outline-guide: transparent;
        --exp-outline-link: inherit; --exp-outline-hover: transparent; }
.exp-outline__link { text-decoration: underline; text-decoration-color: #ccc; }
```

**Numbered** (1, 1.1, 1.1.1):

```css
.exp-outline, .exp-outline__group { counter-reset: exp-outline; }
.exp-outline__item { counter-increment: exp-outline; }
.exp-outline__row::after { content: none; }
.exp-outline__wedge + *::before { content: counters( exp-outline, "." ) "\00A0\00A0"; color: var( --exp-outline-ink-soft ); }
```

### Printing an outline

`exp-outline.css` has print rules: the tools and wedges are hidden and **every group is shown**, open or not, so a
printed outline has all items that are loaded. Open the page items you want on paper first (or Expand all).

## 4. Advanced usage

### An outline of some content inside a page

The operator works on any HTML, not only on `$module_result.content`. In a full view template, for example, an
outline of the page's own body, opened by default:

```
{def $body = $node.data_map.body.content.output.output_text}
<ul class="exp-outline">{$body|page_outline_tree( hash( 'url', $node.url_alias|ezurl( 'no', 'full' ), 'max_depth', 4 ) )}</ul>
{undef $body}
```

Load `exp-outline.css` and `exp-outline.js` in that page (they are self-contained) to get the wedges and keyboard. Or
an outline of a subtree:

```
<ul class="exp-outline">
{include uri='design:outline/children.tpl' node=fetch( 'content', 'node', hash( 'node_id', 2 ) ) depth=1}
</ul>
```

Its page items load their outlines from `/layout/set/outline/...` as in the outline browser. The output of
`page_outline_tree` is HTML that is escaped already: never pass it through `|wash`.

### Links to the outline in a page footer

The standard design ships no footer links. A design that shows icon links in its footer can add two: **Outline
(OPML)**, with the OPML icon (the orange or blue "ring and dot" of the OPML Icon Project by Ken Rossi, CC BY-SA 3.0,
[Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Opml-icon.svg); credit it), and **Outline browser**, with
a tree icon such as Bootstrap Icons `list-nested` (MIT). For an icon row that is line art in the text colour, draw
the OPML icon as one `currentColor` path: a rounded frame, the ring and the dot. Show them on content pages only
(`$module_result.node_id`), built from `$requested_uri_string` like a print link, and key the footer's `cache-block`
by `$requested_uri_string`.

### Operator options

`page_outline_tree( hash( ... ) )`: `url` (the page's address; relative links in the content are resolved against
it), `layout` (whose `StripElements[]`/`StripClasses[]` apply; default the request's layout), `max_depth` (default
`MaxDepth`), `date_format` (default `DateFormat`).

### From PHP

```php
$html = $node->attribute( 'data_map' )['body']->content()->attribute( 'output' )->attribute( 'output_text' );
$opml = expPageOutline::build( $html, array( 'url' => 'https://example.com/about' ), array( 'nav' ), array( 'share-buttons' ) );
echo '<ul class="exp-outline">' . expPageOutlineTree::items( $opml, array( 'max_depth' => 6 ) ) . '</ul>';
echo expPageOutlineTree::count( $opml ), " items\n";
```

- `expPageOutline::build( $html, $head, $stripTags, $stripClasses )`: the OPML 2.0 document. It prepares the content
  first (`expPageOutline::prepareHtml()`: decorative images out, section headings first, machine-readable dates
  emptied because the date is shown beside the item) and tidies the outline after (`expPageOutline::tidy()`: links
  that say nothing and repeated items out, images without `alt` named after their file). OPML and the outline browser
  show the same items.
- `expPageOutlineTree::items( $opml, $options )`: the list items (`max_depth`, `date_format`).
- `expPageOutlineTree::safeUrl( $url )`: the address a link may have (http, https, mailto, a path, a fragment), else `''`.
- `expPageOutlineTreeOperator::build( $html, $options )`: both, with the settings of a layout.

### The lazy loading endpoint

An item with `data-exp-outline-src` loads that address the first time it opens, with `fetch()` (same origin, with the
reader's cookies), expects HTML whose first `<ul class="exp-outline__group">` (or first `<ul>`) holds `<li>` items, and
puts them in the item's group. The endpoint is the outline layout itself with the view parameter
`(fragment)/children`, so it needs no ezjscore function, runs the same permission checks as the page, and is cached by
the view cache, the template block cache and every HTTP cache. Any other address that answers list items in the same
markup works too: a custom module view, a static file, an ezjscore call.

### OPML import and export

The outline browser and `/layout/set/opml/` read the same `expPageOutline` data: an OPML reader (an outliner, a feed
reader with outline support) shows the same items in the same order, with `type="link"`, `url` and `created`. The
browser adds the page lists, which OPML leaves out. OPML files can be shown in the browser too: build the list items
with `expPageOutlineTree::items( file_get_contents( 'outline.opml' ) )`. Importing OPML as content (pages from an
outline) is a separate feature of the kernel's OPML import (see the OPML package handler), not of this layout.

### Custom node types

A page item is written by `outline/children.tpl`. To show a class differently (an event with its date range, a
product with its price), override the template and branch on `$o_child.class_identifier`, or add an override rule
for a template you include from it. To show more of a page's own content (an attribute the full view does not
render), render it in the full view, or give the outline its own view: copy the page layout and pass
`$node.data_map.<attribute>.content.output.output_text|page_outline_tree` instead of `$module_result.content`.

## 5. Expanding the feature

### Extension points

| Point | How |
|---|---|
| Settings | `layout.ini [outline]` in any settings directory |
| Templates | `outline_pagelayout.tpl`, `outline/children.tpl` through the design resource (override in a design extension) |
| Styles | Tokens, `StylesheetList[]`, or a stylesheet of your own instead of `exp-outline.css` (copy the page layout) |
| Scripts | `HeadScriptList[]` before the paint; anything else in the copied page layout. The tree fires no custom events; react to `aria-expanded` changes with a `MutationObserver` |
| Content clean-up | `StripElements[]`, `StripClasses[]`, `exp-no-outline`, `data-exp-print-href` (a link the page shows as a button) |
| PHP | `expPageOutlineTree`, `expPageOutline`, `expRenderedHtml`; a design extension can register an operator of its own that calls them with other options |
| A new layout | Copy `[outline]` to a group of your own (`[toc]`), with its own page layout: `/layout/set/toc/<path>` |

### New outline sources

The tree accepts any OPML. To outline something that is not a rendered page (a navigation menu, search results, a
feed), build OPML for it (with `DOMDocument`, or by rendering HTML and passing it to `expPageOutline::build()`) and
give it to `expPageOutlineTree::items()`. For lazy items, write `<details data-exp-outline-src="<address>">` with a
`<summary>` and an empty `<ul class="exp-outline__group">`; the script does the rest.

### Performance notes

- The content outline is parsed with `DOMDocument` from HTML already in memory; a large page (300 items) takes a few
  milliseconds, and the result is cached in a `cache-block`.
- Page lists are one `content/list` and one `list_count` per opened item, limited by `ChildLimit`, cached per node.
- Expand all never loads; lazy loading happens only on a reader's click.
- An HTTP cache in front of the site absorbs repeated opens of the same item (the fragment addresses are plain GET
  pages).

### Tests

`tests/tests/kernel/classes/pageoutline/expPageOutlineTreeTest.php` (testsuite `kernel-classes`, no database): the
markup of nodes and leaves, links, images and dates, escaping and unsafe addresses, the depth bound, dropped bare and
a removed date's separator, broken outlines, and rendered content through `expPageOutline::build()` (decorative
images, headings first, dates, duplicate links, image labels). The OPML builder and its preparation have their own
tests in the same directory. Check the browser by hand or with Playwright: the tree role, all
items closed on load, wedge, keyboard, Expand all, a page item opening into its outline, the state after a reload,
no console errors, JavaScript off.

## References

- `design/standard/templates/outline_pagelayout.tpl`, `design/standard/templates/outline/children.tpl`
- `design/standard/stylesheets/exp-outline.css`, `design/standard/javascript/exp-outline.js`
- `kernel/classes/pageoutline/exppageoutlinetree.php`, `kernel/common/exppageoutlinetreeoperator.php`
- `settings/layout.ini` `[outline]`

With page anchors switched on, the OPML data of a page links each section to `page#anchor`; the outline layout itself gets no `#` links of its own (`[PageAnchorSettings] ExcludeLayouts`). See [Page anchors](page-anchors.md).
