# The content API the SSR service uses

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service of `react_media` (extension `sevenx_themes_react` 0.0.1.5) reads everything it draws from the
Exponential API contract: the GraphQL API at `/api/graphql` and, for a few pages, the session end point of the
siteaccess. This page lists every request it sends, which page needs it, and which kernel feature answers it, so you
know what has to be switched on and what to look at when a page comes from PHP instead.

## The client

`makeClient()` in `ssr/src/data.ts` builds one `@exponentialcms/client` for the whole process:

```ts
createClient({ url: config.apiUrl, siteaccess: config.siteaccess, timeoutMs: config.timeoutMs, retry: { attempts: 1 },
  ...(config.apiKey ? { auth: apiKey(config.apiKey) } : {}), fetch: signedFetch(fetch ?? ((i, n) => globalThis.fetch(i, n))) });
```

- `url` is `EXP_SSR_API_URL` (default: the site's origin), `siteaccess` is sent as `X-Siteaccess` on every request.
- `timeoutMs` is `EXP_SSR_API_TIMEOUT_MS` (4000 ms); one attempt, no retries, so a slow API sends the page to PHP.
- `signedFetch()` adds the request shield's own-request signature `X-Exp-Self` when the key file exists.
- With the API answer cache on, `cachingFetch()` of `ssr/src/apicache.ts` sits in front ([API answer cache](api-answer-cache.md)).

## Every request, by page

| Request | Operation name / field | Sent for | Kernel feature |
|---|---|---|---|
| The page query | `ReactMediaPage`: `node(urlAlias:)` with one inline fragment per class, plus the chrome (`siteInfo`, `footerLinks`, the menu nodes) | every content page | GraphQL content API |
| The layout | `ExponentialLayout` of `fetchLayout()` (`@exponentialcms/layouts`), with `totalCount` added per block | every content page, in parallel with the page query | GraphQL layouts extension, dynamic collections (PR 466), `LayoutBlock.totalCount` |
| The topics | an unnamed query of the `ng_topic` children of `homeNodeId` | every page but the front page | GraphQL content API |
| Page extras | `ReactMediaPageExtras`: `teaser_intro`, `sponsored_content_disclosure` | content pages | GraphQL content API (falls back to a smaller question) |
| Children of a category | `ReactMediaChildren` (12 per page, newest first) | `ng_category` with `show_children` | GraphQL content API |
| Gallery images | `ReactMediaGallery` (50 image children by priority) | `ng_gallery` | GraphQL content API |
| Contact form fields | `ReactMediaContactForm`: `formFields(all: true)` | `ng_contact_form` | `Content.formFields` (PR 478) |
| Breadcrumb | one aliased `node(id:)` per ancestor below `homeNodeId` | content pages | GraphQL content API |
| Block links | one aliased `node(remoteId:)` or `node(id:)` per referenced link | pages with button or linked title blocks | GraphQL content API |
| Why there is no content | `ReactMediaResolve`: `viewResolve(path:) { kind status kernelError }` | an address without a node | feature set `view` ([view.resolve in React](view-resolve-in-react.md)) |
| The search page | `ReactMediaSearch`: `searchPage(path:)` plus small field probes per class | `content/search` | feature set `search` ([search.page](search-page-operation.md)) |
| Session pages | `accountForms`, `commerceBasketGet`, `commerceWishlistGet` on `<prefix>/graphql/query` with the visitor's cookie | `user/login`, `user/edit`, `user/register`, basket, wish list | `accountForms` (PR 484), commerce set |

Two requests do not go to GraphQL:

- **media's page head**: `themeAssets()` fetches the PHP page with `X-Exp-SSR: off` to read its stylesheet and head
  script links ([media's page head](media-head.md)).
- **Load more**: in the browser only, after hydration, the link of a paged collection calls the public ezjscore end
  point `<prefix>/ezjscore/call/expajaxloadmore::loadMore` ([Load more](load-more-endpoint.md)).

## How queries are composed

`loadPage()` starts the layout and the topics before it waits for the page query, and declines a page as soon as
the node is known:

```ts
const layoutPromise = fetchLayout(totalsClient(client, totals), { urlAlias: alias }, { items: ITEM_SELECTION, depth: 3 });
const topicsPromise = alias === '' ? Promise.resolve(null) : client.execute<Raw>(TOPICS_QUERY(siteConfig.homeNodeId));
const base = await client.execute<Raw>(pageQuery([...new Set(menuIds)]), { alias, siteInfo: ..., footerLinks: ... });
```

A page of a class without a component is answered by PHP without waiting for the layout. Details:
[The page query](graphql-page-query.md).

## Cache tags

Every GraphQL answer carries the kernel's cache tags (`X-Exponential-Cache-Tags`). `loadPage()` collects them, the
service sends them on the page (`X-Exponential-Cache-Tags`) and uses them to purge both of its caches when the
kernel's webhook reports a change ([Purging with the kernel's webhooks](purging-and-webhooks.md)).

## What must be on

| Setting | Why |
|---|---|
| `./console exp:graphql:enable --siteaccess=<name> --apply` | the GraphQL API (and the content REST API, `[ContentApiSettings] Enabled=graphql`) for the siteaccess |
| `rest.ini [ApiOperationSettings] EnabledSetList[]=view` | error pages drawn by React (shipped in the `react` siteaccess settings) |
| `EnabledSetList[]=search` | the search page drawn by React |
| policy `graphql/query` for Anonymous in the siteaccess | the sign-in page (`accountForms` on the session end point) |

See [Switching on GraphQL and the feature sets](enabling-feature-sets.md).

## See also

- [The page query: loadPage() step by step](graphql-page-query.md)
- [Exponential Layouts through the API](layouts-api.md)
- [The same operations over REST](rest-content-api.md)
- [The session end point](graphql-session-endpoint.md)
- [GraphQL API reference](../graphql-reference.md)
- [Feature sets](../feature-sets.md)
