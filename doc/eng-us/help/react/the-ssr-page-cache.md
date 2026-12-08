---
title: The SSR page cache
audience: admin, hosting
category: hosting
order: 71
summary: How the SSR service keeps rendered pages - fresh for 60 seconds, then served stale at any age while one render refreshes it, kept on disk across restarts, warmed up from the front page, at most 2000 pages - and the X-Exp-SSR-Cache header.
keywords: page cache, X-Exp-SSR-Cache, HIT, STALE, MISS, BYPASS, stale-while-revalidate, EXP_SSR_CACHE_TTL, EXP_SSR_CACHE_DIR, var/react-ssr-cache, warm-up, EXP_SSR_REWARM_SECONDS, EXP_SSR_FRONT_SECONDS, 2000 entries, restart
type: help
---
# The SSR page cache

## Fresh, stale, missing

| State | `X-Exp-SSR-Cache` | What the visitor gets |
|---|---|---|
| A copy younger than 60 s (`EXP_SSR_CACHE_TTL`) | `HIT` | the copy |
| An older copy, of any age | `STALE` | the copy at once; one render refreshes it in the background |
| No copy | `MISS` | the visitor waits for the render, at most 3.5 s, else PHP answers |
| A page drawn for one session | `BYPASS` | rendered for this request only |

Several visitors asking for the same missing page share one render.

## Kept across restarts

Every good render is written as a file to `EXP_SSR_CACHE_DIR` (default `var/react-ssr-cache` of the installation)
and read back when the service starts. A restarted service answers from its last copies at once.

## Warm-up

- At start: the front page, then every address it links to (menus, lists, footer), two at a time.
- Every `EXP_SSR_REWARM_SECONDS` (1800): the known pages again.
- Every `EXP_SSR_FRONT_SECONDS` (60): the front page.
- After a purge: the marked pages.

Module and system addresses (`content/`, `user/`, `shop/`, `tags/` and the like) are not crawled.

## Limits

At most 2000 pages are kept; the oldest goes first. Searches have their own small cache (200 searches, memory only).
Decisions to leave a page to PHP are cached as well, so the API is not asked again at every visit.

## Related pages

- [Caching overview](caching-overview.md)
- [Purging by hand](purging-by-hand.md)
