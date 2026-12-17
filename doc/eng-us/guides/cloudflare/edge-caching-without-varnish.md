---
title: Caching Exponential pages at the Cloudflare edge without Varnish
audience: admin, hosting
summary: Letting Cloudflare answer anonymous visitors from its edge with no Varnish at the origin - making the kernel send cacheable headers (the role-aware HTTP cache or HTTPHeaderSettings for anonymous visitors), a Cache Rule that bypasses the session and is_logged_in cookies and the personal paths, edge TTL, ETag and Vary, cache keys and query strings, stale-while-revalidate, Tiered Cache, Cache Reserve, static files, image aliases in var/storage and the ezjscore packer.
keywords: Cloudflare, edge cache, Cache Rules, eligible for cache, bypass cache, cookie, eZSESSID, PHPSESSID, is_logged_in, SessionNameHandler, SessionNamePrefix, Cache-Control, public, max-age, s-maxage, ETag, Vary, Cookie, X-Exp-Cache, httpcache.ini, HttpCacheSettings, ClientStaleWhileRevalidate, ClientStaleIfError, HTTPHeaderSettings, OnlyForAnonymous, cache key, query string, Tiered Cache, Cache Reserve, var/storage, image alias, ezjscore packer, AppendLastModifiedTime, StaticMaxAge, cf-cache-status
type: guide
---
# Caching pages at the edge

[Cloudflare guide](README.md) · Previous: [DNS, proxying and SSL/TLS](dns-proxying-and-tls.md) · Next: [Purging Cloudflare on publish](purging.md)

Cloudflare alone, with the kernel's own HTTP cache at the origin, covers most sites: the edge absorbs anonymous
traffic, and the origin answers misses and signed-in members. This page sets that up. With Varnish as well, read
[Cloudflare in front of Varnish](../varnish/cloudflare-in-front-of-varnish.md).

## Contents

1. [What Cloudflare caches by itself](#what-cloudflare-caches-by-itself)
2. [Step 1: cacheable headers from the kernel](#step-1-cacheable-headers-from-the-kernel)
3. [Step 2: the Cache Rule](#step-2-the-cache-rule)
4. [Edge lifetime, ETag and Vary](#edge-lifetime-etag-and-vary)
5. [Cache keys and query strings](#cache-keys-and-query-strings)
6. [Stale content while the origin works or fails](#stale-content-while-the-origin-works-or-fails)
7. [Tiered Cache and Cache Reserve](#tiered-cache-and-cache-reserve)
8. [Static files, images and packed scripts](#static-files-images-and-packed-scripts)
9. [Checking it](#checking-it)

## What Cloudflare caches by itself

- **Static files** by extension (stylesheets, scripts, images, fonts, documents), by the origin's `Cache-Control`.
- **HTML: never**, until a Cache Rule makes it "Eligible for cache".
- **A response with `private`, `no-store` or `no-cache`** is not stored while the rule uses the origin's headers.

Out of the box the kernel answers pages with `Cache-Control: no-cache, must-revalidate`
(`site.ini [HTTPHeaderSettings]`), so nothing personal can end up at the edge by accident. Caching pages is two
deliberate steps.

## Step 1: cacheable headers from the kernel

Choose one.

**A. The role-aware HTTP cache** (`settings/httpcache.ini`, [The role-aware HTTP cache](../../bc/6.0/httpcache.md)).
It answers anonymous visitors from its store, and every answer to an anonymous visitor without a session carries
`Cache-Control: public, max-age=300` (less when the page expires sooner through `{cache_until()}`), an `ETag` and
`Vary: Accept-Encoding, Cookie`. A request with that `ETag` in `If-None-Match` gets `304 Not Modified`. Signed-in
visitors and visitors with a session get `private, no-store`.

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
CachedSiteAccesses[]
CachedSiteAccesses[]=site
# let the edge serve an expired copy while it refetches, or while the origin fails (0 = not sent)
ClientStaleWhileRevalidate=60
ClientStaleIfError=86400
```

**B. Headers for anonymous visitors only** ([HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md)),
when the HTTP cache stays off. `OnlyForAnonymous=enabled` keeps signed-in users on the no-cache defaults. `s-maxage`
is for shared caches such as Cloudflare; browsers keep `max-age`:

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
CustomHeader=enabled
OnlyForAnonymous=enabled
OnlyForContent=enabled
HeaderList[]
HeaderList[]=Cache-Control
HeaderList[]=Expires
Cache-Control[]
Cache-Control[/]=public, max-age=60, s-maxage=600
Expires[]
Expires[/]=60
```

With either, clear the INI cache and reload PHP (`./console exp:velocity deploy`).

## Step 2: the Cache Rule

Cloudflare does not keep separate copies per cookie (it ignores `Vary: Cookie` for HTML), so the rule itself must keep
personal requests away from the cache. Exponential's cookies:

| Cookie | Set when | Name |
|---|---|---|
| The session | a visitor signs in, puts something in the basket, submits a form that needs a session | `site.ini [Session] SessionNameHandler=default`: PHP's `session.name`, usually `PHPSESSID`; `custom`: `eZSESSID` followed by an md5 of the siteaccess name (`SessionNamePerSiteAccess=enabled`) |
| `is_logged_in` | a user signs in; removed at logout | `is_logged_in` |

Create a Cache Rule for the site's host (Caching > Cache Rules):

- **When incoming requests match** (expression editor):

  ```
  (http.host eq "www.example.com")
  and not http.cookie contains "is_logged_in="
  and not http.cookie contains "eZSESSID"
  and not http.cookie contains "PHPSESSID"
  and not starts_with(http.request.uri.path, "/user/")
  and not starts_with(http.request.uri.path, "/shop/")
  and not starts_with(http.request.uri.path, "/content/edit")
  and not starts_with(http.request.uri.path, "/content/action")
  and not starts_with(http.request.uri.path, "/api/")
  and http.request.method in {"GET" "HEAD"}
  ```

- **Then:** Eligible for cache. **Edge TTL:** "Use cache-control header if present, bypass cache if not".
- A second rule after it with the opposite condition and **Bypass cache** makes the intent visible in the dashboard
  and in `cf-cache-status: BYPASS`.

Add the paths of your own extensions that personalize a page (a basket, a member area, a search with personal
filters). An administration on its own host (`admin.example.com`) gets no caching rule at all; an administration on
a path (`/admin`) goes into the list. If your session cookie has another name (`session.name` in `php.ini`, a
different `SessionNamePrefix`), use that name.

**Do not** set the Edge TTL to "Ignore cache-control header and use this TTL" for HTML: it replaces the kernel's
decisions, including the `private` answers it sends to visitors with a session.

## Edge lifetime, ETag and Vary

- **Lifetime:** with "use cache-control header", Cloudflare keeps a page for `s-maxage`, else `max-age`: 300 seconds
  for answers of the HTTP cache. [Purging](purging.md) drops changed pages sooner, so a longer lifetime with purges
  (way B with a larger `s-maxage`) is safe for content that the purge covers.
- **Browser TTL:** leave Cloudflare's "Browser Cache TTL" at "Respect existing headers", so the browser keeps the
  kernel's `max-age`, not the edge's.
- **ETag:** the kernel answers `If-None-Match` with `304`, so a revalidation from the edge is cheap. Cloudflare may turn
  a strong `ETag` into a weak one when it compresses; the zone setting "Respect strong ETags" keeps it as sent.
- **Vary:** keep `Vary: Accept-Encoding, Cookie` as the kernel sends it: browsers and any other cache need it, even
  though Cloudflare relies on the rule above instead.

## Cache keys and query strings

- Exponential's view parameters are part of the path (`/news/(offset)/10`), so the default cache key (host, path,
  query string) already separates them.
- Tracking parameters (`utm_*`, `fbclid`, `gclid`) make a new key for the same page. Where your plan allows a custom
  cache key, exclude them from the query string. At the origin, the kernel's HTTP cache does not store a page requested
  with a parameter it does not list in `httpcache.ini [HttpCacheSettings] QueryStringParameters[]`, so random query
  strings cannot fill its store.
- Do not add cookies or headers to the cache key to "personalize" the edge: personal pages belong to the origin,
  where the role-aware HTTP cache keeps one copy per set of roles.
- Several siteaccesses on several hosts (one per language) are separate keys by host; several siteaccesses on one host
  by path prefix are separate by path. Nothing to configure.

## Stale content while the origin works or fails

- `ClientStaleWhileRevalidate=<n>` adds `stale-while-revalidate=<n>`: Cloudflare may answer with an expired copy at
  once while it fetches the new one.
- `ClientStaleIfError=<n>` adds `stale-if-error=<n>`: Cloudflare may answer with an expired copy while the origin
  returns errors or cannot be reached.
- Neither is sent with a `private` answer, and neither reaches past a page's own expiry (`{cache_until()}`,
  [Caching time-dependent content](../caching-time-dependent-content.md)).
- Cloudflare's **Always Online** is a separate fallback: [Clusters and reliability](clusters-and-reliability.md#always-online-and-maintenance).

## Tiered Cache and Cache Reserve

- **Tiered Cache** lets edge locations ask a few upper-tier locations instead of the origin. Switch it on: it lowers
  the misses the origin sees after a purge or for rarely read pages. Nothing changes on the Exponential side; purges
  reach every tier.
- **Cache Reserve** keeps long-lived objects (images, documents, packed files) in persistent storage behind the edge.
  It suits `var/<site>/storage/` well, because a changed image gets a new URL. Purges reach it as well. Mind the
  extra storage and operation costs of the plan.

## Static files, images and packed scripts

| Path | What | Lifetime |
|---|---|---|
| `/design/*`, `/extension/*/design/*`, `/share/icons/*` | design stylesheets, scripts, images, fonts | what the origin sends: under Velocity one year (`StaticMaxAge=31536000`); under Apache or nginx set it yourself ([CDN (hosting)](../../help/hosting/performance/cdn.md#static-files-at-the-edge)) |
| `/var/<site>/storage/images/*` | image aliases of content images | long: the URL changes when the image is updated |
| `/content/download/*` | uploaded files (`ezbinaryfile`, `ezmedia`) | the kernel answers these itself and checks the read permission; leave them to the origin's headers |
| `/var/<site>/cache/public/*` | packed scripts and stylesheets of the ezjscore packer | long: with `ezjscore.ini [Packer] AppendLastModifiedTime=enabled` (shipped so) a changed file gets a new name |

- Add a Cache Rule for these prefixes with a long Edge TTL if the origin sends short lifetimes for them.
- Never make `/var/<site>/cache/` (other than `public/`), `/var/log/` or `/settings/` reachable; the shipped web server
  rewrite rules already refuse them, and the edge must not undo that.
- With [R2 as the storage backend](storage-and-media.md#r2-as-the-s3-dfs-backend), stored files come from R2 through
  a custom domain and never reach the origin at all.

## Checking it

```bash
# Anonymous: the second request is a HIT at the edge
curl -sI https://www.example.com/ | grep -i -E '^(cache-control|cf-cache-status|x-exp-cache|age|etag)'
curl -sI https://www.example.com/ | grep -i cf-cache-status        # HIT

# With a session or the is_logged_in cookie: never from the edge
curl -sI -H 'Cookie: is_logged_in=true' https://www.example.com/ | grep -i -E '^(cache-control|cf-cache-status)'
# cache-control: private, no-store         cf-cache-status: BYPASS (or DYNAMIC)
```

Then sign in with a browser and open a few pages: they must show your user menu, every time. A page that shows the
anonymous menu to a signed-in user means a cookie or a path is missing from the rule.

## Related pages

- [The HTTP cache layers](../varnish/http-cache-overview.md)
- [Grace and stale content](../varnish/grace-and-stale-content.md)
- [The role-aware HTTP cache](../../bc/6.0/httpcache.md)
- [HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md)
- [CDN (hosting)](../../help/hosting/performance/cdn.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
