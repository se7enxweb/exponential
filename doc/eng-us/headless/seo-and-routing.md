# SEO and routing

**What this is.** The feature set `seo` ([Feature sets](feature-sets.md)) lets a front end route every address exactly
as the site does, and gives it what search engines need: the address of a page in each language (`hreflang`) and the
pages of a subtree for a sitemap, through the API contract. Editors get the list of redirects of old addresses.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `seo.resolve` | `GET /api/content/v1/seo/resolve?path=&query=` | `seoResolve` | everybody | `kind` content, redirect, module, forbidden or notFound; `status`; `location` of a redirect; node, content, class and `canonical` of content |
| `seo.alternates` | `GET /api/content/v1/seo/alternates/{nodeId}` | `seoAlternates` | who may read the location | the address in each language the content is translated into |
| `seo.sitemap` | `GET /api/content/v1/seo/sitemap[?subtree=&classes=&limit=&offset=]` | `seoSitemap` | everybody (what the requester may read) | visible main locations, address, class, last change, depth; paged |
| `seo.redirects` | `GET /api/content/v1/seo/redirects` | `seoRedirects` | `content/urltranslator`, never public | the redirects of old addresses (`exp_url_redirect`) |

The content API's `GET /api/content/v1/resolve` (the content at an alias) stays; `seo.resolve` adds redirects,
wildcards, system addresses and not found.

**Off by default.** Switch it on per siteaccess:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=seo
```

## Routing a front end

```bash
curl -s 'https://www.example.com/api/content/v1/seo/resolve?path=/Fitness/7-Keystone-Habits'
```

```json
{"path":"/Fitness/7-Keystone-Habits","kind":"redirect","status":301,"location":"/fitness/7-keystone-habits",
 "nodeId":null,"contentId":null,"classIdentifier":null,"canonical":null}
```

The answer follows the order of a web request:

1. **Redirects of old addresses** (`exp_url_redirect`, Setup > URL redirects; also with a query: `query=id=12` for
   `/index.php?id=12`): `kind: redirect` with its status (301, 302, 303, 307, 308) and target (a node's current address,
   a path, or a full URL).
2. **URL aliases**: a moved alias, an alias that redirects, or a different letter case answers `redirect` 301 to the
   current address; a found alias answers `content`.
3. **Wildcards**: a redirecting wildcard answers `redirect` 301; a forwarding one is followed.
4. **System addresses**: `content/view/full/101` is `content`; the address of another module (`user/login`) is
   `module` (the site serves it; a front end usually links to the site for it).
5. Content the requester may not read is `forbidden` 403, without its node, content or class, as the site answers it
   (403 and its sign-in page).
6. Anything else, and content whose class the contract does not show, is `notFound` 404, so a front end never learns
   of hidden content.

`kernelError` names the kernel error the site shows for a `forbidden` or `notFound` answer: `1` access denied, `3` no
such location, `20` nothing at the address (module not found); `null` otherwise. A front end draws the site's own error
page with it (doc/eng-us/headless/view-resolve.md).

```ts
const r = await api.seoResolve({ path: url.pathname });
if (r.kind === 'redirect') return Response.redirect(new URL(r.location!, url), r.status);
if (r.kind === 'forbidden') return signIn(403);
if (r.kind === 'notFound') return notFound();
if (r.kind === 'content') return renderNode(r.nodeId!, { canonical: r.canonical });
```

## hreflang and sitemaps

```bash
curl -s https://www.example.com/api/content/v1/seo/alternates/101
curl -s 'https://www.example.com/api/content/v1/seo/sitemap?limit=500&offset=0'
```

- `alternates` gives the path of the location's URL alias in each translation, inside the siteaccess (the
  siteaccess's `PathPrefix` left out). Which host or siteaccess serves a language is the front end's mapping.
- `sitemap` lists the subtree node (default: the root node of the siteaccess) and its visible descendants, main
  locations only, of the classes the contract shows the requester (or `classes=`), sorted by path, with `modified`
  for `<lastmod>`. Page with `limit` (up to 1000) and `offset`; `total` counts them all.

## Permissions

| Operation | Policy | Public request |
|---|---|---|
| `seo.resolve`, `seo.sitemap` | public; content by `content/read` and the classes the contract shows | yes |
| `seo.alternates` | public; 404 unless the location is readable and its class shown | yes |
| `seo.redirects` | `content/urltranslator` | never (internal) |

## Errors

| HTTP | `code` | When |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | `redirects` without `content/urltranslator` |
| 404 | `not_found` | `alternates`, `sitemap`: no such location for the requester; or the set is off |

`seo.resolve` itself answers 200 with `kind: notFound` and `status: 404`: the route's own answer is data.

## Next in this set

Meta data (title, description, robots, canonical, Open Graph, JSON-LD) from xrowmetadata ships with an xrowmetadata
release. Redirecting URL wildcards are written through the set `urlaliases` ([URL aliases and wildcards](url-aliases.md));
writing the redirects of `exp_url_redirect` and alias change events follow.

## Tests

`tests/tests/kernel/classes/api/expApiSeoOperationsTest.php`: descriptors, redirects only for `content/urltranslator`
and never public, path normalization, the path prefix, system addresses, answers fitting their schemas.

## Related pages

- [Feature sets: operations on the contract](feature-sets.md)
- [The content REST API and the contract](rest-and-openapi.md)
