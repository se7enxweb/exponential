# The decline contract and the PHP fallback
> Exponential React · developer and operations guide · [All pages](README.md)

How the SSR service says "PHP, please" for a page, why the answer carries two signals, and how the front turns it
into the PHP media page. This contract is what lets a site be partly React and always complete.

## The answer

```text
HTTP/1.1 501 Not Implemented
Content-Type: text/plain; charset=utf-8
X-Exp-SSR: pass
X-Accel-Redirect: @exp_ssr_php
X-Exp-SSR-Reason: not ported: ng_video
X-Request-Id: 9f2c1a7b3d4e5f60
Cache-Control: no-store

pass: not ported: ng_video
```

`pass()` in `ssr/src/server.ts` writes it. A render that fails (an API timeout, an exception) answers `503` with the
same headers and the reason `error`; the outer error handler answers `503` with `X-Exp-SSR: pass` and
`X-Accel-Redirect: @exp_ssr_php` as well.

## Why two signals

nginx can branch on the status of an upstream answer and on `X-Accel-Redirect`, but on no other header. So a decline
is both:

- a **5xx status** (`501`), caught by `proxy_intercept_errors on` and `error_page ... = @php`, and by the 5xx rule of
  vcc and Velocity;
- an **`X-Accel-Redirect: @exp_ssr_php`**, nginx's own way of handing a request to a named location; vcc's route
  names its PHP location `@exp_ssr_php`.

`X-Exp-SSR: pass` is the explicit signal Velocity's node module and humans read. A decline with a status below 500 and
no `X-Accel-Redirect` would reach the visitor behind nginx; the service never sends one.

## What the visitor gets

The front runs the same request through the site's PHP. The answer is media's page; vcc's route marks it:

```text
X-Exp-Render: php-fallback
```

With the nginx snippet, add the header in your `@php` location if you want the same marker.

A page rendered by Node is marked `X-Exp-Render: react-ssr`. No body of a declined answer is ever sent on.

## When the service declines

| Group | Reasons |
|---|---|
| the request is PHP's | `method`, `off`, `query`, `outside prefix`, `view parameters` |
| switched off | `module switched off`, `switched off: <class>`, `held back: <reason>` |
| sessions | `session form`, `signed in`, `not signed in`, `no session yet`, `no account` ... |
| not ported | `not ported: <class>`, `block not ported: <definition>[/<view>]`, `full view not ported` |
| data | `no content at the address (...)`, `no layout for the page`, `empty dynamic collection`, `paged collection without total` |
| time | `render takes longer than 3500 ms`, `media head unavailable: ...` |
| failure | `error` (status 503) |

The full list with explanations: [Reference: decline reasons](reference-decline-reasons.md).

## Declines are cached too

A decision to leave a content page to PHP is kept in the page cache like a page (`Entry.pass`), so the service does
not ask the API again on every request for a page it cannot draw. The reason is re-evaluated when the copy is rendered
again (after 60 s, or right after a purge). Switches that run before the cache (`enabledModules`, sessions) act at
once.

## Testing the contract

```bash
# what the visitor sees
curl -sI https://www.example.com/react/some/page | grep -i '^x-exp-render'
# what the service says, on the node
curl -sI http://127.0.0.1:7390/react/some/page | grep -iE '^(HTTP|x-exp-ssr|x-accel)'
# the PHP page on purpose
curl -sI -H 'X-Exp-SSR: off' https://www.example.com/react/some/page | grep -i '^x-exp-render'
```

## See also

- [How a request flows](request-flow.md)
- [Why did PHP answer?](why-php-answered.md)
- [Reference: HTTP headers](reference-http-headers.md)
- [Rolling back](rolling-back.md)
