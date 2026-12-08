---
title: Design and stylesheets of a React site
audience: website-creator, designer, theme-designer
category: website-creation
order: 57
summary: The React design reuses the media design's stylesheets, fonts and images unchanged, reads media's page head to link exactly the same files, and takes every design change made to media - what that means for designers and where to change the look.
keywords: design, stylesheets, CSS, media, react_media, theme, fonts, packer, ezjscore, head, colors, dark mode, look, change the design, fork
type: help
---
# Design and stylesheets of a React site

## The same stylesheets, unchanged

`react_media` brings **no stylesheets of its own**. Its pages link exactly the stylesheets of the `media` design,
packed as on the PHP site. The SSR service reads media's page head (every five minutes, with `X-Exp-SSR: off`) and
links the same files, together with media's first head script, the color mode guard.

So:

- every change to media's stylesheets reaches the React pages too;
- the colors, fonts, spacing and the light, dark and darker modes are media's;
- a designer works in one place: the media design.

## Changing the look

1. Change the stylesheet in the media design as you would for the PHP site.
2. Deploy it as usual for stylesheets (the packed files and the template-block cache).
3. Check both designs: `./console exp:react:parity --url=<page> --screens=<dir>`.

## Markup

React writes media's markup: the same elements and classes as media's templates, so the stylesheets fit. Markup
changes are made in the React components of the extension, matching the template change in media; that is work for a
developer (see the extension's guides on writing a block and theming).

## Your own design

The React design is built to be copied: a site with another design can fork the extension and start from media's
components. The extension's guide "Fork us please!" explains how.

## Related pages

- [Dark mode and color modes](dark-mode-and-color-modes.md)
- [sevenx_themes_react documentation](https://github.com/se7enxweb/sevenx_themes_react/blob/main/doc/eng-us/index.md)
