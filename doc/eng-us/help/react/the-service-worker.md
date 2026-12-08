---
title: The service worker and React pages
audience: admin, editor, user
category: support
order: 93
summary: Why a React page can look old for a reload or two - the media design's service worker, registered by PHP pages for anonymous visitors, can answer navigations to React pages of the same origin - how to recognize and rule it out.
keywords: service worker, sw.js, index.js, exp-service-worker.js, stale page, old page, browser, DevTools, Application, Bypass for network, X-Exp-Render missing, offline, cache
type: help
---
# The service worker and React pages

The PHP media design registers a **service worker** for anonymous visitors (`exp-service-worker.js` registers
`/index.js`, or `/sw.js` on older installations). React pages do not register it. But a service worker belongs to
the site's address, not to a page: a visitor who once saw a PHP page of the same site (a login form, a page React
declines) may have it installed, and it can then answer React pages too.

## Symptoms

- A page looks old for a reload or two after a deploy or a publish.
- In the browser's network panel, the page's answer has no `X-Exp-Render` header (it came from the worker).
- `curl` shows the new page while the browser shows the old one.

## Rule it out

1. Open the developer tools, **Application**, **Service workers**.
2. Is a worker active for the site? Tick **Bypass for network** and reload, or click **Unregister**.
3. Or open the page in a private window.

`curl` never involves a worker, and the screenshot comparison of `exp:react:parity --screens` blocks service workers,
so both always show what the server sends.

## For administrators

The worker steps aside for visitors with a session cookie, so signed-in editors are not affected. A visitor's worker
updates itself on a later visit; there is nothing to purge on the server for it.

## Related pages

- [A page is stale after publishing](stale-page-after-publishing.md)
- [Caching overview](caching-overview.md)
