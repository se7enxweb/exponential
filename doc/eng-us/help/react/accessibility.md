---
title: Accessibility on a React site
audience: user, editor, website-creator, designer
category: getting-started
order: 7
summary: What the React design does for accessibility - complete HTML without JavaScript, skip link, page language, ARIA on menus and search, keyboard use, focus return, announced color modes - and how to check it.
keywords: accessibility, a11y, screen reader, keyboard, skip link, ARIA, aria-expanded, focus, live region, alt text, zoom, 200 percent, contrast, WCAG, axe, Lighthouse
type: help
---
# Accessibility on a React site

The React design starts from media's markup and focus styles and keeps the whole page usable before and without
JavaScript.

## What every page has

| Part | What it does |
|---|---|
| Skip link | "Skip to main content", first in the page, jumps to the main content |
| Page language | `<html lang>` is the siteaccess's language (for example `en-US`) |
| Main menu button | named "Menu", tells whether the menu is open (`aria-expanded`) |
| Search | a labeled search form (`role="search"`); suggestions in a list box with a live status |
| User menu | opens with the Down arrow key; Up, Down, Home and End move between links; focus returns to the button |
| Escape and a click outside | close the open panel and give the focus back |
| Color mode button | its label names the mode; the change is announced |
| Icons | decorative, hidden from screen readers; the text sits next to them |
| Share buttons | named "Share on ..." |

## Keyboard

Tab through the header, the menu, the search and the user menu; Escape closes each; the focus ring stays visible.
Every link and form works with the keyboard alone, also before the page is hydrated.

## Images

Item images carry the content's name as their text alternative, as in media; images that only decorate have an
empty one. Width and height are given where known, so the page does not jump while images load, which helps zoom and
magnifier users too.

## Checking a page

- Zoom: look at 1440 px wide and at 960 px with 200 % zoom, in light and dark mode.
  `exp:react:parity --screens=<dir>` makes exactly these screenshots of both designs.
- Automated: run axe or Lighthouse against the React page and the PHP page (request header `X-Exp-SSR: off`) and
  compare; the React page should report nothing the PHP page does not.

## Related pages

- [Visiting without JavaScript](visiting-without-javascript.md)
- [Dark mode and color modes](dark-mode-and-color-modes.md)
