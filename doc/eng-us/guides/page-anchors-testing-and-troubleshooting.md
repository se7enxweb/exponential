# Testing and troubleshooting page anchors

This guide is for site builders and operators who switched on page anchors and want to know that every link lands
where it should, on every width, with and without JavaScript; and for anyone looking at a jump that lands under the
header or anchors that do not appear. It describes how the feature was tested on the first sites that used it, the
rule a link has to meet, how to measure the offsets for visitors without JavaScript, and the problems found on the
way with their fixes.

[Guides](README.md) · Part of: [Page anchors](page-anchors.md) · Related:
[Direct links to headings and sections](../features/6.0/page-anchors.md),
[Styling page anchors](../help/designers/theme-design/page-anchors-styling.md),
[Page anchors on an older kernel](page-anchors-backport.md)

## In short

- Test **per domain**: each host name with its own siteaccess and design has its own header and its own offsets.
- Test **every same-page link of real pages** at 1440, 1024, 768, 390 and 320 pixels wide and at 200 % zoom, with
  JavaScript (a click, instant and smooth) and without (the browser follows the `#` itself).
- A link **passes** when the target's top edge is 0 to 16 pixels below what covers the top of the window; or, when the
  page cannot scroll any further, when the target is fully visible and highlighted.
- Most failures are one of: a bar missing from `OffsetSelectors`, a design's `scroll-margin-top`, no-JavaScript
  offsets that do not fit a width, a listener that is not attached, or a cache that still serves the old page.

## Contents

1. [Checking a page by hand](#checking-a-page-by-hand)
2. [The test matrix](#the-test-matrix)
3. [The pass rule](#the-pass-rule)
4. [Measuring the offsets without JavaScript](#measuring-the-offsets-without-javascript)
5. [Before a domain goes live](#before-a-domain-goes-live)
6. [Troubleshooting](#troubleshooting)

## Checking a page by hand

For every page type of the site (front page, folder, article, blog post, product, search, a long page, a page with a
section near its end):

- the ids are unique on the page, and every `href="#..."` has a target;
- hovering a heading shows its `#`; on a phone the `#` is always visible, a little faded;
- clicking a `#` puts the address with the fragment in the address bar and stops the heading right below the header;
- the page does not move while it loads, and the browser console has no errors;
- light and dark look right, at 1440 and 390 pixels wide;
- the print preview shows no `#` and no list.

## The test matrix

The first sites were tested with Playwright in Chromium, one run per domain:

| Dimension | Values |
|---|---|
| Pages | the front page, long pages, pages with anchors near the end, blog posts, every page type with sections |
| Links | every link to an anchor of the same page, from the top of the page |
| Widths | 1440, 1024, 768, 390 and 320 pixels |
| Zoom | 200 %: a window 720 pixels wide at a device scale factor of 2 |
| JavaScript on | a click on the link, with instant and with smooth scrolling |
| JavaScript off | navigation to the address with the fragment (the browser jumps by itself) |

For each link the run measures the target's top edge and the bottom edge of every fixed or sticky element that covers
the top of the window, after the scrolling has stopped. A domain passes when all its links pass. WebKit and Firefox
were not part of the run; Chromium only.

## The pass rule

A link passes when, after the jump:

1. the target's top edge is **0 to 16 pixels below** the bottom of what covers the top of the window (with nothing
   covering it: 0 to 16 pixels below the top of the window); or
2. the page **cannot scroll further** (it is at its end, or at its top) and the target is fully visible and carries
   the highlight.

Rule 2 is for sections near the end of a short page: the spacer usually lets them reach the top, but a page whose
footer is taller than the window may still stop early, and that is correct.

## Measuring the offsets without JavaScript

Without JavaScript, the design's `--exp-anchor-offset` decides where a jump stops, so it has to fit every width:

1. Open a long page of the domain with JavaScript switched off and scroll down, so a header that becomes fixed or
   compact on scroll is in that state.
2. Read the bottom edge of what covers the top of the window at widths a few pixels apart (every 8 pixels from 320 to
   1600, say), then to the pixel around each width where the value changes.
3. Group neighboring widths whose bottoms differ by at most 7 pixels.
4. For each group write one rule with the group's highest bottom plus 8 pixels.

```css
/* extension/mysite/design/mysite/stylesheets/anchors.css */
:root { --exp-anchor-offset: 72px; }                        /* 320 to 767: bottom 64 */
@media (min-width: 768px)  { :root { --exp-anchor-offset: 88px; } }   /* bottom 78 to 80 */
@media (min-width: 1200px) { :root { --exp-anchor-offset: 112px; } }  /* bottom 101 to 104 */
[id] { scroll-margin-top: 0 !important; }
```

Then run the matrix again with JavaScript off. Each domain with a header of its own gets its own rules; a siteaccess
can point `Stylesheet` at its own file.

## Before a domain goes live

Run the same matrix against the live pages before the setting is switched on there: fetch the live HTML, apply the
kernel filter to it (`expPageAnchors::process()` with the siteaccess's options) and inject the new stylesheet and
script, then measure as above. That shows the offsets that will be needed before any visitor sees the change. After
the switch, clear the caches and run the matrix once more against the real pages.

## Troubleshooting

### A jump lands under the header

| Cause | Fix |
|---|---|
| a bar that covers the top is not in `OffsetSelectors` (a notice bar, a sub-navigation, the website toolbar `#ezwt`) | add its selector to the siteaccess's `OffsetSelectors[]` |
| the design sets `scroll-margin-top` on headings or sections, which adds to the offset (lands too low) or a negative one (too high) | `[id] { scroll-margin-top: 0 !important; }` in the anchors stylesheet |
| the header changes size after the page scrolls (it shrinks or turns fixed) | the script measures again once scrolling stops; set `OffsetFallback` for a header that is not on screen before the scroll |
| only without JavaScript, and only at some widths | the design's `--exp-anchor-offset` does not fit those widths: [measure them](#measuring-the-offsets-without-javascript) |
| only on one domain | that domain's siteaccess has no `OffsetSelectors` or no offsets of its own |

### The "On this page" list is not wanted

Set `Toc=disabled` for the siteaccess, or write `<!--exp-anchors:no-toc-->` in the template of the pages that should
not have it. The ids and `#` links stay.

### A listener in a shared extension breaks other installations

A `site.ini [Event] Listeners[]` line in an extension that several installations or trees share is read by all of
them. One that names a class only some of them have (a backport registered in a shared design extension) made an
older tree without that class answer with an error 500. Register such a listener in the `site.ini.append.php` of the
siteaccesses that switch it on, not in the extension: see [Page anchors on an older kernel](page-anchors-backport.md).

### A change does not show

- **Velocity** keeps the autoload array and the INI settings it read at its warm-up. After a new class or new
  settings, restart it on every node: `./console exp:velocity restart`.
- **A shared INI cache** (an INI cache kept in a Valkey or Redis store several nodes use) must be cleared once every
  node has the new files, not before: a node without them would fill it again with the old values.
- **Page caches** keep the old pages until they are cleared or purged: the content view cache, the role-aware HTTP
  cache (`--clear-id=exphttpcache`), Velocity's response cache (`./console exp:velocity cache clear --apply`), and any
  front cache or CDN.

### The settings say enabled, but the page has no anchors

1. Is the listener attached? Look in the error log for a listener that cannot be called (a class name the
   installation does not know, a line that is not of the form `<event>@<callback>`). On a kernel with
   `expPageAnchors` nothing has to be registered by hand; a backport needs its `[Event] Listeners[]` line.
2. Does the page pass through `response/preoutput`? A module that sends its output itself and exits (a download, a
   JSON answer) is not filtered, and is not meant to be.
3. Is it an HTML page of a layout that is not excluded? `/layout/set/print/...` and the outline browser are left out
   on purpose (`ExcludeLayouts`).
4. Does an earlier output filter hand on an object (a tidied document) instead of text? The kernel turns it into text
   since 6.0.15; a backport must do the same.
5. Does the page hold `<!--exp-anchors:off-->`?

### Ids changed after an edit

An id made from a heading's text changes when the text changes. Give headings that are linked from outside an id of
their own, or set it in the template ([Stable ids](page-anchors.md#stable-ids)).

## Related pages

- [Page anchors](page-anchors.md): switching it on and every setting
- [Styling page anchors](../help/designers/theme-design/page-anchors-styling.md)
- [Testing at zoom levels](../help/designers/theme-design/testing-at-zoom-levels.md)
- [Caches](caches.md)
