# Reference: API operations and GraphQL fields

> Exponential React · developer and operations guide · [All pages](README.md)

Every operation and root field of the Exponential API contract that the SSR service of `react_media` calls, which
page needs it, the switch it depends on, and its REST twin where there is one. The service talks GraphQL through
`@exponentialcms/client` (`/api/graphql`, header `X-Siteaccess`); the pages drawn for one session use the session end
point `<prefix>/graphql/query` with the visitor's cookie.

## Root fields and operations

| GraphQL | Used by | For | Needs |
|---|---|---|---|
| `node(urlAlias:)` | `loadPage()`, gallery, children and contact form queries (`data.ts`) | the page's node, its class fields, its location | GraphQL on |
| `node(id:)` | menus (`m<id>: node(id: ...)`), topics, node views, block links | menu entries, `ng_topic` pages, the site map and tag cloud node | GraphQL on |
| `node(remoteId:)` | block links that name a remote id | the link's URL alias | GraphQL on |
| `content(remoteId:)` | `chromeFields()` | the site information (social links) and the footer links folder | GraphQL on |
| layout of a location (`fetchLayout()` of `@exponentialcms/layouts`, `depth: 3`) | `loadPage()` | zones, blocks, items; the shared header and footer through zone linking | `expGraphQLLayoutsExtension` |
| `LayoutBlock.totalCount` | `withBlockTotals()`, `blockTotals()` (`lib.ts`) | pages of paged collections, the Load more link | a kernel with the field; refused fields are retried after five minutes |
| `viewResolve(path:) { kind status kernelError }` | `whyNoContent()` (`data.ts`) | media's error page for an address without content | set `view` |
| `searchPage(path:)` | `module/search.ts` | the search page: engine, text, total, sort, filters, chips, spellcheck, class groups, hits | set `search` |
| `tagCloud(locationId:, sortBy: KEYWORD, limit:)` | the tag cloud node view | tags with `count`, `fontSize`, `keyword`, `url` | `expGraphQLTagsExtension` |
| `tags` fields of a class (`... { tags { keyword url } }`) | full views | the tags of an article or recipe | `expGraphQLTagsExtension` |
| `Content.formFields(all: true)` | the contact form (`ng_contact_form`) | `identifier attributeId name datatype required collector rows value checked` | a kernel with `formFields` |
| `accountForms { login { passkeyOptions rememberMe canRegister socialLogin } }` | `user/login` | a passkey challenge issued into the visitor's session | session end point, `expGraphQLAccountFormsExtension` |
| `accountForms { profile { ... } }` | `user/edit`, the header of signed-in visitors on basket and wish list | the account, its form token and menus | session end point |
| `accountForms { register { ... } }` | `user/register` | the session's draft account | session end point |
| `commerceBasketGet` | `shop/basket`, `shop/cart` | the session's basket | session end point, set `commerce` |
| `commerceWishlistGet` | `shop/wishlist` | the signed-in user's wish list | session end point, set `commerce` |

## The REST twins

| Operation | REST | GraphQL |
|---|---|---|
| `view.resolve` | `GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=&query=` | `viewResolve` |
| `search.page` | `GET /api/content/v1/search/page?path=` | `searchPage` |

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/no-such-page'
# {"path":"/no-such-page","kind":"notFound","status":404,...,"kernelError":20}
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/search/page?path=/(text)/smoothie'
```

## view.resolve: what the service reads

| Field | Values | The service does |
|---|---|---|
| `kind` | `content`, `redirect`, `module`, `forbidden`, `notFound` | only `notFound` can become a React error page |
| `status` | 200, 301 ... 308, 403, 404 | the error page's status |
| `kernelError` | `20` module not found, `3` not available, `1` access denied, `null` | 20 and 3: media's error page; 1 and `null`: PHP |

## The session end point

`POST <siteUrl><prefix>/graphql/query` with `Content-Type: application/json`, the visitor's `Cookie`, `X-Exp-Self`
when the shield key exists, `redirect: manual` and the API timeout. The kernel answers `accountForms` only there, never
on `/api/graphql`, and with `Cache-Control: private, no-store`. A status other than 200 declines the page
(`session end point <status>`).

## Writes

The service writes nothing. In the browser, the inline editor of signed-in users sends GraphQL mutations through
`@exponentialcms/write` to `<prefix>/graphql/query` with the session cookie and `X-CSRF-Token`.

## See also

- [View resolve](../view-resolve.md)
- [Search](../search.md)
- [Accounts](../accounts.md)
- [Layouts](../layouts.md)
- [GraphQL API reference](../graphql-reference.md)
- [Reference: INI settings](reference-ini-settings.md)
