# The same operations over REST (/api/content/v1)

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service of `react_media` speaks GraphQL, because one query can collect a node, its menus and its footer links
at once. Every feature-set operation it uses is also a REST route of the content API at `/api/content/v1`, with the
same input, the same checks and the same answer. This page maps the service's requests to REST, for debugging with
`curl`, for monitoring, and for front ends of your own that prefer REST.

## The rule

The kernel describes each operation once (an `expApiOperationProvider`); it becomes a REST route, a root field of
GraphQL (the id in camel case: `view.resolve` is `viewResolve`), part of the OpenAPI document and of the SDL. So the
answers are identical on both transports ([Feature sets](../feature-sets.md)).

## The map

| What the service needs | GraphQL | REST |
|---|---|---|
| Why an address has no content | `viewResolve(path:) { kind status kernelError }` | `GET /api/content/v1/view/resolve?path=/no-such-page` |
| Routing as the site does (redirects, aliases, wildcards) | `seoResolve(path:)` | `GET /api/content/v1/seo/resolve?path=&query=` |
| The search page | `searchPage(path:)` | `GET /api/content/v1/search/page?path=/(text)/easter` |
| Type-ahead | `searchSuggest(q:)` | `GET /api/content/v1/search/suggest?q=fitn&limit=6` |
| The content at an alias | `node(urlAlias:)` | `GET /api/content/v1/resolve?urlAlias=/recipes` |
| One content | `content(id:)` / `content(remoteId:)` | `GET /api/content/v1/content/{contentId}`, `.../content/remote/{remoteId}` |
| A location and its children | `node(id:) { children }` | `GET /api/content/v1/locations/{locationId}`, `.../locations/{locationId}/children` |
| The list of operations switched on | `operationsList` | `GET /api/content/v1/operations` |

Layouts (`layout(urlAlias:)`), the account forms (`accountForms`) and `Content.formFields` are GraphQL fields of
kernel schema extensions, without a REST route.

## The siteaccess

Every request runs in one siteaccess: the one its host or path matches, or the one the header `X-Siteaccess` names.
Send the React siteaccess's name to get its aliases, overrides and settings:

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/recipes'
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/search/page?path=/(text)/recipe/(offset)/10'
```

An answer of `view.resolve` for content:

```json
{"path":"/recipes","kind":"content","status":200,"location":null,"siteaccess":"react",
 "node":{"id":130,"classIdentifier":"ng_category","urlAlias":"/recipes", "...": "..."},
 "viewMode":"full","override":{"block":"full_ng_category","...":"..."},"template":{"...":"..."},
 "viewParameters":{},"kernelError":null}
```

(Ids for illustration.)

## Switching on

The content API follows GraphQL by default:

```ini
# settings/rest.ini
[ContentApiSettings]
Enabled=graphql          # on wherever the GraphQL API is on; enabled or disabled set it on its own
```

The feature sets are off until named, per siteaccess:

```ini
# settings/siteaccess/react/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=view
EnabledSetList[]=search
```

`GET /api/content/v1/operations` lists what a request may call; it is there as soon as one set is on.

## Caching and conditional requests

Anonymous answers carry `Cache-Control: public, max-age=60` (`[ContentApiSettings] AnonymousMaxAge`), an `ETag`
(`If-None-Match` answers 304) and the kernel's cache tags. The SSR service's own answer cache keys on the GraphQL
request, so REST calls you send by hand never disturb it.

## Errors

A REST error is a problem document (`application/problem+json`) with `status`, `title` and a code such as
`invalid` (422, e.g. `view.resolve` without `path` or `nodeId`), `bad_request` (400) or `not_found` (404, also for
a set that is off).
In GraphQL the same problem is an entry of `errors`. The SSR service treats both alike: any error leaves the page to
PHP.

## See also

- [The content API the SSR service uses](api-overview.md)
- [Switching on GraphQL and the feature sets](enabling-feature-sets.md)
- [The content REST API and the contract](../rest-and-openapi.md)
- [SEO and routing](../seo-and-routing.md)
- [View resolve](../view-resolve.md)
