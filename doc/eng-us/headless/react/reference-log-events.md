# Reference: log events

> Exponential React · developer and operations guide · [All pages](README.md)

Every kind of line the SSR service writes to its log (`EXP_SSR_LOG`, else standard output), with its fields and an
example. Each line is one JSON object and starts with `time` (ISO 8601). The source is `ssr/src/server.ts`; the
webhook outcome comes from `ssr/src/webhook.ts`.

## Request lines

| Line | Fields | Example |
|---|---|---|
| a page answered | `rid`, `path`, `status`, `ms`, `cache` | `{"time":"...","rid":"9f2c1a7b3d4e5f60","path":"/react/recipes","status":200,"ms":12,"cache":"HIT"}` |
| an error page (media's 404) | the same, `status` 404 | `{"time":"...","rid":"...","path":"/react/no-such-page","status":404,"ms":95,"cache":"MISS"}` |
| a redirect | the same, `status` 302 | `{"time":"...","rid":"...","path":"/react/authors/jane","status":302,"ms":40,"cache":"MISS"}` |
| a page drawn for one session | the same, `cache` `BYPASS` | `{"time":"...","rid":"...","path":"/react/user/login","status":200,"ms":180,"cache":"BYPASS"}` |
| a declined page | `rid`, `path`, `status` 501, `pass` | `{"time":"...","rid":"...","path":"/react/videos","status":501,"pass":"not ported: ng_video"}` |
| a failed render | `rid`, `path`, `status` 503, `error` | `{"time":"...","rid":"...","path":"/react/recipes","status":503,"error":"..."}` |
| an exception outside the handlers | `status` 500, `error` | `{"time":"...","status":500,"error":"..."}` |

`ms` is measured from routing to the answer. `cache` is `HIT`, `STALE`, `MISS` or `BYPASS`.

## Event lines

### listening

The service is up. `restored` counts the pages read back from `EXP_SSR_CACHE_DIR`.

```json
{"time":"...","event":"listening","restored":214,"version":"0.0.1.0","host":"127.0.0.1","port":7390,
 "siteaccess":"react","prefix":"/react","site":"https://www.example.com","client":"assets/client-3f9a.js",
 "apiCache":"valkey 3600s","webhook":true}
```

`client` is the bundle's entry file from the Vite manifest (`null` when missing); `apiCache` is
`<store> <ttl>s` or `off`.

### warm

A warm-up round ended: at start, every `EXP_SSR_REWARM_SECONDS`, after a purge.

```json
{"time":"...","event":"warm","pages":180,"rendered":12,"cached":214,"ms":5400}
```

`pages`: addresses considered (with the front page); `rendered`: those rendered in this round.

### purge

```json
{"time":"...","event":"purge","tags":["c312"],"pages":7,"answers":31}
```

`tags` holds the first 50 tags; `error` is added when the shared store failed (the purge then fails and a webhook is
retried by the kernel).

### webhook

```json
{"time":"...","event":"webhook","status":204,"kind":"publish","delivery":"d-8c1f...","tags":4}
```

| Field | Meaning |
|---|---|
| `status` | `204` handled, `200` duplicate, `401` and the like refused, `413` too large, `400` with `reason` `invalidate failed: ...` when the purge failed |
| `kind` | the `X-Exponential-Event` header: `publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`, `clear`, `layout.publish`, `ping` |
| `delivery` | the `X-Exponential-Delivery` header |
| `reason` | why it was refused |
| `tags` | the number of tags purged |

### render-failed

A render threw. The visitor got the old copy or PHP; the error is cut at 500 characters.

```json
{"time":"...","event":"render-failed","path":"recipes","error":"..."}
```

`path` here is the URL alias inside the siteaccess (no prefix; empty for the front page).

### stopping

```json
{"time":"...","event":"stopping","signal":"SIGTERM"}
```

The server stops accepting connections and the process exits, at the latest after five seconds.

## Filtering

```bash
jq -c 'select(.event)' "$LOG"                      # events only
jq -c 'select(.status == 503)' "$LOG"              # failed renders
jq -r 'select(.pass) | .pass' "$LOG" | sort | uniq -c | sort -rn
```

## See also

- [The service log](logs.md)
- [Health and monitoring](health-and-monitoring.md)
- [Reference: decline reasons](reference-decline-reasons.md)
