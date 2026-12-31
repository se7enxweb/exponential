# Search

**What this is.** The feature set `search` ([Feature sets](feature-sets.md)) gives front ends what a search page and a
search box need, through the API contract, with the search engine of the siteaccess (the kernel's own, or Solr
through ezfind): hits with highlighted names and snippets, filters, sort orders, facets, type-ahead suggestions, and
for editors the phrases people search for; spelling corrections, similar content, and alerts for saved searches.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `search.query` | `GET /api/content/v1/search/query` | `searchQuery` | everybody (hits by read rights) | hits, total, facets (`class`, `section`) |
| `search.page` | `GET /api/content/v1/search/page?path=` | `searchPage` | everybody (hits by read rights) | the site's search page as its template sees it: filter bar, active filters, hits, pager |
| `search.suggest` | `GET /api/content/v1/search/suggest?q=` | `searchSuggest` | everybody | titles of content, then phrases others searched for |
| `search.top` | `GET /api/content/v1/search/top` | `searchTop` | `search/stats`, never public | the phrases searched for most; `zeroHits=true`: those that found nothing |
| `search.spell` | `GET /api/content/v1/search/spell?q=` | `searchSpell` | everybody | the text as the engine's spell checker corrects it (ezfind); a no-op with the kernel's engine |
| `search.similar` | `GET /api/content/v1/search/similar?nodeId=` | `searchSimilar` | everybody (source and hits by read rights) | content like a location |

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
| `sort` | `relevance` (default; with the kernel's engine: matches in the title, then the exact phrase, then the rest by date), `published`, `modified` (newest first), `name` (A to Z) |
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

## search.page

The site's search page (`content/search`, the template `content/front_search_page.tpl`) as data, so a front end
draws the same page: the same engine, sort order, page size, subtree (`[SiteAccessSettings] PathPrefix`) and filters
as the PHP page, from the same code (`fetch( 'content', 'filtered_search' )`).

| Parameter | What |
|---|---|
| `path` | the view parameters of the address after `content/search`: `/(text)/easter/(class)/2,16/(sort)/name_asc/(offset)/10`; empty: the empty search page |

The answer: `requested` (false: the empty page, "Type the words to search for."), `engine`, `text`,
`textShortened`, `failed`, `total`, `offset`, `limit` (hits per page), `sort` (the order in effect: `relevance`
by default; `modified_desc` with the kernel's engine and `site.ini [SearchSettings] DefaultSortOrder=date`) and `sorts` (those the engine offers), `hasFilters`,
`query` (the search as view parameters without the page: the pager's suffix), `chips` (each active filter with the
`query` of the search without it), `spellcheck` ("Did you mean", ezfind), `subtrees` (node ids the request limits
the search to), `classGroups` (the content type filter as the page offers it: not in `[SiteSearchSuggestSettings]
ExcludeClasses`, in `IncludeClasses` when set, with hits or chosen where the engine counts; `count` null with the
kernel's engine) and `hits` (`nodeId`, `contentId`, `name`, `classIdentifier`, `className`, `urlAlias`,
`published`, and `exposed`: the content API serves the class, so its fields can be read there).

```graphql
{ searchPage(path: "/(text)/recipe/(offset)/10") { total offset limit sort sorts query
    classGroups { name classes { id name count selected } } hits { nodeId name urlAlias className exposed } } }
```

The forms of the page post to `content/search` as before; the kernel answers them with a 303 to the view parameters.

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
| `search.page` | public; the hits are what the site's search page lists (`content/read`), also of classes the contract does not show (`exposed: false`: name, address and dates only) | yes |
| `search.query`, `search.suggest` | public; every hit by `content/read` (the engine applies the user's rights), only classes the contract shows the requester | yes, never internal classes (user, user group ...) |
| `search.top` | `search/stats` | never (internal) |
| `search.spell`, `search.similar` | public; `search.similar` reads the location with `content/read`, takes words only from fields the request may be answered, and finds hits by `content/read` | yes |
| `search.saved.*` incl. `alert.get`, `alert.set` | signed in, own saved searches only | never |

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a date that is not one |
| 422 | `invalid` | a parameter outside its schema (with `errors[]`) |
| 422 | `refused` | `search.saved.create` refused the saved search |
| 401 / 403 | `unauthorized` / `forbidden` | `search.top` without `search/stats` |
| 404 | `not_found` | the set is off |
| 404 | `not_found` | `search.similar`: a location that does not exist or that the requester may not read; a saved search that is not the requester's |
| 409 | `alert_limit` | `search.saved.alert.set` with `AlertsPerUser` alerts already on |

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

### Alerts

With alerts switched on, a user asks to be told when a saved search finds something new. The cronjob
`searchalerts.php` (part of the infrequent cron run, `php runcronjobs.php infrequent`; on its own: `php runcronjobs.php searchalerts`) runs each due alert
**as its user**, with that user's read rights and the classes the contract shows that user, and asks only for hits
published after the last notice. New hits become a user notification of the type `search.saved_matched` (the bell,
`notifications.list`, and the channels `usernotification.ini` gives the type) and the event `search.saved.matched`
for that user only. The notice holds the saved search id, the count and up to ten node ids, never text; its title
reads the saved search's name from the user's own bookmark when it is shown.

| Operation | REST | What |
|---|---|---|
| `search.saved.alert.get` | `GET /api/content/v1/search/saved/{id}/alert` | `enabled`, `since` (hits published after it are new), `lastChecked`, `lastNotified` |
| `search.saved.alert.set` | `PUT /api/content/v1/search/saved/{id}/alert` | `{"enabled": true}` switches it on (new hits from now on), `false` off; 409 `alert_limit` with `AlertsPerUser` alerts on |

```ini
# settings/override/rest.ini.append.php (or a siteaccess)
[SearchApiSettings]
SavedSearchAlerts=enabled
# seconds between two runs of one alert (60 to 604800)
AlertInterval=3600
# the most alerts one user can have on (1 to 100)
AlertsPerUser=10
# the most notices one user gets in 24 hours (1 to 100); hits over the rate are told in a later run
AlertNotificationsPerDay=5
```

Off by default: with `SavedSearchAlerts=disabled` the two operations are not offered and the cronjob does nothing.
Removing a saved search removes its alert; the cronjob forgets the alerts of removed or disabled accounts. "New"
means published after the last notice: content that is published with an earlier date (an import) is not told.
`search.saved.matched` is a recipient event: the events feed and the live stream give it to its user, a webhook never.

## search.spell

The engine's own spell checker. With ezfind (Solr) the answer is its collation (`SpellCheck`, ezfind.ini
`[SpellCheck]`); `suggestion` is `null` when the text is fine. The kernel's built-in engine has no spell checker:
the operation is a documented no-op there and answers `"supported": false, "suggestion": null`, so a front end can
call it on every site and show "Did you mean" only where there is one.

```bash
curl -s 'https://www.example.com/api/content/v1/search/spell?q=helthy'
# {"query":"helthy","engine":"kernel","supported":false,"suggestion":null}
```

## search.similar

More like this, through the search the site already has: the telling words of a location (its name counts three
times, then the text fields the request may be answered, the same field rules as everywhere else in the API) are
weighted by how rare they are in the kernel engine's word list, the heaviest `[SearchApiSettings] SimilarTerms`
(default 5) are searched for one by one with the requester's read rights, and a hit scores the weight of every word
that found it. The location itself is never a hit.

| Parameter | What |
|---|---|
| `nodeId` | the location (required); 404 `not_found` when it does not exist or the requester may not read it |
| `classes` | class identifiers; default every class the contract shows the requester |
| `sameClass` | `true`: only content of the location's class |
| `limit` | 1 to 20 (default 5) |

```graphql
{ searchSimilar(nodeId: 82, limit: 3) { terms hits { nodeId name urlAlias snippet } } }
```

```ts
import { searchSimilar } from '@exponentialcms/api/search';
const { terms, hits } = await searchSimilar(client, { nodeId: 82, limit: 3 });
```

## Next in this set

Semantic and hybrid search (with the embeddings of the Intelligence set) follow in a later change.

## Tests

`tests/tests/kernel/classes/api/expApiSearchOperationsTest.php`: descriptors, who sees which operation, the engine
parameters (kernel and Solr sort), highlights that escape HTML, snippets, facet counts, suggestions.
`expApiSearchMoreTest.php`: spelling (the engine's or a no-op), the words of similar content and their weights, the
alert settings, records, interval and per-user rate, what a run tells, alerts only when switched on, the recipient
event.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
