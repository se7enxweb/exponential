# The search page in React

> Exponential React · developer and operations guide · [All pages](README.md)

`content/search` is the one module page whose address carries view parameters
(`/content/search/(text)/easter/(offset)/10`). `react_media` draws it from the kernel's `search.page` operation
(GraphQL `searchPage`), which answers the page as media's template sees it: same engine, sort order, page size,
subtree, filter bar, active filters, "Did you mean" and pager numbers, from the same kernel code. This page covers the
React side; the operation itself is described in [search.page (searchPage)](search-page-operation.md).

## Switching it on

- the siteaccess lists the set: `rest.ini [ApiOperationSettings] EnabledSetList[]=search`;
- `site.config.json` lists the page: `"enabledModules": [..., "content/search"]`.

## From the address to the page

1. `parseRequestPath()` splits the address; `takesViewParameters('content/search')` is true, so view parameters are
   allowed here (anywhere else they decline the page).
2. `searchViewPath()` writes them back in order, as the kernel hands them to `content/search`:
   `/(text)/easter/(offset)/10`. A `/` inside a value becomes `~2F`, as `expViewParameters::escape()` writes it.
3. A query string is ignored here, as media ignores it (an old `?SearchText=` link opens the empty search page).
4. `loadSearch()` in `module/search.ts` asks `searchPage(path:)`, then the fields media shows for each hit.
5. `module/Search.tsx` and `module/Navigator.tsx` draw `content/search.tpl`, `content/views/search.tpl` and
   media's Google-style navigator.

## Learning a class's fields

Which fields a class has is not public (the schema is for signed-in requests). The service learns it the first time
a class appears among the hits: one `__typename` query, then one small query per field it might show
(`teaser_intro`, `full_intro`, `body`, `teaser_image`, `image`, `publish_date`). A field the API refuses with
`Cannot query field` is absent. The answer is kept for the life of the process; a failed attempt is tried again
next time.

The short text of a hit follows `content/views/search.tpl`: the first of `teaser_intro`, `full_intro`, `body` that is
not empty, tags stripped, shortened to 210 characters by `shorten()`.

## When PHP draws the search page

`SearchDeclined` leaves the page to PHP with its reason:

| Reason | When |
|---|---|
| `no search.page` | the set is not switched on, or the kernel does not have the operation |
| `a hit of a class the content API does not serve` | a hit with `exposed: false` |
| `fields of <class> unknown` | a class's fields could not be learned |
| `a hit could not be read` | a hit's fields could not be fetched |
| `vimeo or dailymotion video` | media would fetch a thumbnail from that service |

A visitor with a session also gets PHP, because the hits follow the visitor's read rights.

## Its own cache

Search pages are one per search, so they have a cache of their own in `server.ts`: in memory only, 200 searches
(`SEARCH_MAX`), fresh for `EXP_SSR_CACHE_TTL`, emptied by every purge, never written to disk, never warmed, never
rendered in the background. After the fresh time, the next visitor waits for a new render, as media's search page is
never cached either.

## Comparing it

Compare the empty page, a search with hits, a later page (`(offset)/10`), a filtered search (`(class)/...`), a
misspelled word ("Did you mean") and a search without hits. Post the header's search form on both sides: both land on
the same address.

## See also

- [search.page (searchPage)](search-page-operation.md)
- [Module pages and node views](module-pages.md)
- [Forms post to the kernel](forms-post-to-kernel.md)
- [Search (kernel API)](../search.md)
