---
title: Velocity, exphttpcache and a CDN in front of React
audience: admin, hosting
category: hosting
order: 75
summary: How the React pages work with caches in front - the Cache-Control each answer carries, the cache tags for tag-based purges in a CDN or reverse proxy, the kernel's response caches that keep serving the PHP pages, and what never to cache.
keywords: CDN, Cloudflare, reverse proxy, Varnish, Velocity response cache, exphttpcache, Cache-Control, public, max-age=60, private, no-store, X-Exponential-Cache-Tags, purge by tag, immutable assets, _ssr/assets
type: help
---
# Velocity, exphttpcache and a CDN in front of React

## What each answer allows

| Answer | `Cache-Control` |
|---|---|
| React page, anonymous visitor | `public, max-age=60` |
| React page, visitor with a session cookie | `private, no-store` |
| Page drawn for one session (cart, sign-in) | `private, no-store` |
| Author page redirect (302) | `public, max-age=300` |
| Error page (404) | `no-cache, must-revalidate` |
| Browser bundle below `<prefix>/_ssr/assets/` | `public, max-age=31536000, immutable` (file names carry a hash) |
| Declined pages, health, purge | `no-store` |

A CDN or reverse proxy that follows these headers caches React pages for a minute and never keeps a personal page.

## Purging by tag

Every React page carries `X-Exponential-Cache-Tags`, the same tags the kernel purges. A CDN that supports tag-based
purges can key on it; feed it the same events the webhook sends ([purging with the webhook](purging-with-the-webhook.md)).

## The kernel's caches

The PHP pages of the site, including every fallback page, keep their usual caches: the content view cache, Velocity's
response cache and exphttpcache, purged by the kernel as on any site. They do not hold React pages.

After a deploy, clear Velocity's response cache and the view cache **after** reloading PHP-FPM, as for any PHP change,
so no page of the old code is kept.

## The session cookie

Make sure the CDN passes the `eZSESSID...` and `is_logged_in` cookies through and does not serve a cached page to a
request that carries them, or let it follow `private, no-store`.

## Related pages

- [Caching overview](caching-overview.md)
- [The request shield and React](the-request-shield-and-react.md): a CDN in front and the shield
