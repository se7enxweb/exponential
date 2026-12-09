# How a request flows: front, SSR service, PHP fallback
> Exponential React · developer and operations guide · [All pages](README.md)

This page follows one visitor request from the web server to the SSR service and, when needed, back to PHP. It
covers the three fronts that ship (vcc on Plesk, Velocity's node module, plain nginx with systemd) and which requests
never reach Node.

## The path of a page

```text
visitor ──> front (Plesk nginx via vcc | Velocity node module | nginx snippet)
              │ GET/HEAD below the prefix, not a static file, no X-Exp-SSR: off
              v
           SSR service 127.0.0.1:7390 (ssr/dist/server.js)
              │ page cache HIT/STALE ─────────────────────────────> 200 X-Exp-Render: react-ssr
              │ MISS: API queries (GraphQL, X-Siteaccess) + render
              │ declined or failed: 501/503 X-Exp-SSR: pass
              v
           front serves PHP media for the same request ──────────> X-Exp-Render: php-fallback
```

## What the front sends to Node

| Request | Goes to |
|---|---|
| `GET` or `HEAD` below the prefix (`/react/...`) | the SSR service |
| the service's browser bundle below `<prefix>/_ssr/` (`/react/_ssr/assets/*.js`) | the SSR service, whatever the extension |
| any other method (`POST`, `PUT` ...) | PHP |
| a request with `X-Exp-SSR: off` | PHP (the parity check and the service itself ask so) |
| a static file under the prefix that exists on disk | the web server sends the file |
| another path with a static file extension | PHP, never Node |
| paths outside the prefix | as before (PHP, static files) |

The service forwards nothing itself: it receives the visitor's headers (`Cookie`, `Accept-Language` ...), plus
`X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host` and an `X-Request-Id` that it reuses in its answer and log.

## Inside the service

`handle()` in `ssr/src/server.ts` works in this order:

1. `/_ssr/health`, `/_ssr/purge` (POST), `/_ssr/webhook` (POST) and `<prefix>/_ssr/assets/*` are served directly.
2. `declineReason()`: a method other than `GET`/`HEAD` (`method`), `X-Exp-SSR: off` (`off`), or a query string
   (`query`, except on the search page, which ignores it as media does).
3. `parseRequestPath()` splits the address into the URL alias inside the siteaccess and its view parameters; an address
   outside the prefix is declined (`outside prefix`); view parameters are declined (`view parameters`), except on
   `content/search`.
4. Module pages: a page not in `enabledModules` goes to PHP (`module switched off`); pages drawn for one session
   (sign-in, profile, registration, basket, wish list) are rendered per request with the visitor's cookie; other
   module pages go to PHP for a visitor with a session (`session form`).
5. Content pages: `cached(alias)` answers from the page cache or renders through `loadPage()`; search pages use their
   own cache.
6. A redirect media would send (an author page, `ng_person`) is answered with the same `302` and body.

## The three fronts

| Front | Routing | Fallback |
|---|---|---|
| vcc (Plesk) | a `location ^~ /react/` block in the site's `vhost_nginx.conf`, between `# BEGIN node-ssr` and `# END node-ssr` | the named location `@exp_ssr_php`, which proxies to the site's PHP (vc instance, `vcc front` target or Apache) |
| Velocity | the `node` module and the host's `node` option (`upstream`, `prefix`, `timeout`) | Velocity runs the request again through its normal PHP path |
| nginx + systemd | the `location ^~ /react/` snippet in `ssr/systemd/README.md` | `error_page 418 500 501 502 503 504 = @php` |

On Plesk, Apache serves PHP behind nginx; the route to Node is written into nginx by vcc, and Apache answers the
fallback. A server with Apache alone puts one of these fronts in front of it.

## The front's own fallbacks

Besides the service's decline, the front serves PHP when Node refuses the connection, does not connect within 2 s,
does not answer within its timeout (vcc `node_timeout` 5 s, Velocity `timeout` 5 s, nginx `proxy_read_timeout 5s` in
the snippet), or answers any 5xx. So a stopped service never shows an error page: the site is PHP media until Node is
back.

## See also

- [The decline contract and the PHP fallback](decline-and-fallback.md)
- [The render cap](render-wait-cap.md)
- [Running with vcc](running-with-vcc.md)
- [Running behind Velocity](running-with-velocity.md)
- [Running with systemd and nginx](running-with-systemd-and-nginx.md)
