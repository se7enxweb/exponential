---
title: Grace and stale content in Varnish for Exponential
audience: admin, hosting
summary: How the reference VCL uses beresp.grace, beresp.keep and req.grace so that an expired page is renewed in the background and a failing backend is hidden, how this relates to the kernel's StaleWhileRevalidate, ClientStaleWhileRevalidate and ClientStaleIfError, cache_until, and what editors see after a publish.
keywords: grace, beresp.grace, beresp.keep, req.grace, std.healthy, stale-while-revalidate, stale-if-error, StaleWhileRevalidate, ClientStaleWhileRevalidate, ClientStaleIfError, cache_until, s-maxage, background fetch, abandon, 5xx, health probe, sick backend, soft purge
type: guide
---
# Grace and stale content

[Varnish guide](README.md) · Previous: [Signed-in users](signed-in-users-and-role-aware-cache.md) · Next: [TLS termination](tls-termination-and-forwarded-headers.md)

## Contents

1. [Three times per object](#three-times-per-object)
2. [What the reference VCL sets](#what-the-reference-vcl-sets)
3. [The kernel's own stale settings](#the-kernels-own-stale-settings)
4. [Pages that expire on time](#pages-that-expire-on-time)
5. [What editors see](#what-editors-see)

## Three times per object

| Time | Meaning |
|---|---|
| TTL | the object is fresh and served as is |
| grace | after the TTL, the object may still be served while one background fetch renews it |
| keep | after grace, the object is kept only to revalidate it with the backend (`If-None-Match`) |

## What the reference VCL sets

- `beresp.grace = 24h` and `beresp.keep = 1h` for every cacheable answer.
- `req.grace = 60s` in `vcl_recv` **while the backend is healthy** (`std.healthy()`, from the probe). An object expired
  for less than a minute is served at once and renewed in the background; an older one waits for the backend.
- When the probe says the backend is sick, `req.grace` is not lowered, and the whole day of grace applies: visitors
  get the last good copy instead of an error page.
- A `5xx` from a background fetch is abandoned, so the stale copy stays (`return (abandon)`).

Change `60s` to taste. Never raise `req.grace` while healthy to hours: a page purged by a soft purge, or expired, would
be served old for that long to the first visitor after a quiet night.

## The kernel's own stale settings

| `httpcache.ini` | Effect | Behind Varnish |
|---|---|---|
| `StaleWhileRevalidate=60` | the kernel serves an expired page of its own store as `STALE` for 60 seconds while one request renders it | keep; the reference VCL mirrors it |
| `ClientStaleWhileRevalidate=0` | adds `stale-while-revalidate=<n>` to public answers | Varnish 7 takes it as the object's grace, then the reference VCL sets its own; useful for a CDN in front |
| `ClientStaleIfError=0` | adds `stale-if-error=<n>` | for a CDN in front |

## Pages that expire on time

A template that names an expiry with `{cache_until()}` (an event that starts at nine) makes the kernel send a
`max-age` (or `s-maxage`) no longer than the time left, and the stale windows never pass that expiry
([Caching time-dependent content](../caching-time-dependent-content.md)). Varnish honours `s-maxage` before `max-age`,
so it keeps such a page no longer than the expiry. Grace can still serve it for up to 60 seconds after; if that is too
long for a page, send `s-maxage=0` from it or lower `req.grace`.

## What editors see

Editors are signed in, so they never see Varnish's copies. Anonymous visitors see a change as soon as the purge has
arrived (at the end of the publishing request) with `xkey-purge`; with `xkey-softpurge` the first visitor after a
publish may still get the old copy once, while the new one is fetched.

## Related pages

- [The VCL explained](the-vcl-explained.md#vcl_backend_response)
- [Purging: tags, URLs and bans](purging-tags-urls-and-bans.md#purge-soft-purge-or-ban)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
