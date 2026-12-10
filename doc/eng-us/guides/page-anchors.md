# Page anchors: a link to every section of a page

This guide is for site builders and operators who switch on page anchors for a site: every heading and section of a
page gets an id and a small `#` link, so visitors, editors and other sites can link straight to a part of a page
(`https://example.com/about#history`), and a followed link stops right below the site's header. It walks through
switching it on per siteaccess, every setting with its default and an example, the offsets for a header that covers
the top of the window, the highlight, print and OPML, stable ids, accessibility and performance.

You need Exponential 6.0.15 or later (an older kernel can use the [backport](page-anchors-backport.md)) and access to
the settings of the siteaccess. Time needed: 10 minutes to switch it on, 30 minutes to fit the offsets to a design.

[Guides](README.md) · Feature: [Direct links to headings and sections](../features/6.0/page-anchors.md) · Related:
[Testing and troubleshooting page anchors](page-anchors-testing-and-troubleshooting.md),
[Page anchors on an older kernel](page-anchors-backport.md),
[Styling page anchors](../help/designers/theme-design/page-anchors-styling.md),
[anchors and anchor_id](../help/designers/templates/anchors.md),
[Upgrading to 6.0.15: page anchors](../bc/6.0/page-anchors.md),
[Linking to a section of a page](../help/page-anchors.md) (for editors)

## In short

- **Off by default.** A siteaccess switches it on with `site.ini [PageAnchorSettings] PageAnchors=enabled`. Nothing
  changes for a siteaccess that does not.
- Headings `h1` to `h4` get an id (the slug of their text) and a `#` link; sections and cards get an id their first
  heading links to. **Ids a template or an editor wrote are never changed**, and a new id never repeats one.
- A page filter on `response/preoutput` does it for the whole page at render time: templates, Exponential Layouts
  blocks and rich text alike. No template has to change.
- **Each design needs its offsets**: `OffsetSelectors` names what covers the top of the window on that siteaccess
  (the script measures it), and the design's stylesheet sets `--exp-anchor-offset` per breakpoint for visitors
  without JavaScript.
- The automatic **"On this page" list** is available but optional. Switch it off with `Toc=disabled` when it does
  not fit the page flow of a design.
- After switching it on: clear the INI cache, restart Velocity on every node, and clear the page caches so that no
  page without anchors is served from them.

## Contents

1. [Before you start](#before-you-start)
2. [Switching it on for a siteaccess](#switching-it-on-for-a-siteaccess)
3. [Every setting](#every-setting)
4. [What covers the top of the window](#what-covers-the-top-of-the-window)
5. [The highlight on the target](#the-highlight-on-the-target)
6. [The "On this page" list (optional)](#the-on-this-page-list-optional)
7. [Print, OPML and the outline browser](#print-opml-and-the-outline-browser)
8. [Stable ids](#stable-ids)
9. [Accessibility](#accessibility)
10. [Performance and caches](#performance-and-caches)
11. [Testing and troubleshooting](#testing-and-troubleshooting)
12. [Older kernels](#older-kernels)

## Before you start

Look at the design of each siteaccess you want to switch on, at a wide and a narrow window:

- **What covers the top of the window** when the page is scrolled: a fixed or sticky header, a sub-navigation, a
  notice bar, the website toolbar for editors (`#ezwt`). Note a CSS selector for each (`.site-header`,
  `#main-nav`, `.notice-bar`). A header that is part of the page and scrolls away needs no offset.
- **Where the page's own content is**: `<main>` in most designs, `<div id="content">` in older ones. The "On this
  page" list counts only the headings in it.
- **What a section is** in the design: `section`, `article`, `.card` are the defaults; a blog line or a product tile
  may have a class of its own.
- **Ids the templates already write** (a front page with its own `#` links, for example): they stay as they are.

Each domain of an installation (each host name with its own siteaccess and design) is a site of its own here: its
header is different, so its offsets are different.

## Switching it on for a siteaccess

In the siteaccess's settings, `settings/siteaccess/<siteaccess>/site.ini.append.php`:

```ini
<?php /* #?ini charset="utf-8"?

[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=.site-header
OffsetSelectors[]=#ezwt
*/ ?>
```

A design extension can carry the setting for every siteaccess that uses it
(`extension/<design>/settings/site.ini.append.php`), but keep it off for the administration siteaccesses: the admin
designs do not need it.

Then make every running PHP see the setting:

```bash
php bin/php/ezcache.php --clear-tag=ini          # the INI cache
./console exp:velocity restart                    # on every node, when Velocity serves the site
php bin/php/ezcache.php --clear-id=content,template-block,exphttpcache
./console exp:velocity cache clear --apply        # Velocity's response cache
```

The first request after that has the anchors. Look at the page source: headings carry `id="..."` and an
`<a class="exp-anchor" href="#...">`, and the head has `exp_anchors.css` and `exp_anchors.js`.

The filter is attached to `response/preoutput` by the kernel's event setup, after the listeners of `site.ini [Event]`
and after the role-aware HTTP cache; under Velocity it is attached again for each request, so a siteaccess that has it
off never gets it from the request before. Responses that are not HTML pages (feeds, JSON, OPML, downloads) pass
unchanged, and so does a page that holds the marker `<!--exp-anchors:off-->`. A page object handed on by an earlier
output filter (a tidied document) is turned into text first.

## Every setting

All settings are in `site.ini [PageAnchorSettings]` and are read per siteaccess. List settings take one value per line
or several separated by `;`. Selectors are simple: `tag`, `.class`, `#id`, `[attr]`, `[attr=value]` and combinations
of them (`div.card`); descendant selectors (`main .card`) are not supported and are ignored.

| Setting | Default | Example | Meaning |
|---|---|---|---|
| `PageAnchors` | `disabled` | `enabled` | filter every HTML page the siteaccess sends |
| `HeadingLevels[]` | `1..4` | `2..3` | heading levels that get ids and `#` links: single levels or a range |
| `ContainerSelectors[]` | `section`, `article`, `.card` | `.content-view-line` | sections and cards: they get an id, their first heading links to them |
| `ContainerIdPrefix[<selector>]` | none | `ContainerIdPrefix[.line-blog_post]=post` | a prefix for the ids of one kind of container (`#post-hello-world`) |
| `ExcludeSelectors[]` | `nav`, `.exp-toc`, `.no-anchors`, `[data-anchors=off]` | `footer` | nothing inside these elements is touched |
| `ExcludeLayouts[]` | `print`, `outline` | `pdf` | layouts the filter stays out of (`/layout/set/<layout>/...`) |
| `ExistingLinkClasses[]` | `exp-anchor`, `home-anchor` | `heading-link` | `#` links a template writes itself: the heading keeps its link |
| `ContentSelector` | `main` | `#content` | the page's own content; the list counts its headings; empty: no automatic list |
| `Toc` | `disabled` | `enabled` | the "On this page" list (opt-in) |
| `TocLevels[]` | `2`, `3` | `2` | the levels the list shows |
| `TocMinimum` | `4` | `6` | how many headings of `TocLevels` a page needs for the list |
| `LinkText` | `#` | `¶` | the text of the link after a heading |
| `LinkLabel` | `Link to this section` | | the link's label for screen readers (translated, context `kernel/pageanchors`) |
| `TocTitle` | `On this page` | `Contents` | the title of the list (translated) |
| `InjectAssets` | `enabled` | `disabled` | add the stylesheet and the script to the page head |
| `Stylesheet` | `/design/standard/stylesheets/exp_anchors.css` | `/extension/mysite/design/mysite/stylesheets/anchors.css` | path from the web root, or a URL |
| `Script` | `/design/standard/javascript/exp_anchors.js` | | path from the web root, or a URL |
| `OffsetSelectors[]` | none | `.site-header`, `#ezwt` | what covers the top of the window, measured when fixed or sticky |
| `OffsetFallback` | none | `72px` | the offset when none of them is on screen (px, rem or em) |
| `OffsetGap` | `8` | `12` | pixels between the covering bar and the target |

A siteaccess whose content is in `<div id="content">`, with blog lines that can be linked and no list:

```ini
[PageAnchorSettings]
PageAnchors=enabled
ContentSelector=#content
ContainerSelectors[]
ContainerSelectors[]=section
ContainerSelectors[]=article
ContainerSelectors[]=.card
ContainerSelectors[]=.line-blog_post
ContainerIdPrefix[.line-blog_post]=post
ExcludeSelectors[]=footer
Toc=disabled
OffsetSelectors[]
OffsetSelectors[]=.site-header
OffsetSelectors[]=#ezwt
OffsetGap=8
```

An empty `Name[]` line first replaces the shipped list; without it the values are added to it. The generated
reference of the block is [site.ini [PageAnchorSettings]](../examples/ini-settings/site/PageAnchorSettings.md).

## What covers the top of the window

A followed link must stop with the target's top edge just below whatever covers the top of the window. Two mechanisms
do it, one for visitors with JavaScript and one without.

### With JavaScript: OffsetSelectors

The script measures the elements of `OffsetSelectors` that are `position: fixed` or `position: sticky` (for a sticky
one: its CSS `top` plus its height) and writes the result, plus `OffsetGap`, into the custom property
`--exp-anchor-measured` on `<html>`. The stylesheet uses it:

```css
html { scroll-padding-top: var(--exp-anchor-measured, var(--exp-anchor-offset, 1rem)); }
```

It measures again right before each jump, on resize, when one of the bars changes size (`ResizeObserver`: a menu
that folds on phones) or changes its class or style (`MutationObserver`: a header that turns fixed after scrolling),
and once more when the scrolling of a jump has stopped (a header that shrinks while the page scrolls). With no
`OffsetSelectors` it looks for any fixed or sticky bar across the top (`header`, `nav`, `.navbar`, `[role=banner]`
and similar); naming the bars is more reliable.

`OffsetFallback` is the offset while none of the named bars is on screen, for example a header that becomes fixed
only once the page is scrolled. Without it, only the gap is used.

Two domains of one installation, each with its own header:

```ini
# settings/siteaccess/shop/site.ini.append.php
[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=.shop-header
OffsetSelectors[]=.shop-notice
OffsetSelectors[]=#ezwt

# settings/siteaccess/blog/site.ini.append.php
[PageAnchorSettings]
PageAnchors=enabled
OffsetSelectors[]
OffsetSelectors[]=#masthead
OffsetFallback=64px
Stylesheet=/extension/blogdesign/design/blog/stylesheets/anchors.css
```

### Without JavaScript: --exp-anchor-offset

Without JavaScript nothing is measured, and the design's `--exp-anchor-offset` applies. Set it per breakpoint in the
design's stylesheet, to the height of what covers the top at that width plus a gap:

```css
:root { --exp-anchor-offset: 96px; }
@media (max-width: 1023px) { :root { --exp-anchor-offset: 80px; } }
@media (max-width: 767px)  { :root { --exp-anchor-offset: 64px; } }
```

A good way to find the values: open the site with JavaScript switched off, scroll down, and read the bottom edge of
the header every few pixels of window width (then to the pixel where it changes). Group the widths whose heights
differ by at most 7 pixels, and write one `min-width` or `max-width` rule per group with the group's highest bottom
plus 8. [Testing and troubleshooting](page-anchors-testing-and-troubleshooting.md#measuring-the-offsets-without-javascript)
describes it step by step.

A siteaccess whose header differs from the others points `Stylesheet` at a file of its own that carries its offsets,
or sets them in its own design stylesheet.

### scroll-margin-top adds up

A design that sets `scroll-margin-top` on headings or sections (many themes do, for their own anchor links) adds that
margin to the offset, so every jump stops too low. Reset it in the stylesheet that carries the anchor settings:

```css
[id] { scroll-margin-top: 0 !important; }
```

### Short pages and late content

A section near the end of a short page cannot reach the top of the window: the script adds an empty spacer
(`.exp-anchor-spacer`, hidden in print) at the end of the page so it can. Images, embeds and web fonts that load after
the jump move what is below them; the script puts the target back in place as long as the visitor has not scrolled,
clicked or typed.

## The highlight on the target

The section a link lands on gets the class `exp-anchor-target` for 4 seconds and flashes once in
`--exp-anchor-highlight` (by default a light tint of the link color); `:target` flashes the same way for a page opened
with a `#` in its address. Visitors who ask for reduced motion get a static outline instead of the flash, and an
instant jump instead of smooth scrolling. The colors are set in the design's stylesheet:
[Styling page anchors](../help/designers/theme-design/page-anchors-styling.md).

## The "On this page" list (optional)

With `Toc=enabled` (opt-in; the shipped default is `disabled`), a page with `TocMinimum` or more headings of `TocLevels` in its content
element gets a list of its sections right before the first of them. On phones it is closed behind a button.

The list is optional. It changes the page flow (it is a new block above the first section), and on a design whose
first section is a hero or a full-width band it may look out of place. The first sites that switched page anchors
on run with `Toc=disabled` for now, because the list broke the page flow of one of them. Ways to control it:

| Want | Do |
|---|---|
| no list on any page of the siteaccess | `Toc=disabled` |
| no list on one page or page type | write `<!--exp-anchors:no-toc-->` in its template |
| the list at another place (a sidebar) | write `<!--exp-anchors:toc-->` where it goes |
| a list only on long pages | raise `TocMinimum` |
| only the main sections | `TocLevels[]=2` |

The `#` links and the ids are not affected by any of these.

## Print, OPML and the outline browser

- **Print**: the layouts `print` and `outline` are in `ExcludeLayouts` by default, so `/layout/set/print/...` and the
  outline browser get no `#` links and no list. On a normal page printed from the browser, the stylesheet hides the
  `#` links, the list and the spacer.
- **OPML**: the outline of a page (`page_outline`, `/layout/set/opml/...`) links the node of each section to the
  section on the page (`url="https://example.com/guide#getting-started"`): the anchor the section's `#` link names,
  else the heading's id. A heading that is itself a link keeps its own link. With `PageAnchors=enabled` the outline
  computes the same ids as the page, so the links agree.

See [Printing a page and its outline](../help/printing-and-outlines.md) and [Layout sets](layout-sets.md).

## Stable ids

- Ids a template or an editor wrote are never changed and never given to another element.
- A new id is the slug of the heading's text: lower-case ASCII letters, digits and dashes; `ä`, `ö`, `ü` become `ae`,
  `oe`, `ue`, `ß` becomes `ss`, other letters are transliterated (`Café` becomes `cafe`), `&` becomes `and`. At most 64
  characters, cut at a dash. A heading of signs only becomes `section`.
- A second heading with the same text gets `-2`, a third `-3`.
- **An id made from a text changes when the text changes.** A link that has to last (in a newsletter, a printed
  flyer, another site) uses an id the template sets, or an id an editor gives the heading. In a template,
  `anchor_id` makes one from a stable value: `{$node.url_alias|anchor_id( 'post' )}`
  ([anchors and anchor_id](../help/designers/templates/anchors.md)). `ContainerIdPrefix` keeps the ids of list items
  apart from the ids of headings.

## Accessibility

- The `#` link has an `aria-label` (`LinkLabel`, translated in the context `kernel/pageanchors`), a visible focus
  outline (`:focus-visible`), and is shown on hover and focus; on touch screens (`hover: none`) it is always visible.
- The "On this page" list is a `nav` with an `aria-label`; on phones its button carries `aria-expanded`.
- Visitors who ask for reduced motion get no smooth scrolling and no flash.
- Headings stay headings: the filter adds an id and a link after the text, nothing else, so the heading outline that
  screen readers navigate is the same.

[Accessibility basics for themes](../help/designers/theme-design/accessibility-basics-for-themes.md) covers the rest
of a design.

## Performance and caches

The filter works on the page as text: a small tag scanner finds headings and sections and inserts ids, links and the
list. The page is never parsed into a document and written out again, so every byte the filter does not add stays as
the templates wrote it. A typical page takes 15 to 30 ms, a page of 250 KB about 50 ms.

The role-aware HTTP cache stores the page after the filter, so a page served from it has its anchors and costs
nothing more. The other side of that: pages cached before the switch keep no anchors until they are cleared. After
switching it on or changing a setting, clear the INI cache, restart Velocity on every node, and clear the content view
cache, the HTTP cache, Velocity's response cache and any front cache or CDN
([Caches](caches.md)).

## Testing and troubleshooting

Check each domain at several widths, with and without JavaScript, before it goes live. The method, the pass rule and
the usual problems (a jump that lands under the header, a list nobody wants, anchors that do not appear) are on their
own page: [Testing and troubleshooting page anchors](page-anchors-testing-and-troubleshooting.md).

## Older kernels

A site that runs a kernel without `expPageAnchors` can carry the feature in its design extension until it upgrades;
the copy steps aside by itself once the kernel has it:
[Page anchors on an older kernel](page-anchors-backport.md).

## Related pages

- [Direct links to headings and sections](../features/6.0/page-anchors.md): the feature page, with the markup the page
  gets
- [Styling page anchors](../help/designers/theme-design/page-anchors-styling.md): classes and custom properties
- [anchors and anchor_id](../help/designers/templates/anchors.md): the template operators
- [Upgrading to 6.0.15: page anchors](../bc/6.0/page-anchors.md)
- [Linking to a section of a page](../help/page-anchors.md): for editors
