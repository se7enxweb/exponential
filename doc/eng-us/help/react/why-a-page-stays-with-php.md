---
title: Why a page stays with PHP
audience: website-creator, admin, developer
category: website-creation
order: 22
summary: Every reason the SSR service leaves a page to the PHP media design - the X-Exp-SSR-Reason values - with what each means and whether there is anything to do.
keywords: X-Exp-SSR-Reason, pass, declined, php-fallback, method, query, view parameters, module switched off, session form, switched off, not ported, held back, block not ported, render takes longer, media head unavailable, error, signed in, no session yet
type: help
---
# Why a page stays with PHP

When the SSR service does not render a page, it says why in `X-Exp-SSR-Reason` (ask it directly on the server:
`curl -sI http://127.0.0.1:7390/<prefix>/<address>`). The visitor gets the PHP media page in every case.

| Reason | Meaning | Anything to do? |
|---|---|---|
| `method` | not `GET` or `HEAD` (a form post) | no: the kernel handles every post |
| `off` | the request asked for PHP (`X-Exp-SSR: off`) | no |
| `query` | the address has a query string (`?...`), except on the search page | no: query strings are media's own |
| `view parameters` | the address has view parameters such as `(offset)/12` | no: list pages after the first stay with PHP |
| `outside prefix` | the address is not below the siteaccess's prefix | check `EXP_SSR_PATH_PREFIX` |
| `module switched off` | a module page that is not in `enabledModules` | switch it on if you want it ([module pages](switch-module-pages-on-and-off.md)) |
| `session form` | a module page for a visitor with a session: only PHP writes the session's form token | no |
| `signed in`, `not signed in`, `no session yet` | a page drawn per session that does not fit this visitor (the sign-in form for someone signed in ...) | no |
| `switched off: <class>` | the class is not in `enabledTypes` | switch it on ([page types](switch-page-types-on-and-off.md)) |
| `not ported: <class>` | React has no component for this class | no: PHP serves it |
| `held back: <reason>` | the address is in `holdAliases` | remove it when the reason is fixed ([hold back a page](hold-back-a-page.md)) |
| `block not ported: <block>` | the page's layout has a block React does not draw | no ([blocks](blocks-react-renders.md)) |
| `no layout for the page` | a layout page without a layout | check the layout rules in the administration |
| `render takes longer than 3500 ms` | the first render of this page was slow: PHP answered this visitor, the render goes on and is kept | usually nothing ([render time limits](render-time-limits.md)) |
| `media head unavailable: ...` | the service could not read the media page head (stylesheet links) | check that PHP answers `X-Exp-SSR: off` requests |
| `error` (status 503) | the render failed, for instance the API did not answer | read the service log ([health check and logs](health-check-and-logs.md)) |

A refused connection or a timeout (the service is down or overloaded) never reaches the service at all: the web
server serves PHP. See [The Node.js service is down](node-service-is-down.md).

## Decisions are cached too

A page left to PHP is remembered in the page cache like a rendered one, so the service does not ask the API again
for every visit. After you switch a class or address on, purge to have it rendered at once:
[Purging by hand](purging-by-hand.md).
