---
title: A page is stale after publishing
audience: admin, editor, hosting
category: support
order: 92
summary: A published change does not appear on a React page - check the cache state, the webhook, the cron part, failing renders, the browser and the service worker, in that order, with the commands for each.
keywords: stale, old page, not updated, publish, cache, X-Exp-SSR-Cache, HIT, STALE, webhook, graphqlwebhooks, render-failed, browser cache, service worker, purge
type: help
---
# A page is stale after publishing

**Symptom:** an editor published a change minutes ago, and the React page still shows the old content.

## 1. What did the server send?

```bash
curl -sI https://www.example.com/react/<address> | grep -i '^x-exp'
```

- `php-fallback`: not a React cache matter; PHP's own caches apply.
- `X-Exp-SSR-Cache: HIT` with old content: the purge did not arrive. Go to 2.
- `STALE` for minutes: renders are failing. Go to 3.
- The server sends the new page but the browser shows the old: go to 4.

## 2. Did the purge arrive?

- `curl -s http://127.0.0.1:7390/_ssr/health` shows `"webhook":true`? If not, set up the webhook
  ([purging with the webhook](purging-with-the-webhook.md)).
- `./console exp:graphql:webhooks --test=react_ssr --apply` answers `204`?
- The cron part runs every minute? `php runcronjobs.php -q graphqlwebhooks`.
- The service log has `{"event":"webhook", ...}` lines after the publish?

## 3. Are renders failing?

Look for `"status":503` or `"error"` lines in the service log. Usual causes: the API is slow or off for the
siteaccess, the shield refuses the service's requests (`self.key` not readable), Valkey errors (`storeErrors` in the
health check).

## 4. The browser

Reload with Ctrl+Shift+R, or open a private window. If the network panel shows no `X-Exp-Render` for the page, a
service worker answered: see [The service worker](the-service-worker.md).

## Quick relief

Purge the page's tag or everything: [Purging by hand](purging-by-hand.md). The old copy is still served until the new
one is rendered, usually within seconds.
