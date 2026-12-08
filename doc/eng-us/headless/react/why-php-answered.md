# Why did PHP answer? Finding the decline reason

> Exponential React · developer and operations guide · [All pages](README.md)

A page under the React prefix is answered by the PHP media design whenever the SSR service declines it, fails, or
cannot be reached. That is by design: a partly ported site is always complete. This page shows how to find out, for
one page or for a whole site, why PHP answered.

## Step 1: confirm PHP answered

```bash
curl -sI https://www.example.com/react/videos | grep -i '^x-exp-render'
# X-Exp-Render: php-fallback
```

`php-fallback` is set by the front's fallback location (vcc's `@exp_ssr_php`). Velocity's node module serves the
page through its normal path without that header, so with Velocity look at the absence of `react-ssr`.

## Step 2: ask the service directly

On the node where the service runs:

```bash
curl -sI http://127.0.0.1:7390/react/videos | grep -iE '^(HTTP|x-exp-ssr|x-exp-ssr-reason)'
# HTTP/1.1 501 Not Implemented
# X-Exp-SSR: pass
# X-Exp-SSR-Reason: not ported: ng_video
```

| What you see | Meaning |
|---|---|
| `501` with `X-Exp-SSR: pass` and a reason | the service declined the page on purpose; the reason says why |
| `503` with reason `error` | the render failed; the log has the error |
| `200` with `X-Exp-Render: react-ssr` | the service renders it; the front did not reach it (route, timeout) |
| connection refused | the service is down |

When the service answers `200` directly but the front still serves PHP, the cause is between the two: the front
gives up after its timeout (vcc's `node_timeout`, 5 s by default; Velocity's `timeout`), or the route does not send
the path to the service.

## Step 3: read the reason

The reasons fall into five families; [Reference: decline reasons](reference-decline-reasons.md) lists every one.

| Family | Examples | What to do |
|---|---|---|
| The request is PHP's | `method`, `off`, `query`, `outside prefix`, `view parameters` | nothing: forms, `X-Exp-SSR: off`, query strings and paged addresses go to PHP |
| A switch | `switched off: ng_video`, `module switched off`, `held back: <reason>` | switch it on in `site.config.json` when it passed parity |
| Not ported | `not ported: <class>`, `block not ported: list/carousel`, `full view not ported` | port the class or block |
| The API cannot tell | `no content at the address (...)`, `no layout for the page`, `empty dynamic collection`, `paged collection without total`, `no accountForms` | switch on the feature set, update the kernel, or leave it to PHP |
| Session and timing | `session form`, `signed in`, `not signed in`, `no session yet`, `render takes longer than 3500 ms`, `media head unavailable: ...` | expected for that visitor or moment |

## A whole site at once

Count the pages and their reasons: take a list of addresses (for example every link of the front page), ask the
front which renderer answered each, and ask the service why for those PHP answered.

```bash
while read -r p; do
  r=$(curl -s -o /dev/null -D - "https://www.example.com$p" | tr -d '\r' | sed -n 's/^[Xx]-[Ee]xp-[Rr]ender: //p')
  why=''
  [ "$r" != react-ssr ] && why=$(curl -s -o /dev/null -D - "http://127.0.0.1:7390$p" | tr -d '\r' | sed -n 's/^[Xx]-[Ee]xp-[Ss][Ss][Rr]-[Rr]eason: //p')
  printf '%s\t%s\t%s\n' "${r:-none}" "$p" "$why"
done < paths.txt | sort | tee render-paths.txt
cut -f3 render-paths.txt | sort | uniq -c | sort -rn
```

The service log gives the same over time, without extra requests:

```bash
jq -r 'select(.pass) | .pass' /var/log/exp-react-ssr/example.log | sort | uniq -c | sort -rn
```

## The cache remembers decisions

A decline is cached like a page: the next request for the address gets the same `pass` from the page cache until the
entry is rendered again. After you switch a class on, purge so the warm-up renders it now:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

Module pages and node views are different: a page left out of `enabledModules` goes to PHP before the cache is asked.

## See also

- [Reference: decline reasons](reference-decline-reasons.md)
- [Troubleshooting: symptoms and fixes](troubleshooting.md)
- [The switches](switches.md)
- [The service log](logs.md)
