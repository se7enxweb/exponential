---
title: Browsing a page as an outline
audience: editor, admin, designer, user
category: publishing
order: 61
summary: Every page of the site opens as an outline at /layout/set/outline/: its headings, paragraphs, links and dates as items you open and close, and below them the pages under it, each opening into its own outline. How to use it with the mouse, the keyboard and without JavaScript, and what to check when an item looks wrong.
keywords: outline, outline browser, outliner, tree, table of contents, wedge, expand, collapse, OPML, /layout/set/outline, layout set, keyboard, exp-no-outline, davewiner
type: help
---
# Browsing a page as an outline

Every page of the site can be read as an **outline**: put `/layout/set/outline` in front of its address.

| Page | Its outline |
| --- | --- |
| `https://example.com/` | `https://example.com/layout/set/outline/` |
| `https://example.com/about` | `https://example.com/layout/set/outline/about` |

Many sites also have an **Outline browser** link or icon on their pages (often next to Print and the OPML icon); it
opens the same address.

## What you see

The page's name at the top, with links to **The page** (the normal page) and **OPML** (the same outline as a file for
outliners and feed readers), and the buttons **Expand all** and **Collapse all**.

Below them, the outline. **Every item starts closed.** An item with a wedge (▸) in front of it has more inside:

- the page's **headings**, each holding what follows it on the page;
- **paragraphs** and **list items**;
- **links**, which open their pages;
- **images**, named by their description (or their file name);
- **dates**, shown in small type beside the item they belong to.

The last item, **Pages under this page**, lists the pages below this one. Open one, and it shows **its own outline**
(its headings, paragraphs and links) and, below that, its own *Pages under this page*. You can go down page by page
this way; each opens the first time you need it, in a moment.

Decorations of the page (menus, the share buttons, decorative pictures, the comment form) are left out.

## With the mouse or a finger

- Click the **wedge**, or the text of an item that is not a link, to open or close it.
- Click a **link** to go to that page.
- **Expand all** opens everything already on the screen. Pages that load when opened stay closed: open the ones you
  want, then Expand all again.
- **Collapse all** closes everything.

What you opened is remembered while the tab stays open: go to a page and come back, and the same items are open.

## With the keyboard

Press **Tab** to move into the outline, then:

| Key | What it does |
| --- | --- |
| Down arrow / Up arrow | Next / previous item |
| Right arrow | Opens the item; on an open item, goes to its first item |
| Left arrow | Closes the item; on a closed item, goes up to the item it is in |
| Home / End | First / last item |
| Space | Opens or closes the item |
| Enter | Opens the item's link (or opens and closes an item without a link) |
| `*` | Opens the item and all items beside it |

Press **Tab** again to leave the outline. Screen readers announce the outline as a tree, with the level of each item
and whether it is open.

## Without JavaScript

The outline still works: every item with more inside opens and closes by itself (your browser does it). A page under
this page shows a link **The outline of this page** instead of opening in place; follow it to go down.

## Printing an outline

Print the outline with your browser's Print command. Everything that is open, or was loaded, is printed as one long
indented list; the wedges and buttons are left out. For a printout of the page itself, use the print version
(`/layout/set/print/`, see [Printing a page and its outline](printing-and-outlines.md)).

## When something looks wrong

| You see | Why, and what to do |
| --- | --- |
| The normal page instead of the outline | The site has the outline browser turned off (or an old version of Exponential). Ask the site's administrator. |
| An item "Image" with no description | The image has no description (alternative text). Edit the content and give the image one; the outline uses it. |
| Something on the page that should not be in the outline | A designer can leave it out: the class `exp-no-outline`, or `StripClasses[]` in `layout.ini [outline]`. |
| A page you edited still shows the old outline | Outlines are cached like pages and refresh when content is published. Reload after a moment; ask an administrator to clear the template block cache if it stays old. |
| "Nothing more on this page" | That page has no content of its own that makes an outline (an image only, a video) and no pages under it. |
| A page under this page has no wedge | The outline goes a set number of page levels deep (six by default). Open that page's own outline from its link. |

## For designers and developers

Settings, the markup and class reference, design tokens, light and dark, template overrides, the PHP API and the
lazy loading endpoint: [The outline browser](../features/6.0/outline-browser.md). All layout sets:
[Layout sets](../guides/layout-sets.md).
