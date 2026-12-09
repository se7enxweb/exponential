---
title: Layouts and blocks on React pages
audience: editor, website-creator
category: layouts
order: 34
summary: How layouts from the layouts editor appear on a React site - the same zones and blocks, which blocks React draws, why a page with one unknown block is drawn by PHP, Load more links and shared header and footer layouts.
keywords: layouts, Exponential Layouts, blocks, zones, layouts editor, landing page, front page, topic, Load more, collection, list, grid, gallery, sushi bar, shared layout, PHP fallback
type: help
---
# Layouts and blocks on React pages

The front page, landing pages and topic pages are made of **layouts**: zones with blocks, arranged in the
[layouts editor](../layouts-editor.md). React reads the same published layouts through the API and draws each block
as the media design does.

## What you do as an editor

Nothing different. Arrange, add and remove blocks in the layouts editor and publish the layout. Publishing a layout
purges the React pages that use it.

## Blocks React draws

Title, rich text, columns (one and two), full view, button, template blocks, lists (views list, grid, grid featured,
mini, or none) and the gallery in its "sushi bar" view. The full list is in [Blocks React renders](blocks-react-renders.md).

## One unknown block: the whole page goes to PHP

A page is drawn either completely as media draws it, or not at all. If you add a block React does not draw yet, the
page is served by the PHP media design. Visitors see the same page; only the header `X-Exp-Render` changes to
`php-fallback`. Nothing for you to fix.

## Load more

Lists with paging show a **Load more** link. On React pages it appends the next items in place, as on media; without
JavaScript it is a link to the next page.

## Shared header and footer

Zones linked to a shared layout (the header and footer layout, the prefooter) are drawn from that shared layout, on
React as on media.

## Related pages

- [The layouts editor](../layouts-editor.md)
- [Why a page stays with PHP](why-a-page-stays-with-php.md)
