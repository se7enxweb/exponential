---
title: Health check and logs of the SSR service
audience: admin, hosting
category: hosting
order: 65
summary: Read the SSR service's state - GET /_ssr/health and its fields, the JSON log line of each request with its request id, warm-up and webhook events, render errors - and the installer's logs.
keywords: health, /_ssr/health, status, rendered, passed, errors, cached, apiCache, hits, misses, bypassed, webhook, log, EXP_SSR_LOG, JSON lines, request id, X-Request-Id, render-failed, warm, journalctl
type: help
---
# Health check and logs of the SSR service

## The health check

```bash
curl -s http://127.0.0.1:7390/_ssr/health | python3 -m json.tool
```

| Field | Meaning |
|---|---|
| `status` | `ok` when the service runs |
| `siteaccess`, `prefix` | what it renders |
| `client` | `true` when the browser bundle is built (pages hydrate) |
| `cached` | pages in the page cache |
| `apiCache` | the API answer cache: `store` (memory or Valkey), `ttl`, `entries`, `hits`, `misses`, `bypassed`, `stored`, `storeErrors`; `null` when switched off |
| `webhook` | `true` when a webhook secret is set |
| `started`, `rendered`, `passed`, `errors` | since the start: pages rendered, pages left to PHP, failed renders |

vcc and the systemd unit use this address for their own checks.

## The log

One JSON line per request, to stdout (the journal) or the file in `EXP_SSR_LOG`:

```json
{"time":"2026-12-08T10:00:00.000Z","rid":"9f2c...","path":"/react/recipes","status":200,"ms":84,"cache":"MISS"}
{"time":"...","rid":"...","path":"/react/user/login","status":501,"pass":"module switched off"}
```

- `rid` is the request id, the same as the `X-Request-Id` header: follow one request through the front and the
  kernel.
- `pass` names why a page went to PHP; `error` names a failed render (status 503).
- `{"event":"warm", ...}` lines report the warm-up: pages, rendered, cached, time.
- `{"event":"webhook", ...}` lines report each purge delivery from the kernel.

## The installer's logs

- `var/log/sevenx_themes_react-install.log`: what the site package's installer did for React.
- `var/log/sevenx_themes_react-ssr-build.log`: the npm build at install.

## Related pages

- [Why a page stays with PHP](why-a-page-stays-with-php.md)
- [Troubleshooting](troubleshooting.md)
