---
title: The API answer cache and Valkey
audience: admin, hosting
category: hosting
order: 72
summary: The SSR service keeps GraphQL answers with their cache tags - in the process or shared in Valkey or Redis across services and nodes - what is cached, the settings, the keys, and why a Valkey outage never fails a page.
keywords: API answer cache, GraphQL, Valkey, Redis, EXP_SSR_API_CACHE, EXP_SSR_VALKEY_URL, EXP_SSR_VALKEY_PREFIX, EXP_SSR_API_CACHE_TTL, rediss, unix socket, cache tags, hits, misses, bypassed, shared cache
type: help
---
# The API answer cache and Valkey

A page needs two to four API queries. Most of them (menus, site information, footer links, the shared header and
footer layout) are the same for every page. The service keeps each answer, so a new page usually needs only its own
node and layout from the API.

## What is cached

Only anonymous, successful, read-only answers. A mutation, an answer with errors, a request with a session cookie or
an `Authorization` header (a public read key) always goes to the API.

## In the process or in Valkey

| Setting | Where answers are kept |
|---|---|
| no `EXP_SSR_VALKEY_URL` | in the service process (lost at restart) |
| `EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/2` | in Valkey or Redis, shared by every service with the same address and prefix |

Accepted addresses: `redis://[user:password@]host[:port][/db]`, `rediss://` with TLS (`valkey://` and `valkeys://`
the same), `unix:///path/to/socket?db=N`. Give each site its own `EXP_SSR_VALKEY_PREFIX` (default
`expssr:<siteaccess>:`).

With Valkey, an answer fetched on one node is a hit on the others, and a purge on one node drops it everywhere.

## How long

`EXP_SSR_API_CACHE_TTL`: 3600 seconds when the webhook is set up (purges keep it right), else 60.

## When Valkey is down

The cache answers "not cached" within half a second and the page is rendered from the API. A Valkey outage never
fails a page.

## Watching it

`GET /_ssr/health` shows `apiCache` with `hits`, `misses`, `bypassed`, `stored` and `storeErrors`.

## Related pages

- [Purging with the webhook](purging-with-the-webhook.md)
- [The public read key](public-read-key.md)
