# Block-Referenz: was React darstellt und wie

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Die Blöcke von Exponential Layouts, die `react_media` darstellt, mit dem Template von media, dem jeder entspricht, den
Parametern, die er liest, und dem, was eine Seite noch an PHP gibt. Die Quellen sind `ssr/src/explayouts/Layout.tsx`
und `RENDERED_BLOCKS` in `ssr/src/lib.ts`.

## Der Wrapper jedes Blocks

`Block` schreibt den Wrapper von `explayouts/block/block.tpl` aus media; `blockClassName()` baut die Klassen:

```text
ngl-block ngl-<definition> ngl-vt-<view type> [whitespace-top-<x> whitespace-bottom-<y>] [section-title ...]
          [bg-color-<color>] [with-bg-image] [<css_class>]
```

| Parameter | Wirkung |
|---|---|
| `vertical_whitespace:enabled`, `:top`, `:bottom` | `whitespace-top-*`, `whitespace-bottom-*` (`none`, wenn leer) |
| View-Typ `section`, `section_centered`, `title_centered`, `list_zigzag`, `list_accordion` | `section-title`, `section-title-centered`, `text-center`, `list-zigzag`, `list-accordion` |
| `background_color:enabled`, `:color` | `bg-color-<color>` |
| `background_image:enabled`, `:image` | `with-bg-image` |
| `css_class` | unverändert angehängt |
| `css_id` | die `id` des Wrappers |
| `set_container`, `set_container:size` | ein innerer `container` oder `container container-<size>` |

Ein `rich_text`-Block ohne Container schreibt das HTML der Redaktion direkt in den Wrapper, wie `rich_text.tpl`.

## Die Blöcke

| Definition | View-Typen | Komponente | Template von media | Hinweise |
|---|---|---|---|---|
| `tpl_block` | alle | `TplBlock` | `block/tpl_block.tpl`, `explayouts/tpl_block/<name>.tpl` | `block_name` `header`, `footer`, `breadcrumb`, `page_header`/`topic_header` (Themenseiten) und die Teile der Vollansicht `article_header`, `article_media`/`image`, `article_body`/`body`, `recipe_info` |
| `title` | alle | `Title` | `block/title.tpl`, `block/title/*.tpl` | Überschriftenebene aus `tag` (Standard `h2`), Icon aus `title_icon:*`, Link mit `use_link` |
| `rich_text` | alle | HTML direkt | `block/rich_text.tpl` | der Parameter `content` |
| `column` | alle | `Children` | `block/column.tpl` | Kind-Blöcke des Platzhalters `main` |
| `two_columns` | alle | `TwoColumns` | `block/two_columns.tpl` | Kind-Blöcke der beiden Platzhalter |
| `full_view` | alle | `FullView` (oder `Tour`) | `full_view` | braucht eine React-Vollansicht für die Klasse der Seite |
| `button` | alle | `Button` | `block/button.tpl` | Text aus `text` oder `label`, Klasse aus `style` (`buttonClass()`), ein `span` ohne Link |
| `list` | `''`, `list`, `grid`, `grid_featured`, `mini` | `List` | `block/list.tpl`, `list/*.tpl` | Einträge in der `itemViewType` des Blocks |
| `gallery` | `sushi_bar` | `SushiBar` | `block/gallery/sushi_bar.tpl` | Swiper-Markup, Folien pro Ansicht nach der Hydration |

## Listen im Detail

| View-Typ | Dargestellt als |
|---|---|
| `list` (oder `''`) | `ListItems` in der Listenansicht (Standard `standard`); seitenweise: in `Paged` mit einem `ajax-container` |
| `grid` | `Grid`; seitenweise: `Paged` mit der Zeile `ajax-container row` |
| `grid_featured` | `GridFeatured` |
| `mini` | die ersten sechs `ng_recipe`-Einträge in der Ansicht `mini`, so wie `list/mini.tpl` sie filtert |

Eine seitenweise Sammlung (`paged_collections:enabled`) bekommt den Wrapper `ajax-collection` und den Link „Load
more“ aus `explayouts/LoadMore.tsx`, der den eigenen Endpunkt von media `/ezjscore/call/expajaxloadmore::loadMore`
nach der nächsten Seite fragt und das Markup von media anhängt.

## Links in Titel- und Button-Blöcken

`resolveBlockLinks()` in `data.ts` macht aus einem Link-Parameter vor dem Rendern `link:href`: Ein Knoten, der per
Referenz genannt ist (`exp-remote-location://`, `ezlocation://`), wird zu seinem URL-Alias im Siteaccess, mit einer
Abfrage für die ganze Seite; `linkHref()` weist Adressen mit `javascript:`, `vbscript:` und `data:` zurück.

## Was eine Seite an PHP gibt

`layoutDeclineReason()` durchläuft jeden Block in jeder Tiefe:

| Grund | Wann |
|---|---|
| `block not ported: <definition>` | die Definition steht nicht in `RENDERED_BLOCKS` |
| `block not ported: <definition>/<view type>` | der View-Typ ist für sie nicht aufgeführt |
| `full view not ported` | ein Block `full_view` auf einer Seite, deren Klasse keine React-Vollansicht hat |
| `empty dynamic collection` | eine dynamische Sammlung ohne Einträge und ohne Gesamtzahl |
| `paged collection without total` | eine seitenweise dynamische Sammlung, deren Gesamtzahl die API nicht geliefert hat |

## Siehe auch

- [Einen Block von Exponential Layouts portieren](block-portieren.md)
- [Listenansichten und ITEM_SELECTION](listenansichten.md)
- [Interaktive Teile nach der Hydration](interaktive-teile.md)
- [Layouts (Kernel-API)](../layouts.md)
