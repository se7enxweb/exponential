# Search

**What this is.** The feature set `search` ([Feature sets](feature-sets.md)) gives front ends what a search page and a
search box need, through the API contract, with the search engine of the siteaccess (the kernel's own, or Solr
through ezfind): hits with highlighted names and snippets, filters, sort orders, facets, type-ahead suggestions, and
for editors the phrases people search for.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `search.query` | `GET /api/content/v1/search/query` | `searchQuery` | everybody (hits by read rights) | hits, total, facets (`class`, `section`) |
| `search.suggest` | `GET /api/content/v1/search/suggest?q=` | `searchSuggest` | everybody | titles of content, then phrases others searched for |
| `search.top` | `GET /api/content/v1/search/top` | `searchTop` | `search/stats`, never public | the phrases searched for most; `zeroHits=true`: those that found nothing |

The content API's own `GET /api/content/v1/search` (typed content items) stays as it is; `search.query` answers hits
made for a result list.

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=search
```

## search.query

| Parameter | What |
|---|---|
| `q` | the text (up to 500 characters); the engine's syntax applies (`"phrase"`, `word*` where wildcards are on) |
| `classes` | class identifiers, comma-separated (`classes=article,blog_post`); default: every class the contract shows the requester |
| `subtree`, `sections` | node ids, section ids, comma-separated |
| `publishedAfter`, `publishedBefore` | ISO 8601 date or time; 400 `bad_request` for anything else |
| `language` | `ger-DE` ... |
| `sort` | `relevance` (default), `published`, `modified` (newest first), `name` (A to Z) |
| `facets` | `class`, `section`, comma-separated |
| `limit`, `offset` | 1 to 100 (default 10); 0 to 10000 |

```bash
curl -s 'https://www.example.com/api/content/v1/search/query?q=fit&limit=1&facets=class,section'
```

```json
{"query":"fit","total":13,"offset":0,"limit":1,"engine":"kernel",
 "hits":[{"nodeId":290,"contentId":288,"remoteId":"media-o-1160","name":"News test","classIdentifier":"ng_news",
          "sectionId":1,"urlAlias":"showcase/news-test","published":"2018-07-22T23:17:21+00:00",
          "modified":"2023-01-27T21:21:18+00:00","highlight":"News test",
          "snippet":"Produced by <mark>Fit</mark>&amp;Healthy with Acme"}],
 "facets":[{"field":"class","values":[{"value":"ng_article","name":"NG Article","count":5}]},
           {"field":"section","values":[{"value":"1","name":"Standard","count":10}]}],
 "facetsExact":true}
```

```graphql
{ searchQuery(q: "fit", limit: 10, sort: published, facets: [class]) {
    total hits { name highlight snippet urlAlias } facets { field values { value name count } } } }
```

- `highlight` and `snippet` are **HTML**: the text is escaped and only `<mark>` is added, so they can be inserted as
  HTML. `snippet` is a passage of up to 200 characters of the first text field (string, text, rich text) that holds a
  word searched for, or null.
- **Facets.** With ezfind the engine counts all hits. The kernel's engine has no facets: the set counts the first
  `rest.ini [SearchApiSettings] FacetScanLimit` hits (200) and says `facetsExact: false` when there were more.
- **An empty `q`** lists what the filters allow where the engine allows empty searches (ezfind); the kernel's engine
  answers no hits.
- The first page of a search with text is written to the search statistics when `site.ini [SearchSettings]
  LogSearchStats=enabled`, as the search page does.

## search.suggest

```bash
curl -s 'https://www.example.com/api/content/v1/search/suggest?q=fitn&limit=6'
```

```json
{"query":"fitn","items":[{"text":"fitness","kind":"phrase","nodeId":null,"urlAlias":null,"classIdentifier":null}]}
```

Content first (`kind: content`, its node and URL alias; with `site.ini [SearchSettings] EnableWildcard=true` the last
word is completed, so "fitn" finds "fitness"), then phrases from the search statistics that start like the text and
found something (`kind: phrase`), without repeating a title. At least 2 characters for content.

## search.top

```bash
curl -s -H 'Authorization: Bearer expk_...' 'https://www.example.com/api/content/v1/search/top?zeroHits=true&limit=20'
```

`{"items":[{"phrase":"zzqqxx","count":1,"averageHits":0}]}`: what people look for and do not find is the content to
write next. Needs the new policy function `search/stats` (an administrator has it through `search/*`).

## Permissions

| Operation | Policy | Public request (anonymous, public read key) |
|---|---|---|
| `search.query`, `search.suggest` | public; every hit by `content/read` (the engine applies the user's rights), only classes the contract shows the requester | yes, never internal classes (user, user group ...) |
| `search.top` | `search/stats` | never (internal) |

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a date that is not one; a parameter outside its schema (with `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | `search.top` without `search/stats` |
| 404 | `not_found` | the set is off |

## Cache

Answers of `search.query` carry the cache tag `exp-search`; anonymous answers are cacheable for
`[ContentApiSettings] AnonymousMaxAge` seconds.

## Saved searches

A signed-in user keeps searches (text, section, subtree) under a name. They are the bookmarks of `content/search` the
administration keeps (the bookmark kind `search`, bookmark.ini `[BookmarkTypeSettings] TypeList[]=search`), so a search
saved in one is in the other. Offered where the table of system page bookmarks exists.

| Operation | REST | What |
|---|---|---|
| `search.saved.list` | `GET /api/content/v1/search/saved` | the requester's saved searches: `id`, `name`, `q`, `sectionId`, `subtreeId`, `folderId` |
| `search.saved.create` | `POST /api/content/v1/search/saved` | `q` (required), `name`, `sectionId`, `subtreeId`, `folderId`; the same search again keeps one entry and takes the new name |
| `search.saved.delete` | `DELETE /api/content/v1/search/saved/{id}` | removes one |
| `search.saved.run` | `GET /api/content/v1/search/saved/{id}/run?limit=&offset=` | the hits, as `search.query` answers them |

Signed-in users only, their own searches only (another user's answers 404). Creating and removing need only the key
scope `read`: they change only the requester's bookmarks.

## Next in this set

Spelling suggestions, similar content, alerts for saved searches, and semantic and hybrid search (with the
embeddings of the Intelligence set) follow in later changes.

## Tests

`tests/tests/kernel/classes/api/expApiSearchOperationsTest.php`: descriptors, who sees which operation, the engine
parameters (kernel and Solr sort), highlights that escape HTML, snippets, facet counts, suggestions.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
