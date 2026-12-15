---
title: httpcache.ini settings behind Varnish
audience: admin, hosting, developer
summary: Every setting of settings/httpcache.ini [HttpCacheSettings] and the value it should have when Varnish sits in front - Enabled, CachedSiteAccesses, Scope, MaxAge, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, TagHeader, APCu, MaxBodySize, SharedStateDir, SharedStateCacheTime, QueryStringParameters, ContentChangePurges - plus the site.ini settings Varnish depends on.
keywords: httpcache.ini, HttpCacheSettings, Enabled, CachedSiteAccesses, Scope, all, anonymous, MaxAge, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, TagHeader, ProxyHeaders, APCu, MaxBodySize, SharedStateDir, SharedStateCacheTime, QueryStringParameters, ContentChangePurges, HTTPHeaderSettings, CustomHeader, OnlyForAnonymous, TrustedProxies, ClientIpByCustomHTTPHeader, SessionNameHandler, SessionNamePrefix, SessionNamePerSiteAccess
type: guide
---
# httpcache.ini settings behind Varnish

[Varnish guide](README.md) · Previous: [The VCL explained](the-vcl-explained.md) · Next: [exp_proxy_purge settings](exp-proxy-purge-settings.md)

Put your values in `settings/override/httpcache.ini.append.php`, never in `settings/httpcache.ini`. After a change:
`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`.

## Contents

1. [The settings](#the-settings)
2. [ContentChangePurges](#contentchangepurges)
3. [Scope](#scope)
4. [Settings in site.ini that Varnish depends on](#settings-in-siteini-that-varnish-depends-on)
5. [Without the HTTP cache](#without-the-http-cache)
6. [A complete example](#a-complete-example)

## The settings

Block `[HttpCacheSettings]`:

| Setting | Default | Behind Varnish |
|---|---|---|
| `Enabled` | `disabled` | `enabled`. Without it there are no tags and anonymous pages go out `no-cache`. |
| `CachedSiteAccesses[]` | `site` | The public siteaccesses Varnish caches. Matched by host, by URI (`element`, `map`) or `host_uri`. |
| `Scope` | `all` | `all` keeps signed-in members fast in the kernel; `anonymous` for sites with personal headers ([below](#scope)). Varnish caches anonymous visitors either way. |
| `MaxAge` | `3600` | The kernel's own lifetime of a page. Varnish's lifetime comes from the answer's `max-age` (300 seconds). |
| `StaleWhileRevalidate` | `60` | The kernel's own stale window. The reference VCL uses the same 60 seconds (`req.grace`). |
| `ClientStaleWhileRevalidate` | `0` | Adds `stale-while-revalidate=<n>` to public answers. Varnish 7 takes it as the object's grace; the reference VCL sets its own grace, so leave `0` unless a CDN in front should use it. |
| `ClientStaleIfError` | `0` | Adds `stale-if-error=<n>`. For a CDN in front; Varnish's grace already covers a sick backend. |
| `TagHeader` | `disabled` | `xkey`. `Surrogate-Key` or `Cache-Tag` only when something else must read them ([TagHeader and xkey](tag-header-and-xkey.md)). |
| `APCu` | `enabled` | Keep. |
| `MaxBodySize` | `2097152` | Keep; larger pages are not stored by the kernel (Varnish still stores them when the answer says so). |
| `SharedStateDir` | empty | Several web servers: see [Several Varnish servers and clusters](several-servers-and-clusters.md). |
| `SharedStateCacheTime` | `2` | Keep. |
| `QueryStringParameters[]` | none | Parameters a cached page may carry. A page with any other parameter is not stored by the kernel and goes out `no-cache`, so Varnish does not store it either. |
| `ContentChangePurges` | `all` | `all` or `tags` ([below](#contentchangepurges)); `exp_proxy_purge` follows it with `ChangePurges=inherit`. |

The commented note at the end of `settings/httpcache.ini` describes module views that may keep a page for one user's
session (`ezpHttpCacheListener::noteModuleView()`); such answers are private and never reach Varnish's store.

## ContentChangePurges

- `all`: every change purges every page, in the kernel and (with `exp_proxy_purge`) in Varnish, by the tag `ez-all`.
  Safe whatever the templates do. On a site that publishes every few seconds, Varnish's hit rate drops accordingly.
- `tags`: only pages tagged with the changed objects, their nodes and parents, and pages with query listings (`dq`).
  Use it when your templates fetch content through `fetch()` and layout blocks, which tag the page; operators that read
  content some other way are not tagged. Changes made in the layout editor always purge every page.

## Scope

- `all` (default): the kernel stores pages for every permission context. Varnish never sees signed-in pages
  either way; the kernel answers them from its store.
- `anonymous`: a signed-in visitor is never answered from the kernel's store, and pages rendered for one go out with
  `Cache-Control: private, no-store`. Choose it when pages show the member's own data. Varnish behaves the same.

## Settings in site.ini that Varnish depends on

| Setting | Why |
|---|---|
| `[Session] SessionNameHandler`, `SessionNamePrefix`, `SessionNamePerSiteAccess` | The name of the session cookie the VCL looks for: `custom` gives `eZSESSID` plus a digest per siteaccess; `default` gives PHP's `session.name` (`PHPSESSID`). |
| `[HTTPHeaderSettings] TrustedProxies[]` | Varnish (or the TLS terminator) must be trusted for `X-Forwarded-For` and `X-Forwarded-Proto`. Loopback is trusted by default. |
| `[HTTPHeaderSettings] ClientIpByCustomHTTPHeader` | `X-Forwarded-For` under PHP-FPM, so the visitor's address is used (sign-in lockout, logs, audit). |

## Without the HTTP cache

When the kernel's HTTP cache must stay off, Varnish can still keep anonymous pages for a fixed time with the
older page headers (no tags, purges by URL only):

```ini
# settings/override/site.ini.append.php
[HTTPHeaderSettings]
CustomHeader=enabled
OnlyForAnonymous=enabled
OnlyForContent=enabled
HeaderList[]
HeaderList[]=Cache-Control
Cache-Control[]
Cache-Control[/]=public, max-age=60
```

([HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md).) Keep the time short: only URL purges reach
Varnish (`[Driver_varnish] TagMode=none`).

## A complete example

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
CachedSiteAccesses[]
CachedSiteAccesses[]=site
CachedSiteAccesses[]=ger
Scope=all
TagHeader=xkey
ContentChangePurges=all
*/ ?>
```

## Related pages

- [The role-aware HTTP cache](../../bc/6.0/httpcache.md)
- [exp_proxy_purge settings](exp-proxy-purge-settings.md)
- [Signed-in users and the role-aware cache](signed-in-users-and-role-aware-cache.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
