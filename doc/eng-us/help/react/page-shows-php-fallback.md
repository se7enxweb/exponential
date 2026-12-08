---
title: A page shows php-fallback
audience: admin, website-creator
category: support
order: 91
summary: A single page of a React site is served by PHP (X-Exp-Render php-fallback) - how to find the reason in one command, and what to do for each reason.
keywords: php-fallback, one page, declined, X-Exp-SSR-Reason, reason, switched off, not ported, held back, block not ported, view parameters, query, session form, render takes longer
type: help
---
# A page shows php-fallback

**Symptom:** `X-Exp-Render: php-fallback` on one page, `react-ssr` on others.

This is not an error: the visitor got the same page from PHP. Find out why on the server:

```bash
curl -sI http://127.0.0.1:7390/react/<address> | grep -i '^x-exp-ssr'
```

| `X-Exp-SSR-Reason` | What to do |
|---|---|
| `switched off: <class>` | switch the class on if it is ready ([page types](switch-page-types-on-and-off.md)), then purge |
| `module switched off` | switch the module page on ([module pages](switch-module-pages-on-and-off.md)) |
| `held back: <reason>` | the address is in `holdAliases`; release it when the reason is fixed ([hold back a page](hold-back-a-page.md)) |
| `not ported: <class>` | nothing: React has no component for this class |
| `block not ported: <block>` | nothing: a block of the layout is not drawn by React ([blocks](blocks-react-renders.md)) |
| `view parameters`, `query` | nothing: pages after the first of a list, and query strings, stay with PHP |
| `session form` | nothing: you have a session cookie; open the page in a private window to see the React page |
| `render takes longer than 3500 ms` | nothing for a first visit; if it stays, see [render time limits](render-time-limits.md) |
| `error` (status 503) | read the service log for the request id ([health check and logs](health-check-and-logs.md)) |

The service answers nothing at all (connection refused)? See [The Node.js service is down](node-service-is-down.md).

## After a fix

Purge the page so the cached decision is dropped:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'
```

## Related pages

- [Why a page stays with PHP](why-a-page-stays-with-php.md)
