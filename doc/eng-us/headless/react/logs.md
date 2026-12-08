# The service log

> Exponential React · developer and operations guide · [All pages](README.md)

The SSR service writes one JSON object per line: one line per request and one line per event (start, warm-up,
purge, webhook, failed render, stop). The format is stable and easy to filter with `jq` or `grep`, and every line of
a request carries the same request id the answer sends in `X-Request-Id`.

## Where the log goes

| Setting | Destination |
|---|---|
| `EXP_SSR_LOG` unset | standard output: the journal of the unit (`vcc-node@<site>`, `exp-react-ssr@<user>`) |
| `EXP_SSR_LOG=/var/log/exp-react-ssr/example.log` | appended to that file (it must be writable by the site's user; the systemd unit allows `/var/log/exp-react-ssr`) |

The service never rotates the file itself; use `logrotate` with `copytruncate`, or let the journal handle it.

## A request line

```json
{"time":"2026-12-08T10:00:00.000Z","rid":"9f2c1a7b3d4e5f60","path":"/react/recipes","status":200,"ms":12,"cache":"HIT"}
```

| Field | Meaning |
|---|---|
| `time` | ISO 8601, written by the service |
| `rid` | the request id: the incoming `X-Request-Id`, else 16 random hexadecimal digits |
| `path` | the request path |
| `status` | `200`, an error page's status (`404`), `302` for a redirect, `501` for a declined page, `503` for a failed render |
| `ms` | time from routing to the answer, rounded |
| `cache` | `HIT`, `STALE`, `MISS`, or `BYPASS` for pages drawn for one session |
| `pass` | only on declined requests: the decline reason, the same text as `X-Exp-SSR-Reason` |
| `error` | only on `503` lines: the error message of the failed render |

## Event lines

| `event` | Fields | When |
|---|---|---|
| `listening` | `restored`, `version`, `host`, `port`, `siteaccess`, `prefix`, `site`, `client`, `apiCache`, `webhook` | the service is up; `restored` is the number of pages read back from `EXP_SSR_CACHE_DIR` |
| `warm` | `pages`, `rendered`, `cached`, `ms` | a warm-up round ended |
| `purge` | `tags` (first 50), `pages`, `answers`, `error` | a purge by webhook or `POST /_ssr/purge` |
| `webhook` | `status`, `kind`, `delivery`, `reason`, `tags` | a kernel webhook arrived (`kind` is the `X-Exponential-Event` header) |
| `render-failed` | `path`, `error` (first 500 characters) | a render threw; the visitor got an old copy or PHP |
| `stopping` | `signal` | `SIGTERM` or `SIGINT` received; the process exits within five seconds |

A line `{"status":500,"error":"..."}` without `rid` comes from the last safety net in `createServer()`: an
exception outside the normal error handling. It should never appear; report it with the error text.

## Everyday queries

```bash
LOG=/var/log/exp-react-ssr/example.log
# the pages declined most often, with their reason
jq -r 'select(.pass) | .pass' "$LOG" | sort | uniq -c | sort -rn | head
# slow answers (misses over a second)
jq -c 'select(.ms and .ms > 1000)' "$LOG" | tail
# the last failed renders
grep '"event":"render-failed"' "$LOG" | tail -5
# all lines of one request
grep '"rid":"9f2c1a7b3d4e5f60"' "$LOG"
# did the webhook arrive and purge?
grep -E '"event":"(webhook|purge)"' "$LOG" | tail
```

With systemd and no `EXP_SSR_LOG`, read the same with `journalctl -u exp-react-ssr@<user> -o cat | jq ...`.

## Following a request across the front and PHP

vcc's nginx route sends `X-Request-Id: $request_id` to the service, and Velocity's node module sends the request's
own id or a new one. The service reuses that id in its answer and its log line. When the page is declined, the front
serves PHP for the same request, so the id ties the service's `pass` line to the web server's access log entry.

## See also

- [Reference: log events](reference-log-events.md)
- [Health and monitoring](health-and-monitoring.md)
- [Why did PHP answer?](why-php-answered.md)
- [Troubleshooting: symptoms and fixes](troubleshooting.md)
