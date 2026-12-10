# Upgrading to 6.0.15: page anchors

Exponential 6.0.15 adds page anchors: every heading and section of a page can get an id and a small `#` link, so a
visitor can link straight to a part of a page and a followed link stops below the site's header. This page says what
changes for an existing installation that moves to the 6.0.15 line, what changes once a siteaccess switches it on, and
what happens to a backport a site carried before.

Feature reference: [Direct links to headings and sections](../../features/6.0/page-anchors.md) · Guide:
[Page anchors](../../guides/page-anchors.md) · Template reference:
[anchors and anchor_id](../../help/designers/templates/anchors.md)

## In short

- **Off by default. Nothing changes until a siteaccess sets `site.ini [PageAnchorSettings] PageAnchors=enabled`.**
  A siteaccess without it sends its pages byte for byte as before.
- New in the kernel: the class `expPageAnchors`, the template operators `anchors` and `anchor_id`, the files
  `design/standard/stylesheets/exp_anchors.css` and `design/standard/javascript/exp_anchors.js`, and the block
  `site.ini [PageAnchorSettings]`. No database change, no upgrade step.
- A **backport** a site carried in its design extension steps aside by itself: the kernel filters the page, the
  backport passes it on unchanged. Remove it later.

## Contents

1. [What changes](#what-changes)
2. [What changes once it is switched on](#what-changes-once-it-is-switched-on)
3. [What you do](#what-you-do)
4. [A backport from before the upgrade](#a-backport-from-before-the-upgrade)

## What changes

- The kernel's event setup attaches the filter to `response/preoutput` for a siteaccess that switched it on, after the
  listeners of `site.ini [Event]` and the role-aware HTTP cache. A siteaccess that did not switch it on gets no
  listener.
- The template operators `anchors` and `anchor_id` are registered for every siteaccess. An extension that registers
  operators of the same names should rename its own.
- The OPML outline of a page (`page_outline`, the opml layout) links each section's node to `page#anchor` when the
  page has an anchor for it. With `PageAnchors=enabled` it computes the same ids as the page.
- The class name `expPageAnchors` is taken; the kernel autoload array lists it.

## What changes once it is switched on

For the siteaccess that switches it on:

- headings `h1` to `h4` without an id get one, and every heading gets a `#` link after its text;
- sections and cards (`section`, `article`, `.card`) without an id get one;
- a page with four or more `h2`/`h3` headings in `<main>` gets an "On this page" list, unless `Toc=disabled`;
- the page head gets a `<link>` to `exp_anchors.css` and a `<script>` for `exp_anchors.js`, unless
  `InjectAssets=disabled`;
- `html` gets `scroll-padding-top` and, without reduced motion, `scroll-behavior: smooth`.

Ids a template or an editor wrote stay; no id on the page is repeated. Feeds, JSON, OPML, downloads, the print and
outline layouts and every response that is not an HTML page are not touched.

## What you do

Nothing, to keep things as they are. To switch it on, follow [the guide](../../guides/page-anchors.md): set
`PageAnchors=enabled` and `OffsetSelectors` in the siteaccess's settings, set the no-JavaScript offsets in the design,
then clear the INI cache, restart Velocity on every node and clear the page caches (the content view cache, the HTTP
cache, Velocity's response cache, a front cache), so that no page without anchors is served from them.

## A backport from before the upgrade

A site that ran page anchors on an older kernel through a copy of the class in its design extension
([Page anchors on an older kernel](../../guides/page-anchors-backport.md)) needs nothing at the upgrade: its
`backportFilter()` returns the page unchanged as soon as `expPageAnchors` exists, and the kernel's own filter does the
work with the same settings. Each page is filtered once.

Afterwards, when convenient: remove the backport's `[Event] Listeners[]` line from the siteaccesses, remove its class
and regenerate the autoloads, point `Stylesheet` and `Script` back at the kernel's files (or drop the lines), clear the
INI caches and restart Velocity.

## Related pages

- [Page anchors](../../guides/page-anchors.md)
- [Testing and troubleshooting page anchors](../../guides/page-anchors-testing-and-troubleshooting.md)
- [Upgrading](../../UPDATE.md)
