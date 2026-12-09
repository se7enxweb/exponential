---
title: Blocks React renders
audience: website-creator, editor, designer
category: layouts
order: 55
summary: The layout block definitions and view types the React design draws as the media design does, what happens with any other block, and dynamic collections, paging and Load more.
keywords: blocks, block definitions, view types, tpl_block, title, rich_text, column, two_columns, full_view, button, list, grid, grid_featured, mini, gallery, sushi_bar, block not ported, dynamic collection, Load more, totalCount
type: help
---
# Blocks React renders

| Block definition | View types React draws |
|---|---|
| `tpl_block` (template block) | all |
| `title` | all |
| `rich_text` | all |
| `column` | all |
| `two_columns` | all |
| `full_view` | all |
| `button` | all |
| `list` | `list`, `grid`, `grid_featured`, `mini`, or none |
| `gallery` | `sushi_bar` |

## Any other block

A layout with a block that is not in this table, or a `list` or `gallery` block with another view type, sends the
whole page to PHP (`X-Exp-SSR-Reason: block not ported: <definition>`). The visitor sees media's page, which is the
same page. This rule keeps every page complete: React never draws half a page.

## Collections and paging

- Dynamic collections (the newest items of a topic, a tag ...) are read through the API with their items and their
  total, so paging works as on media.
- The **Load more** link of a paged list appends the next items in place on React pages; without JavaScript it is a
  link to the next page.
- With an older kernel whose API gives no collection total, a paged or empty dynamic collection sends the page to
  PHP.

## Check a landing page

```bash
curl -sI http://127.0.0.1:7390/react/fitness | grep -i '^x-exp-ssr-reason'   # empty when React renders it
```

## Related pages

- [Layouts and blocks on React pages](layouts-and-blocks-on-react-pages.md)
- [Why a page stays with PHP](why-a-page-stays-with-php.md)
