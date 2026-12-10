---
title: Printing a page and its outline
audience: editor, admin, designer, user
category: publishing
order: 60
summary: Every page of the site has a print version at /layout/set/print/ and an OPML outline at /layout/set/opml/: what they show, how to print or save them, how to keep something off paper, and what to check when a printout looks wrong.
keywords: print, printing, Exponential Layouts, blocks, React, single page application, ClassicSiteAccess, print layout, printer friendly, paper, PDF, footnotes, links, OPML, outline, download, layout set, /layout/set/print, /layout/set/opml, exp-no-print, exp-no-outline, data-exp-print-href
type: help
---
# Printing a page and its outline

Every page of the site can be opened in two more shapes, by putting a short prefix in front of its address:

| Shape | Address | What you get |
| --- | --- | --- |
| Print | `/layout/set/print/<address of the page>` | The page as a clean sheet of paper, with its links listed at the end |
| Outline | `/layout/set/opml/<address of the page>` | The page as an OPML outline, a file outliners and feed readers open |

For the front page the address is just `/layout/set/print/` or `/layout/set/opml/`. Many sites also put a **Print**
and an **Outline** link or icon on their pages; they lead to the same addresses.

## Print a page

1. Open the page's print version.
   You see the page as a sheet of paper: a small header with the site's name, the page's title and date, the content,
   and a footer with the page's address.
2. Click **Print this page** above the sheet, or use your browser's Print command.
3. To keep a PDF instead of paper, choose **Save as PDF** as the printer in your browser's print dialog.

What changes on paper:

- Menus, search boxes, forms, video players and buttons are left out. A video or a playlist appears as a link to it.
- Every link is followed by a number, like `[3]`. Under **Links** at the end, each number is listed with
  the link's text and its full address, so a reader of the paper can type it.
- Text is black on white whatever theme you use on screen, and images fit the width of the page.

**Back** above the sheet returns to the normal page. Links on the printed page also go to the normal pages.

## Save a page's outline

The outline lists the page's headings with what is under each: paragraphs, list items, links and images. An outliner
(Drummer, OmniOutliner and others) or any program that reads OPML can open it.

1. Open `/layout/set/opml/<address of the page>` to read the outline in the browser.
2. To save it as a file, add `/(download)/1` at the end: `/layout/set/opml/about/(download)/1` saves `about.opml`.

## Keep something off paper (for editors and designers)

- A template or a rich text class can give an element the class `exp-no-print`: it is left out of the print version.
  `exp-no-outline` does the same for the outline.
- A player button can name what it plays with `data-exp-print-href="<address>"`; paper and the outline then show a
  link to that address instead of the button.
- An administrator adds the classes of the design's own menus and widgets to `layout.ini [print] StripClasses[]`.

See the guide [Layout sets](../guides/layout-sets.md) for every setting.

## Pages built from blocks (Exponential Layouts)

The front page, a landing page or a section page is often built from blocks: lists of articles, teasers, titles. The
print version and the outline show those blocks as the page shows them, in the same order. The site's own header,
footer and the lists that stand at the bottom of every page (such as the most popular articles) are left out: they
are not part of the page. An administrator can change that in `layout.ini [LayoutSetSettings]` (`LinkedZones`,
`ExcludeZones[]`).

## React pages

On a part of the site drawn with React (an address that starts with `/react/`, for example), put the prefix after it:
`/react/layout/set/print/<address of the page>`. The print version and the outline are drawn on the server with the
same templates as the classic site, so they show the same content; the links in them lead to the React pages. The
administrator sets this up once per siteaccess (`layout.ini [LayoutSetSettings] ClassicSiteAccess`).

## When something looks wrong

| What you see | What to do |
| --- | --- |
| A menu or player still shows on the printout | Ask the administrator to add its class to `StripClasses[]` of the print layout, or give it the class `exp-no-print`. |
| The print version still looks like the old one after a change | The page is cached: clear the content view cache of the page (publishing it again does it). |
| The outline opens as a page of text, not as a file | That is normal in a browser; add `/(download)/1` to save the file. |
| The print version of the front page or a landing page is almost empty | Ask the administrator to check that `layout.ini [LayoutSetSettings] PageLayouts` is `enabled`. |
| The print version of a React page is empty | Ask the administrator to set `ClassicSiteAccess` for the React siteaccess. |
| An old address in the print version leads to the normal page | The site needs Exponential 6.0.15 or later, where a moved address keeps the print layout. |

Something else: [When something goes wrong](when-something-goes-wrong.md).
