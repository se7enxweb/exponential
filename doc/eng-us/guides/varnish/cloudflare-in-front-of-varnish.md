---
title: Cloudflare in front of Varnish for Exponential
audience: admin, hosting
summary: Two caches in a row - Cloudflare at the edge, Varnish at the origin - with Exponential behind them - what each keeps, the bypass on the session and is_logged_in cookies at Cloudflare, purging both with exp_proxy_purge (Varnish driver and Cloudflare driver, URLs or Cache-Tag), the visitor's address and scheme through both, and when to leave Varnish out.
keywords: Cloudflare, CDN, edge cache, Varnish, two caches, Cache Rules, bypass cache on cookie, is_logged_in, eZSESSID, s-maxage, Cache-Tag, TagHeader, Driver_cdn, Type=cloudflare, ZoneId, TokenFile, TagPurge, PrefixPurge, PurgeEverything, CF-Connecting-IP, X-Forwarded-For, X-Forwarded-Proto, TrustedProxies, origin, purge order
type: guide
---
# Cloudflare in front of Varnish

[Varnish guide](README.md) · Previous: [nginx microcache](nginx-microcache-alternative.md) · Next: [Platform and DXP notes](platform-and-dxp-notes.md)

```
visitor --> Cloudflare (edge cache) --> TLS terminator --> Varnish --> Exponential
```

## Contents

1. [What each cache keeps](#what-each-cache-keeps)
2. [Cloudflare's cache rules](#cloudflares-cache-rules)
3. [Purging both](#purging-both)
4. [Address and scheme through two proxies](#address-and-scheme-through-two-proxies)
5. [Do you need both?](#do-you-need-both)

## What each cache keeps

- **Cloudflare** caches static files by default. HTML is cached only when a Cache Rule says so ("Eligible for cache").
  It honours the origin's `Cache-Control` (`s-maxage` before `max-age`) unless a rule overrides the edge lifetime.
- **Varnish** caches anonymous pages and static files as the reference VCL says.

The kernel's answers to anonymous visitors carry `public, max-age=300`. Cloudflare may keep them that long at each
edge location; Varnish may keep them longer with purges (the optional `beresp.ttl` block of the reference VCL).

## Cloudflare's cache rules

A Cache Rule for the site's host that caches HTML must **bypass** the cache when the request has a cookie that makes it
personal, exactly as the VCL does:

- When: hostname equals `www.example.com` and the cookie does not contain `is_logged_in=`, `eZSESSID` or `PHPSESSID`, and
  the path does not start with `/user/`, `/shop/`, `/content/edit`, `/content/action`.
- Then: eligible for cache; edge TTL: use the origin's cache-control header.
- A second rule (or the same with the opposite condition): bypass cache.

Cloudflare's own documentation describes the current rule editor; the conditions above are the part that is specific
to Exponential.

## Purging both

`exp_proxy_purge` sends every change to every driver; list both:

```ini
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=varnish
Drivers[]=cdn
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_varnish]
Type=varnish
Servers[]
Servers[]=http://127.0.0.1:6081
TagMode=xkey

[Driver_cdn]
Type=cloudflare
ZoneId=0123456789abcdef0123456789abcdef
TokenFile=/etc/exponential/cloudflare-purge.token
TagPurge=disabled
PrefixPurge=disabled
PurgeEverything=disabled
```

- The token needs the permission "Zone, Cache Purge" and lives in a 0600 file, never in an INI file.
- `TagPurge=disabled` purges the changed URLs, which every plan can do. With a plan that purges by tag, set
  `TagPurge=enabled` **and** `httpcache.ini TagHeader=Cache-Tag`. Then, in the reference VCL:
  - copy the tags for xkey in `vcl_backend_response`:
    `set beresp.http.xkey = regsuball(beresp.http.Cache-Tag, ",", " ");`
  - remove the line `unset resp.http.Cache-Tag;` from `vcl_deliver`, because Cloudflare must read the header. Cloudflare
    removes `Cache-Tag` itself before an answer reaches the visitor.
- "Everything" purges the zone only with `PurgeEverything=enabled`; with `PrefixPurge=enabled` the `SiteUrls[]`
  prefixes; otherwise only URLs are purged and the rest expires.
- Order: both purges go out at the end of the same request. If Cloudflare refetches before Varnish has purged, it can
  pick up the old copy from Varnish once more. List `varnish` before `cdn` in `Drivers[]`; for pages where that
  matters, keep Cloudflare's edge lifetime short.

## Address and scheme through two proxies

- Cloudflare sends `CF-Connecting-IP` and appends to `X-Forwarded-For`; it sets `X-Forwarded-Proto`. The TLS terminator
  in front of Varnish must keep those from Cloudflare's addresses only and must not overwrite `X-Forwarded-Proto` with
  its own view when the hop from Cloudflare is HTTPS anyway.
- In `TrustedProxies[]` list Varnish (loopback) and the terminator. Trusting Cloudflare's published ranges too lets the
  kernel find the visitor's address in `X-Forwarded-For`; keep that list current.
- Allow only Cloudflare's addresses to reach the origin, so nobody bypasses the edge.

## Do you need both?

Cloudflare alone, with the kernel's HTTP cache at the origin, covers most sites: the edge absorbs anonymous traffic,
and the kernel answers misses and members from its store. Add Varnish when the origin has several web servers, or when
you want long lifetimes with tag purges at the origin while Cloudflare keeps pages only briefly.

For Cloudflare without Varnish, and for the rest of Cloudflare (security rules, R2, Workers, load balancing), see
[Caching pages at the edge](../cloudflare/edge-caching-without-varnish.md) and the [Cloudflare guide](../cloudflare/README.md).

## Related pages

- [Cloudflare with Exponential](../cloudflare/README.md): the whole guide, Cloudflare without Varnish too
- [CDN (hosting)](../../help/hosting/performance/cdn.md)
- [exp_proxy_purge settings](exp-proxy-purge-settings.md)
- [TLS termination and forwarded headers](tls-termination-and-forwarded-headers.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
