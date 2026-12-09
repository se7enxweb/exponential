# Reference: service end points

> Exponential React · developer and operations guide · [All pages](README.md)

Besides pages, the SSR service answers a handful of fixed addresses: health, purge, the kernel's webhook and its own
browser bundle. This page lists each one with its method, answers and who may reach it. The service listens on
loopback, so all of them are reachable only from the host unless the front routes them.

| Method and path | Routed by the front | Purpose |
|---|---|---|
| `GET /_ssr/health`, `GET <prefix>/_ssr/health` | no (monitors call it on the node) | state and counters |
| `POST /_ssr/purge` | never | purge both caches by cache tag |
| `POST /_ssr/webhook`, `POST <prefix>/_ssr/webhook` | only when the kernel's cron runs on another host | the kernel's signed webhook |
| `GET <prefix>/_ssr/assets/*` | yes | the browser bundle |
| every other `GET`/`HEAD` below the prefix | yes | pages |

## GET /_ssr/health

```bash
curl -s http://127.0.0.1:7390/_ssr/health
```

```json
{"status":"ok","version":"0.0.1.0","siteaccess":"react","prefix":"/react","client":true,"cached":214,
 "apiCache":{"store":"valkey","ttl":3600,"entries":1840,"hits":15233,"misses":2210,"bypassed":0,"stored":2190,"storeErrors":0},
 "webhook":true,"started":"2026-12-08T09:00:00.000Z","rendered":18422,"passed":3311,"errors":2}
```

Always `200` with `Cache-Control: no-store` while the process runs. The `version` field is the constant compiled into
`server.ts`, not the extension's release number; the release is in `ezinfo.php`. Fields:
[Health and monitoring](health-and-monitoring.md).

## POST /_ssr/purge

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'       # everything
```

- Body: `{"tags": [...]}`; no body, an empty list, invalid JSON or the tag `ez-all` purge everything.
- Order: first the API answers that carry a tag (in Valkey, on every node that shares it), then the pages that showed
  one are marked out of date, then a warm-up round starts. Search pages are emptied on every purge.
- Answer: `200` `{"purged": <pages and searches>, "answers": <API answers>}`. A failure of the shared store is
  thrown after the pages were marked; the request then ends with a `503` from the safety net.
- Served only at `/_ssr/purge`, not below the prefix, and without authentication: never route it from a public front.

## POST /_ssr/webhook

The receiver of the kernel's webhooks (`ssr/src/webhook.ts`). Exists only with `EXP_SSR_WEBHOOK_SECRET`.

| Answer | When |
|---|---|
| `204` | a valid delivery handled: its `purgeTags` purged (also the signed test ping) |
| `200 duplicate` | a delivery already handled |
| `401` and the like, with the reason | bad signature or timestamp |
| `413 body too large` | more than 1 MiB (`MAX_WEBHOOK_BODY`) |
| `500 purge failed` | the purge failed (Valkey); Exponential retries the delivery |
| `404 no webhook secret (EXP_SSR_WEBHOOK_SECRET)` | no secret configured |

Register and test it on the installation:

```bash
./console exp:graphql:webhooks --add=react_ssr --url=http://127.0.0.1:7390/_ssr/webhook \
    --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
./console exp:graphql:webhooks --test=react_ssr --apply
```

## GET <prefix>/_ssr/assets/*

The files of `dist/client/assets/` (the bundle and its chunks, with content hashes in their names).
`Cache-Control: public, max-age=31536000, immutable`; `text/javascript`, `text/css` or `application/json` (source
maps). Anything outside `assets/`, or a path that leaves the folder, answers `404 not found`. The front must send this
path to the service even though it ends in `.js`: vcc and Velocity's node module do so for `<prefix>_ssr/`.

## Pages

Every other `GET` or `HEAD`: a rendered page (`200`, an error page's status, or `302`), or a decline (`501`/`503`).
Headers: [Reference: HTTP headers](reference-http-headers.md).

## See also

- [Health and monitoring](health-and-monitoring.md)
- [Purging with the kernel's webhooks](purging-and-webhooks.md)
- [Reference: HTTP headers](reference-http-headers.md)
- [Security model](security-model.md)
