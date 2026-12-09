# search.page (searchPage): the site's search page from the API

> Exponential React · developer and operations guide · [All pages](README.md)

The search page is one of the richest pages of the media design: a filter bar of content types, sort orders, active
filters as chips, "Did you mean", a pager and the hits. The kernel's operation `search.page` (PR 479, refined in PR 486)
answers that page exactly as the template `content/search.tpl` sees it, from the same engine and settings. This page
describes the operation and how the SSR service of `react_media` builds the React search page from it.

## The operation

| | |
|---|---|
| Operation | `search.page` (feature set `search`) |
| REST | `GET /api/content/v1/search/page?path=` |
| GraphQL | `searchPage(path:)` |
| Input | `path`: the view parameters after `content/search`, e.g. `/(text)/easter/(class)/2,16/(offset)/10`; empty for the empty search page |
| Policy | public; hits by the reader's `content/read` |
| Switch | `rest.ini [ApiOperationSettings] EnabledSetList[]=search` in the siteaccess |

## The answer (SearchPage)

| Field | Meaning |
|---|---|
| `requested` | a search was asked for (false: the empty page) |
| `engine` | `kernel` (the built-in engine) or `ezfind` |
| `text`, `textShortened` | the search text and whether it was cut |
| `failed` | the engine could not run the search |
| `total`, `offset`, `limit` | hits in all, the page's start, hits per page |
| `sort`, `sorts` | the order in effect (`name_asc`, `modified_desc` ...) and those the engine offers, in the order of the filter bar |
| `hasFilters`, `query` | filters are active; the search as view parameters without the page (the pager's suffix) |
| `chips` | the active filters, each `{ type label query }` linking to the search without it |
| `spellcheck` | "Did you mean" as `{ type label query }` (ezfind), else null |
| `subtrees` | node ids the request limits the search to |
| `classGroups` | `{ id name classes { id identifier name count selected } }`, the content type filter; `count` null with the kernel engine |
| `hits` | `{ nodeId contentId name classIdentifier className urlAlias published exposed }` |

## The query the service sends

`ssr/src/module/search.ts`:

```graphql
query ReactMediaSearch($path: String!) {
  searchPage(path: $path) {
    requested engine text textShortened failed total offset limit sort sorts hasFilters query
    chips { type label query } spellcheck { type label query } subtrees
    classGroups { id name classes { id identifier name count selected } }
    hits { nodeId contentId name classIdentifier className urlAlias published exposed }
  }
}
```

`$path` comes from the request: `searchViewPath()` in `ssr/src/lib.ts` writes the view parameters in the order of
the address, keeping the kernel's escapes (`~20`) and writing a `/` inside a value as `~2F`.

## Learning the fields of each class

media's search view shows, per hit, an intro or body text, an image and a date. Which of these fields a class has is
not public (the schema is for signed-in requests), so the service learns it the first time a class appears among the
hits, with one small query per field:

```ts
await client.execute(`{ node(id: ${nodeId}) { ... on ${typeName} { ${field} ${SELECTION[shape]} } } }`);
```

The fields tried are `teaser_intro`, `full_intro`, `body` (rich text) and `teaser_image`, `image`. An answer
`Cannot query field "<field>"` means the class does not have it. The result is kept for the life of the process
(a failed attempt is tried again next time). Then one query reads the fields of all hits at once.

## When the page goes to PHP

`SearchDeclined` leaves the page to PHP media:

| Reason | Why |
|---|---|
| `no search.page` | the set is off, or the kernel predates the operation |
| `a hit of a class the content API does not serve` | a hit with `exposed: false`; its fields cannot be read |
| `fields of <class> unknown` | the probing failed for a class |
| `a hit could not be read` | the field query lost a hit |
| `vimeo or dailymotion video` | media draws such a hit with a thumbnail fetched from the provider |

A visitor with a session cookie also gets PHP: the hits follow the visitor's read rights.

## Caching

Search pages have a cache of their own (`searchCache` in `ssr/src/server.ts`): in memory only, at most 200 searches,
fresh for `EXP_SSR_CACHE_TTL`, emptied by every purge, never written to disk and never warmed. A query string on the
search address is ignored, as media ignores it (an old `?SearchText=` link opens the empty search page).

## Try it

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/search/page?path=/(text)/recipe'
curl -sI 'https://www.example.com/react/content/search/(text)/recipe' | grep -i '^x-exp'
```

## See also

- [The search page in React](search-page.md)
- [Switching on GraphQL and the feature sets](enabling-feature-sets.md)
- [Module pages and node views](module-pages.md)
- [Search (kernel reference)](../search.md)
