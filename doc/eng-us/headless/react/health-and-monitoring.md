# Health and monitoring

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service of `react_media` reports its own state at one address, writes one JSON line per request, and marks
every answer with headers that say who rendered it. This page shows what to watch, how to read the numbers and how
the three ways of running the service (vcc, Velocity, systemd) keep it alive.

## The health end point

```bash
curl -s http://127.0.0.1:7390/_ssr/health
curl -s http://127.0.0.1:7390/react/_ssr/health      # the same answer below the prefix
```

The answer is JSON with `Cache-Control: no-store`:

| Field | Meaning |
|---|---|
| `status` | `ok` while the process serves requests |
| `version` | the version string compiled into `server.ts` |
| `siteaccess`, `prefix` | `EXP_SSR_SITEACCESS` and the normalized `EXP_SSR_PATH_PREFIX` |
| `client` | `true` when the browser bundle's manifest (`dist/client/.vite/manifest.json`) was found; `false` means pages render but never hydrate |
| `cached` | pages in the page cache (at most 2000) |
| `apiCache` | `null` when `EXP_SSR_API_CACHE=off`; else `store` (memory or valkey), `ttl`, `entries`, `hits`, `misses`, `bypassed`, `stored`, `storeErrors` |
| `webhook` | `true` when `EXP_SSR_WEBHOOK_SECRET` is set, so `POST /_ssr/webhook` purges |
| `rendered`, `passed`, `errors` | counters since `started`: pages React answered, requests declined to PHP, failed renders |
| `started` | ISO time of the start |

A useful one-liner for a dashboard or a check script:

```bash
curl -s http://127.0.0.1:7390/_ssr/health | jq '{client, cached, rendered, passed, errors, hits: .apiCache.hits, storeErrors: .apiCache.storeErrors}'
```

## What healthy looks like

- `client` is `true`. If not, the build is incomplete: rebuild (`npm run build`) or reinstall the prebuilt bundle.
- `errors` grows slowly or not at all. A steady climb means renders fail: read the `render-failed` lines of the log.
- `passed` grows with the pages React does not draw yet; that is normal. Use
  [Why did PHP answer?](why-php-answered.md) to see which pages and why.
- `apiCache.storeErrors` stays at 0 with Valkey. Errors there never fail a page (the cache answers "not cached"
  within half a second), but every page then goes to the API.
- `webhook` is `true` on a site that relies on the kernel's purges.

## Checking from outside

The answer headers of every page tell you which side answered, without access to the node:

```bash
curl -sI https://www.example.com/react/ | grep -iE '^(x-exp-render|x-exp-ssr-cache|x-request-id)'
# X-Exp-Render: react-ssr
# X-Exp-SSR-Cache: HIT
```

`X-Exp-Render: php-fallback` means PHP media answered (the front's fallback). A monitor that expects
`react-ssr` on the front page catches a service that is down, a broken route and a missing bundle in one check.

## Who restarts the service

| Runner | Health check | Restart |
|---|---|---|
| vcc (`vcc-node@<site>.service`) | `vcc check` every 30 s asks `GET /_ssr/health`; with `--heal` a service that does not answer 200 and is past `node_start_grace` (30 s) is restarted | `vcc node restart <site>` waits until the health answers 200 |
| Velocity node module | none of its own; the front falls back to PHP for every request while the service is down | the service's own supervisor (systemd) |
| systemd (`exp-react-ssr@<user>.service`) | none; add a timer or your monitoring | `Restart=always`, `RestartSec=2` |

Visitors never wait on a dead service: the front hands each request to PHP as soon as the connection is refused.

## Logs at a glance

```bash
journalctl -u exp-react-ssr@<site user> -n 50 --no-pager     # systemd, without EXP_SSR_LOG
journalctl -u vcc-node@<site> -n 50 --no-pager               # vcc
tail -f /var/log/exp-react-ssr/example.log                   # with EXP_SSR_LOG
```

The line format and every event are in [The service log](logs.md) and
[Reference: log events](reference-log-events.md).

## Alerts worth having

1. The front page answers `php-fallback` for more than a few minutes.
2. `errors` rises by more than a handful per minute.
3. `client` is `false` after a deploy.
4. `apiCache.storeErrors` rises (Valkey unreachable).
5. `webhook` is `false` on a site that has registered the webhook (the secret is missing from the environment).

## See also

- [The service log](logs.md)
- [Reference: service end points](reference-service-endpoints.md)
- [Troubleshooting: symptoms and fixes](troubleshooting.md)
- [Performance tuning](performance-tuning.md)
- [Headless operations](../operations.md)
