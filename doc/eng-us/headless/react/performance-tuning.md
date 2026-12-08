# Performance tuning

> Exponential React · developer and operations guide · [All pages](README.md)

A `react_media` page is usually answered from memory: the SSR service keeps finished HTML, serves an old copy while it
renders a new one, and keeps the API answers it needs in a second cache. This page lists every lever, the setting
behind it and how to measure the effect.

## Measure first

```bash
# the time to first byte through the front, and which cache answered
curl -s -o /dev/null -w '%{http_code} %{time_starttransfer}\n' https://www.example.com/react/recipes
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-ssr-cache'
# the PHP twin of the same page, for comparison
curl -s -o /dev/null -w '%{http_code} %{time_starttransfer}\n' -H 'X-Exp-SSR: off' https://www.example.com/react/recipes
# the service's own view: "ms" and "cache" per request
tail -n 20 /var/log/exp-react-ssr/example.log
```

## The levers

| Lever | Setting | Default | Effect |
|---|---|---|---|
| Page freshness | `EXP_SSR_CACHE_TTL` | `60` s | a copy younger than this answers `HIT`; older ones answer `STALE` and one render refreshes them |
| Wait for a first render | `EXP_SSR_RENDER_WAIT_MS` | `3500` ms | a page without any copy waits this long, then PHP answers while the render goes on |
| Media head read | `EXP_SSR_HEAD_TIMEOUT_MS` | `3000` ms | how long the stylesheet links of media's head may take; the last good head is reused |
| API answer time | `EXP_SSR_API_TIMEOUT_MS` | `4000` ms | the longest one API call may take |
| API answer cache | `EXP_SSR_API_CACHE`, `EXP_SSR_VALKEY_URL`, `EXP_SSR_API_CACHE_TTL` | `on`, in process, `3600` s with a webhook secret else `60` s | menus, site info and the shared header and footer are fetched once for all pages |
| Warm-up | `EXP_SSR_REWARM_SECONDS`, `EXP_SSR_FRONT_SECONDS`, `EXP_SSR_WARM` | `1800`, `60`, on | known pages rendered before visitors ask; the front page every minute |
| Persistence | `EXP_SSR_CACHE_DIR` | `var/react-ssr-cache` of the installation | a restart answers from its last copies at once |

`EXP_SSR_CACHE_STALE` (600) is read, but a stale copy is served at any age: a visitor never waits for the API when
a copy exists.

## Recipes

**A site with frequent publishes.** Register the kernel's webhook (see [Purging with the kernel's
webhooks](purging-and-webhooks.md)). With `EXP_SSR_WEBHOOK_SECRET` set the API answer cache keeps answers for an hour
and a publish still reaches the pages within seconds.

**Several services or nodes.** Point every service at one Valkey with its own prefix:

```bash
EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0
EXP_SSR_VALKEY_PREFIX=expssr:react:
```

An answer fetched on one node is then a hit on the others, and one purge drops it everywhere.

**A slow API on a cold start.** Raise `EXP_SSR_RENDER_WAIT_MS` and `EXP_SSR_API_TIMEOUT_MS` together (the parity
workflow of the extension uses `60000` for both on a fresh install); the visitor gets PHP when the wait ends, and the
render finishes in the background for the next visitor.

**A test instance.** `EXP_SSR_WARM=off` renders only what is asked for: no crawl, no front-page timer.

## Budgets that matter

- Memory: the systemd unit sets `MemoryMax=512M`. The page cache holds at most 2000 pages (the oldest goes first),
  search pages at most 200, the in-process API cache at most 5000 answers.
- The warm-up renders two pages at a time and never crawls addresses below `content/`, `tags/`, `user/`, `shop/`,
  `notification/`, `ezinfo/`, `layout/`, `search/`, `explayouts_ui_api/`, `graphql/` or `api/`.
- The browser bundle is one module script at the end of the body; the inline editor is a separate chunk loaded only
  with the `is_logged_in=true` cookie.

## The kernel side

- Keep the API's own response cache on (`graphql.ini [GraphQLSettings] ResponseCache=enabled`, `CacheTags=enabled`).
- The service counts against `RateLimitAnonymous=120` requests per minute per address unless it has a public read
  key (`RateLimitPublicKey=3000`); see [The public read key](public-read-key.md).
- Clear the kernel caches with `exp:velocity deploy` or `php bin/php/ezcache.php`; afterwards purge the service so
  pages are rendered from fresh answers: `curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'`.

## See also

- [The page cache of the SSR service](page-cache.md)
- [The API answer cache](api-answer-cache.md)
- [Health and monitoring](health-and-monitoring.md)
- [Reference: environment variables](reference-environment.md)
- [Stale or old pages](stale-pages.md)
