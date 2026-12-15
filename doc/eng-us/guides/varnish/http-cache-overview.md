---
title: The HTTP cache layers of Exponential
audience: admin, hosting, developer
summary: Every cache a request can meet on its way to an Exponential page - browser, CDN, Varnish, Velocity's response cache, the kernel's role-aware HTTP cache, the view and template-block caches - who is answered by each, who purges it, and where Varnish fits.
keywords: HTTP cache, cache layers, Varnish, CDN, browser cache, Velocity response cache, role-aware HTTP cache, httpcache.ini, early exit, view cache, template-block cache, Cache-Control, max-age, s-maxage, purge, X-Exp-Cache, X-Cache
type: guide
---
# The HTTP cache layers of Exponential

[Varnish guide](README.md) · Next: [TagHeader and xkey](tag-header-and-xkey.md)

A request for a page can be answered by six different caches before any template runs. Knowing which one answered,
and which one a publish purges, is most of the work of running Varnish well.

## Contents

1. [From the visitor inwards](#from-the-visitor-inwards)
2. [What each layer knows about the visitor](#what-each-layer-knows-about-the-visitor)
3. [Who purges what](#who-purges-what)
4. [Where Varnish fits](#where-varnish-fits)
5. [Which header tells you who answered](#which-header-tells-you-who-answered)

## From the visitor inwards

| Layer | Where | Answers | Lifetime |
|---|---|---|---|
| Browser | the visitor's machine | the same visitor, again | `Cache-Control: max-age` of the answer |
| CDN (Cloudflare, Fastly) | the edge | anonymous visitors, per edge location | `s-maxage`, else `max-age`, or the CDN's own rule |
| **Varnish** | in front of the web server | anonymous visitors, static files | `s-maxage`, else `max-age`; longer with purges ([The VCL explained](the-vcl-explained.md#vcl_backend_response)) |
| Velocity response cache | inside Exponential Velocity's server process | anonymous visitors | `s-maxage`, else `max-age`, else `defaultTtl` |
| Role-aware HTTP cache | `config.php` early exit, or Velocity's parent | every visitor, per permission context | `MaxAge` (3600), purged on change |
| View cache, template-block cache | inside the kernel | parts of a page | until a publish clears them |

The first four keep whole answers and know nothing about Exponential's users. The role-aware HTTP cache
(`settings/httpcache.ini`) is the only one that can answer a signed-in member from a stored page, because it reads the
session and stores one copy per set of roles. The view cache and the template-block cache keep pieces of a page and
are always on.

## What each layer knows about the visitor

- **Varnish, a CDN, Velocity's response cache** see cookies only. They must treat every request with a session cookie
  or the `is_logged_in` cookie as personal and pass it on. The reference VCL does exactly that
  ([Signed-in users and the role-aware cache](signed-in-users-and-role-aware-cache.md)).
- **The role-aware HTTP cache** reads the session (from files, or from Redis with the PHP redis handler), finds the
  user, and keys the page by the user's roles and limitations. A thousand members with the same roles share one copy.
- **The kernel** decides what is personal: an answer to a visitor with a session goes out with
  `Cache-Control: private, no-store`, whatever any cache in front would like.

## Who purges what

| Layer | Purged by | How fast |
|---|---|---|
| Browser | nobody | after `max-age` (300 seconds for answers from the HTTP cache) |
| CDN | `exp_proxy_purge` (Cloudflare driver, or the generic HTTP driver) | at the end of the publishing request |
| **Varnish** | `exp_proxy_purge` (Varnish driver), or the expiry | at the end of the publishing request |
| Velocity response cache | its generation marker (`exp:velocity cache clear`), or the expiry | on a clear |
| Role-aware HTTP cache | the kernel itself, on the `content/cache` event | at once |
| View cache | the kernel (Smart View Cache Clear) | at once |

The kernel sends nothing to a proxy by itself. `exp_proxy_purge` listens to the same `content/cache` and
`content/cache/all` events the kernel's own HTTP cache purges on, and turns them into `PURGE` requests with the same
tags the pages were served with ([Purging: tags, URLs and bans](purging-tags-urls-and-bans.md)).

## Where Varnish fits

Varnish adds most when:

- many anonymous visitors (or crawlers) ask for the same pages, and you want them answered without PHP at all, on a
  separate machine if need be;
- several web servers sit behind one address and should share one cache of public pages;
- you need a backend outage hidden for minutes (grace, [Grace and stale content](grace-and-stale-content.md)).

It adds little when a single Velocity server with its response cache already answers anonymous pages in well under a
millisecond ([Velocity and Varnish](velocity-and-varnish.md)), or when a CDN in front already holds the pages
([Cloudflare in front of Varnish](cloudflare-in-front-of-varnish.md)).

## Which header tells you who answered

| Header | Set by | Values |
|---|---|---|
| `X-Cache` | the reference VCL, for addresses in the `debuggers` ACL only | `HIT`, `MISS`, `PASS` |
| `X-Cache-Hits` | the reference VCL, debuggers only | how often this copy was served |
| `Age` | Varnish (and the kernel's HTTP cache) | seconds since the copy was stored |
| `X-Exp-Cache` | the kernel's HTTP cache | `HIT`, `STALE`, `MISS (reason)`, `BYPASS (reason)`; removed by the reference VCL for visitors outside `debuggers` |
| `xkey` | the kernel, with `TagHeader=xkey` | the purge tags; removed by the reference VCL for visitors outside `debuggers` |

Under Velocity, `X-Cache: HIT` also comes from Velocity's own response cache. Behind the reference VCL, a debugger
sees Varnish's value, because `vcl_deliver` sets it last.

## Related pages

- [The role-aware HTTP cache](../../bc/6.0/httpcache.md)
- [Caching layers (hosting)](../../help/hosting/performance/caching-layers.md)
- [Velocity response cache](../../features/6.0/velocity-response-cache.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
