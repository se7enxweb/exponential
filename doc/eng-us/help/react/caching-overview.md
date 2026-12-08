---
title: Caching on a React site, an overview
audience: admin, hosting, website-creator
category: hosting
order: 70
summary: The caches between a publish and a visitor on a React site - the SSR page cache, the API answer cache (optionally in Valkey), the browser and CDN, the service worker, and the kernel's own caches for PHP pages - and how a publish purges them.
keywords: caching, cache layers, page cache, API answer cache, Valkey, Redis, CDN, browser cache, service worker, Cache-Control, purge, webhook, cache tags, X-Exponential-Cache-Tags, exphttpcache, Velocity response cache
type: help
---
# Caching on a React site, an overview

| Layer | Holds | Fresh for | Purged by |
|---|---|---|---|
| SSR page cache | each rendered page, with its cache tags | 60 s, then served while one render refreshes it | the webhook, by tag; `POST /_ssr/purge` |
| API answer cache | each GraphQL answer, with its tags | 3600 s with the webhook, else 60 s | the same purges |
| Browser and CDN | anonymous React pages | `public, max-age=60` | ages out; a CDN can purge by `X-Exponential-Cache-Tags` |
| Media's service worker | pages it saw, in a visitor's browser | the worker's own rules | the next deploy of the worker |
| Kernel caches (view cache, Velocity's response cache, exphttpcache) | the PHP pages | their own settings | the kernel's own purges |

## How a publish reaches visitors

1. You publish in the administration.
2. The kernel's webhook tells the SSR service which cache tags are stale (sent by the cron part `graphqlwebhooks`,
   every minute).
3. The service drops the API answers with those tags and **marks** the pages with those tags as out of date.
4. The warm-up renders the marked pages again, two at a time. Meanwhile the previous copy is served.

Without the webhook, copies age out on their own: the page after 60 seconds, the API answers after 60 seconds.

## What is never cached

- A page drawn for one session (a cart with items, a sign-in form): `private, no-store`.
- Pages for signed-in visitors: served from the cache but sent `private, no-store`, so no shared cache keeps them.
- Pages left to PHP, the health check and purge answers: `no-store`.
- Error pages: `no-cache, must-revalidate`.

## The pages of this section

- [The SSR page cache](the-ssr-page-cache.md)
- [The API answer cache and Valkey](the-api-answer-cache-and-valkey.md)
- [Purging with the webhook](purging-with-the-webhook.md)
- [Purging by hand](purging-by-hand.md)
- [Velocity, exphttpcache and a CDN](velocity-response-cache-exphttpcache-and-cdn.md)
- [The service worker](the-service-worker.md)
