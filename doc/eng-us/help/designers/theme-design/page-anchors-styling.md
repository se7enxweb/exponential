---
title: Styling page anchors
audience: designer
category: theme-design
order: 495
summary: The classes and custom properties of page anchors for a design: the # link, the highlight on the target, the spacer, the On this page list, html.exp-anchors-js, the offsets for a fixed or sticky header with and without JavaScript, light and dark examples, print and reduced motion.
keywords: page anchors, exp-anchor, exp-anchor-target, exp-anchor-spacer, exp-toc, exp-anchors-js, --exp-anchor-color, --exp-anchor-highlight, --exp-anchor-offset, --exp-anchor-measured, --exp-toc-bg, scroll-padding-top, scroll-margin-top, sticky header, fixed header, dark mode, anchor link, heading link
type: help
---
# Styling page anchors

This page is for designers whose site has page anchors switched on (`site.ini [PageAnchorSettings]
PageAnchors=enabled`). The kernel ships a stylesheet, `design/standard/stylesheets/exp_anchors.css`, that sets the
behavior: the `#` link hidden until hover, the flash on the target, the list closed on phones, nothing of it in print.
It reads the look from custom properties, so a design sets a few properties in its own stylesheet, for light and
dark, and rarely needs to override a rule.

Setting it up for a site: [Page anchors](../../../guides/page-anchors.md). The markup the filter writes:
[Direct links to headings and sections](../../../features/6.0/page-anchors.md#what-the-page-gets).

## Contents

1. [Custom properties](#custom-properties)
2. [Classes](#classes)
3. [Light and dark](#light-and-dark)
4. [The offset for a fixed or sticky header](#the-offset-for-a-fixed-or-sticky-header)
5. [The "On this page" list](#the-on-this-page-list)
6. [Print and reduced motion](#print-and-reduced-motion)
7. [A design's own copy of the stylesheet](#a-designs-own-copy-of-the-stylesheet)

## Custom properties

| Property | Default | Use |
|---|---|---|
| `--exp-anchor-color` | `currentColor` | the `#` link, its focus ring, the base of the flash |
| `--exp-anchor-highlight` | 18 % of `--exp-anchor-color` | the flash on the section a link lands on |
| `--exp-anchor-offset` | `1rem` | what covers the top of the window, for visitors without JavaScript; set per breakpoint |
| `--exp-anchor-measured` | set by the script | the measured offset (bars of `OffsetSelectors` plus `OffsetGap`); do not set it yourself |
| `--exp-toc-bg` | `transparent` | the background of the list |
| `--exp-toc-border` | 18 % of the text color | the border of the list |
| `--exp-toc-color` | `inherit` | the text of the list |
| `--exp-toc-radius` | `8px` | the corners of the list |

The page's scroll padding is `var(--exp-anchor-measured, var(--exp-anchor-offset, 1rem))`: the measured value when
the script runs, the design's value without it.

## Classes

| Class | On | Meaning |
|---|---|---|
| `.exp-anchor` | the `<a>` after a heading | the `#` link; hidden until the heading is hovered or focused, always visible at 55 % on touch screens |
| `.exp-anchor-target` | the target of a followed link | set for 4 seconds: the flash, or a static outline under reduced motion |
| `.exp-anchor-spacer` | a `<div>` at the end of `<body>` | room for a section near the end of a short page to reach the top; `aria-hidden`, hidden in print |
| `.exp-toc` | the `<nav>` of the list | the "On this page" list; `.is-open` when opened on a phone |
| `.exp-toc-title` | `<p>` | holds the button and the plain title |
| `.exp-toc-toggle` | `<button>` | opens and closes the list on phones (`aria-expanded`) |
| `.exp-toc-heading` | `<span>` | the title on wide screens |
| `.exp-toc-list` | `<ol>` | the list; nested `<ol>` for the next level |
| `.exp-toc-item`, `.exp-toc-level-2`, `.exp-toc-level-3` | `<li>` | an entry and its heading level |
| `html.exp-anchors-js` | `<html>` | set by the script before the page is drawn: the list starts closed on phones without a jump |

Keep every rule in a stylesheet of the design: no `style=""` in templates
([No inline CSS](no-inline-css.md)).

## Light and dark

```css
/* extension/mysite/design/mysite/stylesheets/anchors.css */
:root {
  --exp-anchor-color: var(--brand-accent, #1d4ed8);
  --exp-anchor-highlight: rgba(29, 78, 216, 0.14);
  --exp-toc-bg: var(--surface-2, #f8fafc);
  --exp-toc-border: var(--line, #e2e8f0);
  --exp-toc-color: inherit;
  --exp-toc-radius: var(--radius, 8px);
}

/* dark: the design's own switch, and the system setting */
html[data-theme="dark"] {
  --exp-anchor-color: #93c5fd;
  --exp-anchor-highlight: rgba(147, 197, 253, 0.18);
  --exp-toc-bg: #0f172a;
  --exp-toc-border: #334155;
}
@media (prefers-color-scheme: dark) {
  html:not([data-theme="light"]) {
    --exp-anchor-color: #93c5fd;
    --exp-anchor-highlight: rgba(147, 197, 253, 0.18);
    --exp-toc-bg: #0f172a;
    --exp-toc-border: #334155;
  }
}
```

Check the `#` and the list against their backgrounds in both modes (at least 4.5:1 for the text,
[Color contrast](color-contrast.md)); the highlight is a tint and needs no contrast of its own, but must not hide the
text it lies under.

## The offset for a fixed or sticky header

With JavaScript, the script measures the bars named in `OffsetSelectors` and writes `--exp-anchor-measured`; the design
needs nothing more. Without JavaScript, `--exp-anchor-offset` decides, so set it per breakpoint to the height of what
covers the top at that width plus a gap of about 8 pixels:

```css
:root { --exp-anchor-offset: 72px; }
@media (min-width: 768px)  { :root { --exp-anchor-offset: 88px; } }
@media (min-width: 1200px) { :root { --exp-anchor-offset: 112px; } }

/* a theme's own scroll-margin-top would add to the offset */
[id] { scroll-margin-top: 0 !important; }
```

How to measure the values:
[Testing and troubleshooting page anchors](../../../guides/page-anchors-testing-and-troubleshooting.md#measuring-the-offsets-without-javascript).
A design used by several domains with different headers sets the offsets per domain: a siteaccess points
`Stylesheet` at its own file, or the design scopes the rules by a class on `<html>` or `<body>`.

## The "On this page" list

The list is optional (`Toc=disabled` switches it off). When a design uses it, it usually sets only the four `--exp-toc-*`
properties. Further styling goes through the classes:

```css
.exp-toc { max-width: 40rem; }
.exp-toc-list { list-style: decimal; }
.exp-toc-level-3 { font-size: 0.9em; }
@media (min-width: 1200px) {
  .sidebar .exp-toc { position: sticky; top: calc(var(--exp-anchor-offset) + 1rem); }
}
```

A template places the list elsewhere with `<!--exp-anchors:toc-->` (a sidebar, say) and keeps it off a page with
`<!--exp-anchors:no-toc-->`. On widths below 48em, `.exp-anchors-js .exp-toc:not(.is-open) .exp-toc-list` is hidden
and the toggle is shown; keep that breakpoint, or override the three rules of that media query together.

## Print and reduced motion

- **Print**: `.exp-anchor`, `.exp-toc` and `.exp-anchor-spacer` are hidden and the flash is off. A design's print
  stylesheet needs nothing for them ([Print stylesheets](print-stylesheets.md)).
- **Reduced motion** (`prefers-reduced-motion: reduce`): no smooth scrolling, and the target gets a 2-pixel outline in
  `--exp-anchor-color` instead of the flash ([Reduced motion](reduced-motion.md)).
- **Focus**: `.exp-anchor:focus-visible` has a 2-pixel outline in `--exp-anchor-color`; do not remove it
  ([Keyboard and focus](keyboard-and-focus.md)).

## A design's own copy of the stylesheet

A design that wants to replace the shipped stylesheet completely copies it into its own `stylesheets/` and sets
`site.ini [PageAnchorSettings] Stylesheet` to it (a path from the web root). Keep the rules for `.exp-anchors-js`,
print and reduced motion. A design that loads the stylesheet and the script through its own lists sets
`InjectAssets=disabled`; the script then needs its settings as `data-offset-selectors`, `data-offset-fallback` and
`data-offset-gap` on its `<script>` tag, which the filter writes only when it injects the tag itself.

## Related pages

- [Page anchors](../../../guides/page-anchors.md)
- [Landmarks and headings](landmarks-and-headings.md)
- [Dark mode overview](dark-mode-overview.md)
- [Design tokens](design-tokens.md)
