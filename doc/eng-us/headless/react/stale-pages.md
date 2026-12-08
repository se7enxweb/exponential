# Stale or old pages

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service prefers an old page to a slow one: a copy is served at any age while one render refreshes it in the
background. That keeps the site fast and always up, and it means a change can take a moment to appear. This page
explains how fresh pages are, how a publish reaches them, and what to check when a page stays old.

## How fresh a page is

| Situation | What the visitor gets |
|---|---|
| the copy is younger than `EXP_SSR_CACHE_TTL` (60 s) | the copy, `X-Exp-SSR-Cache: HIT` |
| the copy is older | the copy, `STALE`, and one background render for the next visitor |
| a purge marked the copy | the copy, `STALE`, until the warm-up has rendered it again (two pages at a time) |
| no copy | a render, `MISS`; after `EXP_SSR_RENDER_WAIT_MS` (3.5 s) PHP answers and the render goes on |

Copies survive restarts: they are written to `EXP_SSR_CACHE_DIR` (default `var/react-ssr-cache` of the installation)
and read back at start (`"restored"` in the `listening` log line).

Under the page cache sits the API answer cache: 60 s by default, 3600 s when `EXP_SSR_WEBHOOK_SECRET` is set (the
webhook purges it then).

## How a publish reaches the pages

1. The editor publishes. The kernel writes the event with the cache tags it made stale.
2. The cron part `graphqlwebhooks` (group `frequent`) delivers it, signed, to `POST /_ssr/webhook`.
3. The service drops the API answers with those tags, then marks the pages that showed them.
4. The warm-up renders the marked pages again; the next visitor gets the new page.

Without the webhook, a change appears once the copy is older than 60 s and a visitor's request has started the
refresh, and the API answers are at most 60 s old.

## Checks when a page stays old

```bash
# Is the copy old or new, and what tags did it show?
curl -sI https://www.example.com/react/recipes | grep -iE '^(x-exp-ssr-cache|x-exponential-cache-tags)'
# Does the service know the webhook?
curl -s http://127.0.0.1:7390/_ssr/health | jq '{webhook, cached, errors}'
# Did a delivery arrive, and what did it purge?
grep -E '"event":"(webhook|purge)"' /var/log/exp-react-ssr/example.log | tail
# Is the kernel delivering? (as the site's user)
./console exp:graphql:webhooks --log --limit=20
./console exp:graphql:webhooks --test=react_ssr --apply     # must answer 204
```

| Finding | Fix |
|---|---|
| `webhook: false` | put `EXP_SSR_WEBHOOK_SECRET` into the service environment, restart |
| no `webhook` lines at all | run the cron part every minute: `php runcronjobs.php -q graphqlwebhooks` |
| `webhook` lines with `status` 401 | the secret differs (rotated?): copy the current one, restart |
| `purge` lines with `error` | Valkey unreachable; the kernel retries the delivery |
| `STALE` for a long time | renders fail: `render-failed` lines; see [Troubleshooting](troubleshooting.md) |
| the API itself answers old data | the kernel's caches: clear them, then purge the service |

## Purging by hand

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'   # what showed content object 312
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'                  # everything
# {"purged":42,"answers":118}
```

`ez-all` (or no tag) purges everything. Each node has its own page cache: purge every node, or register one webhook end
point per node.

## Old only in one browser

That is the browser, not the service: media's service worker or the HTTP cache. See
[The service worker, browser and CDN caches](service-worker-and-browser-caches.md).

## See also

- [Purging with the kernel's webhooks](purging-and-webhooks.md)
- [The page cache of the SSR service](page-cache.md)
- [The service log](logs.md)
- [Cache tags and invalidation](../caching.md)
