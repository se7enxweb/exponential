# Load more: paged layout collections

> Exponential React · developer and operations guide · [All pages](README.md)

A list block of Exponential Layouts can be paged (`paged_collections:enabled`): the page shows the first items and a
"Load more" link that appends the next pages. In media this is `ajax-load-more.js`; in `react_media` it is the
component `LoadMore` (`ssr/src/explayouts/LoadMore.tsx`), which asks the same public end point of explayouts and
appends the same markup. This page explains the markup, the end point and the totals it relies on.

## What the server renders

`Paged` in `ssr/src/explayouts/Layout.tsx` wraps a paged block as media's `block/list/list.tpl` and `grid.tpl` do:

```tsx
<div className="ajax-collection">
  {inner}   {/* the items, inside <div className="ajax-container"> unless the block has a row class */}
  <LoadMore totalPages={pages} type={param(block.parameters, 'paged_collections:type')} blockId={String(block.id)}
            nodeId={String(ctx.page.node.locationId)} url={siteHref(ctx.page.prefix, '/ezjscore/call/expajaxloadmore::loadMore')} />
</div>
```

`pages` is `totalPages(block.total, block.items.length)`: the collection's `totalCount` over the size of the first
page, `1` when there is no total. The navigation is media's:

```html
<nav class="ajax-navigation" data-page="1" data-total-pages="3" data-type="load_more">
  <a href="#" class="ajax-load-more" data-page="2" data-block-id="412" data-node-id="144"
     data-url="/react/ezjscore/call/expajaxloadmore::loadMore" rel="nofollow noopener noreferrer">...</a>
</nav>
```

(Values for illustration.) Without JavaScript the link is media's own `href="#"`, as on the PHP page.

## The end point

After hydration a click asks the next page:

```ts
export function loadMoreUrl(endpoint, blockId, page, nodeId): string {
  return `${endpoint || LOAD_MORE_ENDPOINT}::${encodeURIComponent(String(blockId))}::${encodeURIComponent(String(page))}?ContentType=json&node_id=${encodeURIComponent(String(nodeId))}`;
}
```

So the browser requests, for example,
`GET /react/ezjscore/call/expajaxloadmore::loadMore::412::2?ContentType=json&node_id=144`. This is the ezjscore call
`expLayoutsAjaxLoadMoreServer::loadMore` of explayouts, the same public end point media's script asks. The layout API
has no paging of a block's items, so the page of items comes back as media's rendered markup, which is exactly what
the PHP page appends.

## What the component does with the answer

| Step | Code | As in media |
|---|---|---|
| Read the answer | `loadMoreFragment(answer)`: `content` of the JSON; an `error_text` is an error | yes |
| Append | `appendPage(nav, html)`: inside `.ajax-container` (when `loadMoreAppendsInside()`), else before the navigation | yes |
| Tell the page | dispatches `ajax-paging-added` (bubbles) on the collection | yes |
| Move on | `loadMoreNext()`: the next page, or hidden after the last one or an empty answer | yes |
| Guard | `loadMoreAskable()`: block id, node id and a page in range; one request at a time | yes |
| Busy state | class `ajax-loading` and `aria-busy="true"` while loading | yes |

A collection with one page hides its navigation as soon as the component mounts, as media's script does.

## Requirements

- `LayoutBlock.totalCount` in the kernel's GraphQL layouts extension. Without it a paged **dynamic** collection makes
  the page go to PHP (`paged collection without total`).
- The ezjscore end point reachable under the siteaccess prefix and not routed to Node: it is a PHP route, and the
  fronts send only page addresses to the SSR service.
- With the request shield, the end point is a normal visitor `GET` and follows the shield's visitor rules, as on the
  PHP page.

## Checking parity

The parity check for this feature clicks every visible "Load more" link once per round (two rounds) at 375, 768 and
1440 px, light and dark, on the PHP page and on the React page, and compares the item counts of every
`ajax-collection` per round, the live body DOM and the screenshots. Equal counts (for example 6 to 12, 6 to 8, 6 to 9)
on both sides pass.

## See also

- [Exponential Layouts through the API](layouts-api.md)
- [Interactive parts after hydration](interactive-parts.md)
- [Block reference](block-reference.md)
- [Parity: hydration and console checks](parity-hydration-checks.md)
- [Layouts (kernel reference)](../layouts.md)
