# Exponential Layouts through the API: zones, blocks, totals

> Exponential React · developer and operations guide · [All pages](README.md)

Most pages of the media site are built with Exponential Layouts: a layout with zones, blocks in the zones, items in
the blocks, and header and footer zones linked to a shared layout. `react_media` reads all of it through the GraphQL
layouts extension of the kernel with `fetchLayout()` of `@exponentialcms/layouts`. This page explains the request,
the fields it relies on, the paging totals, and the rules that make a page go to PHP.

## The request

`loadPage()` starts the layout as soon as the address is known, in parallel with the page query:

```ts
const totals = new Map<number, number>();
const layoutPromise = fetchLayout(totalsClient(client, totals), { urlAlias: alias }, { items: ITEM_SELECTION, depth: 3 });
```

- `{ urlAlias: alias }` asks for `layout(urlAlias:)`: the published layout the rules of Exponential Layouts give the
  page. `null` means no rule matches; the page then goes to PHP (`no layout for the page`).
- `items: ITEM_SELECTION` is the selection of every block's `items` (the fields media's item views read).
- `depth: 3` reads container blocks (`column`, `two_columns`) and their children three levels deep.
- The operation name is `ExponentialLayout`.

## Fields the service relies on

| Type | Fields |
|---|---|
| `Layout` | `id`, `identifier`, `name`, `type` (`layout_1` ... `layout_4`), `zones` |
| `LayoutZone` | `identifier`, `linkedLayoutId`, `linkedZone`, `sourceLayoutId`, `sourceZone`, `blocks` |
| `LayoutBlock` | `id`, `uuid`, `definition`, `viewType`, `itemViewType`, `name`, `parameters { name value }`, `collectionType`, `totalCount`, `items`, `children` |

The kernel reference lists every field: [Layouts](../layouts.md).

## Linked zones

The header and footer of most pages come from the shared layout. The API resolves the link: a linked zone answers
with the blocks of the zone it is linked to, and `sourceLayoutId`/`sourceZone` name the end of the link chain. The
service renders them as if they were the page's own blocks, exactly as media's `explayouts/zone.tpl` does.

## Dynamic collections (PR 466)

A block's collection is `manual` (items placed by an editor) or `dynamic` (a query). For `layout(urlAlias:)` a
dynamic collection runs **for that page**, so a list of the page's own children, or a list without the page itself,
gives the same items the PHP page shows. This is what landing and topic pages need.

## Totals for paging: LayoutBlock.totalCount

A paged list (`paged_collections:enabled`) shows its pages and a "Load more" link. It needs the number of items in
all: `totalCount`, "every result of a dynamic collection's query (items holds one page of them, its limit), the items
placed by hand of a manual one; null for a block without a collection".

`fetchLayout()` does not ask for it, so `totalsClient()` adds it to the query and keeps the values by block id:

```ts
export function withBlockTotals(query: string): string {
  return query.replace(/\bcollectionType\b(?! totalCount)/g, 'collectionType totalCount');
}
```

An API that refuses the field (an older kernel, or one node of a cluster during an update) gets the plain query: the
service asks twice, then goes without totals for five minutes (`TOTALS_RETRY_MS`), so a kernel update reaches the pages
without a restart. `blockTotals()` walks the answer (`layout`, `zones`, `blocks`, `children`) and fills the map.

## When a layout sends the page to PHP

`layoutDeclineReason()` in `ssr/src/lib.ts` walks every block at every depth. A page is drawn completely as media
draws it, or not at all:

| Reason | When |
|---|---|
| `block not ported: <definition>` | a definition not in `RENDERED_BLOCKS` |
| `block not ported: <definition>/<view type>` | a view type not listed for that definition |
| `full view not ported` | a `full_view` block on a page whose class has no React full view |
| `empty dynamic collection` | a dynamic collection with no items and no total |
| `paged collection without total` | a paged dynamic collection without `totalCount` |

`RENDERED_BLOCKS` in 0.0.1.5: `tpl_block`, `title`, `rich_text`, `column`, `two_columns`, `full_view`, `button` (all
view types), `list` (`''`, `list`, `grid`, `grid_featured`, `mini`), `gallery` (`sushi_bar`).

## Block links

Button blocks and title blocks with `use_link` may name a node by reference (`exp-remote-location://<remote id>`,
`ezlocation://<node id>`). `resolveBlockLinks()` reads all of them in one query of aliased `node(...) { urlAlias }`
fields and writes the parameter `link:href` as media's `expLayoutsLinkParameter::href()` and `|ezurl` do
([Rich text, links and anchors](rich-text-and-links.md)).

## Try it

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ layout(urlAlias: \"fitness\") { type zones { identifier sourceZone blocks { id definition viewType collectionType totalCount } } } }"}'
```

## See also

- [Load more: paged layout collections](load-more-endpoint.md)
- [The page query](graphql-page-query.md)
- [Porting an Exponential Layouts block](porting-a-block.md)
- [Block reference](block-reference.md)
- [Layouts (kernel reference)](../layouts.md)
