---
title: Rich text and tables of contents on React pages
audience: editor
category: editing
order: 36
summary: Rich text fields - headings, links, embeds, tables of contents - render on React pages as on the media design, with the same anchors, so links into a heading keep working; meta descriptions come from the intro.
keywords: rich text, XML text, headings, table of contents, eztoc, anchors, links, embed, intro, meta description, sponsor notice
type: help
---
# Rich text and tables of contents on React pages

Write rich text in the administration as always. The React site draws it with the same markup as the media design.

## Tables of contents and anchors

Articles and recipes with a table of contents get the same heading anchors on React as on media (for example
`#eztoc1`), from 0.0.1.5 on. A link that points to a heading of a page keeps working whichever design serves it.

## The intro and the description

The page's **intro** is also its description for search engines and sharing: the intro without markup, cut to 160
characters. A page without an intro uses the site's description. Write intros as one or two clear sentences.

## Sponsored content

Articles with a sponsor show the sponsor notice ("Produced by ... with ...") where media shows it.

## Embeds and links

Embedded items and links inside rich text point to the same addresses as on media; inside the React siteaccess they
keep its prefix (for example `/react/...`).

## Related pages

- [Creating and editing content](../editing-content.md)
- [SEO and head tags](seo-and-head-tags.md)
