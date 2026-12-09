# Block reference: what React draws and how

> Exponential React · developer and operations guide · [All pages](README.md)

The blocks of Exponential Layouts that `react_media` draws, with the media template each one mirrors, the
parameters it reads, and what still sends a page to PHP. The source is `ssr/src/explayouts/Layout.tsx` and
`RENDERED_BLOCKS` in `ssr/src/lib.ts`.

## The wrapper of every block

`Block` writes media's `explayouts/block/block.tpl` wrapper; `blockClassName()` builds the classes:

```text
ngl-block ngl-<definition> ngl-vt-<view type> [whitespace-top-<x> whitespace-bottom-<y>] [section-title ...]
          [bg-color-<color>] [with-bg-image] [<css_class>]
```

| Parameter | Effect |
|---|---|
| `vertical_whitespace:enabled`, `:top`, `:bottom` | `whitespace-top-*`, `whitespace-bottom-*` (`none` when empty) |
| view type `section`, `section_centered`, `title_centered`, `list_zigzag`, `list_accordion` | `section-title`, `section-title-centered`, `text-center`, `list-zigzag`, `list-accordion` |
| `background_color:enabled`, `:color` | `bg-color-<color>` |
| `background_image:enabled`, `:image` | `with-bg-image` |
| `css_class` | appended as is |
| `css_id` | the wrapper's `id` |
| `set_container`, `set_container:size` | an inner `container` or `container container-<size>` |

A `rich_text` block without a container writes the editor's HTML straight into the wrapper, as `rich_text.tpl` does.

## The blocks

| Definition | View types | Component | media template | Notes |
|---|---|---|---|---|
| `tpl_block` | all | `TplBlock` | `block/tpl_block.tpl`, `explayouts/tpl_block/<name>.tpl` | `block_name` `header`, `footer`, `breadcrumb`, `page_header`/`topic_header` (topic pages), and the full view's parts `article_header`, `article_media`/`image`, `article_body`/`body`, `recipe_info` |
| `title` | all | `Title` | `block/title.tpl`, `block/title/*.tpl` | heading level from `tag` (default `h2`), icon from `title_icon:*`, link with `use_link` |
| `rich_text` | all | inline HTML | `block/rich_text.tpl` | the `content` parameter |
| `column` | all | `Children` | `block/column.tpl` | child blocks of the `main` placeholder |
| `two_columns` | all | `TwoColumns` | `block/two_columns.tpl` | child blocks of the two placeholders |
| `full_view` | all | `FullView` (or `Tour`) | `full_view` | needs a React full view for the page's class |
| `button` | all | `Button` | `block/button.tpl` | text from `text` or `label`, class from `style` (`buttonClass()`), a `span` without link |
| `list` | `''`, `list`, `grid`, `grid_featured`, `mini` | `List` | `block/list.tpl`, `list/*.tpl` | items in the block's `itemViewType` |
| `gallery` | `sushi_bar` | `SushiBar` | `block/gallery/sushi_bar.tpl` | Swiper markup, slides per view after hydration |

## Lists in detail

| View type | Drawn as |
|---|---|
| `list` (or `''`) | `ListItems` in the item view (default `standard`); paged: inside `Paged` with an `ajax-container` |
| `grid` | `Grid`; paged: `Paged` with the row `ajax-container row` |
| `grid_featured` | `GridFeatured` |
| `mini` | the first six `ng_recipe` items in the `mini` view, as `list/mini.tpl` filters them |

A paged collection (`paged_collections:enabled`) gets the `ajax-collection` wrapper and the Load more link of
`explayouts/LoadMore.tsx`, which asks media's own end point `/ezjscore/call/expajaxloadmore::loadMore` for the next
page and appends media's markup.

## Links in title and button blocks

`resolveBlockLinks()` in `data.ts` turns a link parameter into `link:href` before rendering: a node named by
reference (`exp-remote-location://`, `ezlocation://`) becomes its URL alias inside the siteaccess, in one query for
the whole page; `linkHref()` refuses `javascript:`, `vbscript:` and `data:` addresses.

## What sends a page to PHP

`layoutDeclineReason()` walks every block at every depth:

| Reason | When |
|---|---|
| `block not ported: <definition>` | the definition is not in `RENDERED_BLOCKS` |
| `block not ported: <definition>/<view type>` | the view type is not listed for it |
| `full view not ported` | a `full_view` block on a page whose class has no React full view |
| `empty dynamic collection` | a dynamic collection without items and without a total |
| `paged collection without total` | a paged dynamic collection whose total the API did not give |

## See also

- [Porting an Exponential Layouts block](porting-a-block.md)
- [Item views and ITEM_SELECTION](item-views.md)
- [Interactive parts after hydration](interactive-parts.md)
- [Layouts (kernel API)](../layouts.md)
