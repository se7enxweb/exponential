# view.resolve (viewResolve) in the SSR service

> Exponential React · developer and operations guide · [All pages](README.md)

The kernel's feature set `view` answers what the site's own design does with an address: content, a redirect, a
module, forbidden or not found, with the location, the template override and the kernel error. This page explains how
the SSR service of `react_media` uses that operation today, what it asks for, and how you can use more of it in your
own components.

## The operation

| | |
|---|---|
| Operation | `view.resolve` (set `view`, version 1) |
| REST | `GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=&query=` |
| GraphQL | `viewResolve(path:, nodeId:, viewMode:, query:)` |
| Policy | public: everybody may call it |
| Cache tag | `exp-routing` on every answer |
| Switch | `rest.ini [ApiOperationSettings] EnabledSetList[]=view` in the siteaccess |

The full answer (`ViewResolution`) has `path`, `kind` (`content`, `redirect`, `module`, `forbidden`, `notFound`),
`status`, `location`, `siteaccess`, `node`, `viewMode`, `override`, `template`, `viewParameters` and `kernelError`.
The kernel's reference describes every field: [View resolve](../view-resolve.md).

## What the service asks

The SSR service asks only when the page query found no node at the address:

```ts
const VIEW_RESOLVE = 'query ReactMediaResolve($path: String!) { viewResolve(path: $path) { kind status kernelError } }';
```

`whyNoContent()` in `ssr/src/data.ts` then decides:

| Answer | What happens |
|---|---|
| `kind: notFound`, `kernelError: 20` | React draws media's 404 page "We couldn't find that page" with status 404 |
| `kind: notFound`, `kernelError: 3` | React draws media's 404 page "This page isn't available" with status 404 |
| anything else (`redirect`, `module`, `forbidden`, `kernelError: 1`, `null`) | declined: `no content at the address (<kind>)`, PHP answers |
| the call fails (set off, an older kernel without `kernelError`) | declined: `no content at the address (view.resolve unavailable)`, PHP answers |

So the set is optional: without it every address without content is answered by PHP media, exactly as before. With
it, the common 404 of a mistyped address is drawn by React too. Details of the error pages:
[Kernel errors and media's error pages](kernel-errors-and-error-pages.md).

## Which siteaccess answers

The client sends `X-Siteaccess: <EXP_SSR_SITEACCESS>` with every request, so the answer is made with the URL aliases,
`override.ini`, design list and `ShowHiddenNodes` of the React siteaccess. Because `react_media` lists `media` right
after itself, `override` and `template` name media's files: the same templates PHP media would render.

```bash
curl -s -H 'X-Siteaccess: react' 'https://www.example.com/api/content/v1/view/resolve?path=/recipes'
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ viewResolve(path: \"/no-such-page\") { kind status kernelError } }"}'
```

## Using more of the answer

The answer names the override block `content/view` picks (`override.block`, e.g. `full_frontpage`) and the template
file. A design copy can map that block straight to a component, so it follows `override.ini` without reading it:

```ts
const r = await client.execute(`query($p: String!) { viewResolve(path: $p) { kind override { block matchFile } viewParameters } }`, { p: '/recipes' });
const component = BY_OVERRIDE[r.data.viewResolve.override?.block ?? ''];   // your own map, e.g. { full_ng_category: Category }
```

`react_media` 0.0.1.5 maps by class (`FULL_VIEWS` keyed by class identifier), which is equivalent for media's
override rules, and uses `viewResolve` for error pages. Mapping by override block is the natural next step when your
design has overrides that match on more than the class (section, node, parent).

## Forbidden content

Since PR 477, `view.resolve` and `seo.resolve` answer `forbidden` (403, `kernelError: 1`) for content the reader may
not read. The SSR service leaves those to PHP: media's access-denied page carries a sign-in form with a passkey
challenge of the visitor's session, which only the kernel can issue.

## Caching

The answer carries `exp-routing`; the API answer cache keeps it like any anonymous answer, and a purge with that tag
(or `ez-all`) drops it. Error pages are kept in the page cache in memory only, never written to disk
([The page cache](page-cache.md)).

## See also

- [Kernel errors and media's error pages](kernel-errors-and-error-pages.md)
- [Switching on GraphQL and the feature sets](enabling-feature-sets.md)
- [The same operations over REST](rest-content-api.md)
- [View resolve (kernel reference)](../view-resolve.md)
- [SEO and routing](../seo-and-routing.md)
