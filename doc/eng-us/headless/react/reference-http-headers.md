# Reference: HTTP headers

> Exponential React · developer and operations guide · [All pages](README.md)

Every HTTP header the SSR service of `react_media` reads or writes, and the headers the fronts add around it. Useful
for writing a web server configuration, for a CDN, and for debugging with `curl`.

## Request headers the service reads

| Header | Effect |
|---|---|
| `X-Exp-SSR: off` | always declined (reason `off`), so the front serves PHP media; used by the parity tools and by the service's own read of media's head |
| `Cookie` | `eZSESSID...=` or `is_logged_in=` is a session: answers become `private, no-store`, session forms go to PHP; `is_logged_in=true` is a signed-in visitor; the cookie is forwarded to the session end point for pages drawn for one session |
| `X-Request-Id` | reused as the request id of the answer and the log; otherwise 16 random hexadecimal digits |
| `X-Exponential-Event`, `X-Exponential-Delivery`, `X-Exponential-Signature`, `X-Exponential-Timestamp` | on `POST /_ssr/webhook`: the kernel's event kind, delivery id and HMAC signature |

The method (`GET`, `HEAD` only), the query string and the path (inside the prefix, no view parameters except on the
search page) decide too; see [Reference: decline reasons](reference-decline-reasons.md).

## Answer headers of a rendered page

| Header | Value |
|---|---|
| `X-Exp-Render` | `react-ssr` |
| `X-Exp-SSR-Cache` | `HIT` (fresh copy), `STALE` (older copy, a refresh runs), `MISS` (rendered for this request), `BYPASS` (drawn for one session) |
| `X-Exponential-Cache-Tags` | the API cache tags of everything the page showed, space separated |
| `X-Request-Id` | the request id |
| `Cache-Control` | `public, max-age=60` anonymous; `private, no-store` with a session; `no-cache, must-revalidate` for an error page; redirects `public, max-age=300` |
| `Expires`, `Pragma` | `Mon, 26 Jul 1997 05:00:00 GMT`, `no-cache` on error pages, as media sends them |
| `Content-Language` | the siteaccess's language, `en-US` |
| `Content-Type` | `text/html; charset=utf-8` |
| `Location` | on a `302` (a class media redirects to the site root) |
| `Set-Cookie` | the kernel's cookies, passed on from the session end point on pages drawn for one session |

## Answer headers of a declined page

```text
HTTP/1.1 501 Not Implemented
Content-Type: text/plain; charset=utf-8
X-Exp-SSR: pass
X-Accel-Redirect: @exp_ssr_php
X-Exp-SSR-Reason: not ported: ng_video
X-Request-Id: 9f2c1a7b3d4e5f60
Cache-Control: no-store
```

A failed render answers `503` with the same headers and the reason `error`. Both `X-Exp-SSR: pass` and
`X-Accel-Redirect` are sent so that every front catches the decline: nginx can branch only on `X-Accel-Redirect`
(to the named location `@exp_ssr_php`), Velocity's node module on either.

## Headers the fronts add

| Header | Set by | Where |
|---|---|---|
| `X-Exp-Render: php-fallback` | vcc's `@exp_ssr_php` location | on the PHP answer of a declined or failed page |
| `X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host` | vcc route, Velocity node module, nginx snippet | to the service |
| `X-Real-IP` | vcc route | to the service |
| `X-Request-Id` | vcc (nginx's `$request_id`), Velocity (the request's own or a new id) | to the service |

## Headers on the service's own outgoing calls

| Header | When |
|---|---|
| `X-Siteaccess: <EXP_SSR_SITEACCESS>` | every API request (set by `@exponentialcms/client`) |
| `X-Exp-Self: <time>.<hmac>` | every server-side call, when the request shield's key file exists |
| `Authorization: Bearer expk_...` | API requests, when `EXP_SSR_API_KEY` is set |
| `Cookie: <the visitor's>` | the session end point `<prefix>/graphql/query` for pages drawn for one session |
| `X-Exp-SSR: off`, `User-Agent: exp-react-ssr` | the read of media's page head (at most every five minutes) |

Inside the service, answers taken from the API answer cache carry `X-Exp-SSR-API-Cache: HIT` or `MISS`; that header
never reaches a visitor.

## Browser-side

| Header | Sent by | Where |
|---|---|---|
| `X-CSRF-Token` | the inline editor (signed-in users) | every request to `<prefix>/graphql/query` |
| `Cache-Control: public, max-age=31536000, immutable` | the service | the bundle below `<prefix>/_ssr/assets/` |

## See also

- [Reference: decline reasons](reference-decline-reasons.md)
- [Reference: service end points](reference-service-endpoints.md)
- [The service worker, browser and CDN caches](service-worker-and-browser-caches.md)
- [Security model](security-model.md)
