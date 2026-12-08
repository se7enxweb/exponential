---
title: How a React page is made
audience: website-creator, admin, developer, editor
category: website-creation
order: 3
summary: The path of one request on a React site - web server, SSR service, GraphQL API, page cache, PHP fallback, hydration - with the headers that show each step.
keywords: request, SSR service, Node.js, GraphQL, view resolve, page cache, X-Exp-Render, X-Exp-SSR, X-Accel-Redirect, hydration, PHP fallback, react_media, pass, 501
type: help
---
# How a React page is made

## The path of a request

1. **The web server** (vcc, the Velocity node module, or nginx) receives a `GET` or `HEAD` request below the React
   siteaccess's prefix and passes it to the SSR service on `127.0.0.1:7390`. Every other method (a form `POST`),
   static files and requests with the header `X-Exp-SSR: off` go straight to PHP.
2. **The SSR service** looks in its page cache. A fresh copy is sent at once (`X-Exp-SSR-Cache: HIT`); an older one
   is sent at once too (`STALE`) while one render refreshes it in the background.
3. **Without a copy**, the service asks the GraphQL API of the siteaccess for the page: the node at the address, its
   layout and blocks, the menus and the site information. The kernel's view resolve tells it which template the
   media design would use, so React picks the matching component.
4. **React renders** the whole page to HTML. The head (title, description, canonical address, Open Graph tags) is
   written as media's page layout writes it, with media's own stylesheet links.
5. **Or the service declines**: for a page it has no component for, a page switched off, or a page that needs the
   visitor's session, it answers status 501 with `X-Exp-SSR: pass` and `X-Accel-Redirect: @exp_ssr_php`. The web
   server then serves the PHP media page. The visitor never sees the 501.
6. **In the browser**, the page is complete before any script runs. A small bundle below `<prefix>/_ssr/assets/`
   then hydrates it.

## The headers to look at

| Header | Meaning |
|---|---|
| `X-Exp-Render: react-ssr` | React rendered this page |
| `X-Exp-Render: php-fallback` | PHP media answered (declined, timed out, or the service is down) |
| `X-Exp-SSR-Cache` | `HIT`, `STALE`, `MISS`, or `BYPASS` for a page drawn for one session |
| `X-Exponential-Cache-Tags` | the cache tags of everything the page shows, for purges |
| `X-Request-Id` | the id of the request in the service's log |

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp'
```

## Where the data comes from

Only from the public API, read anonymously: the service never reads the database and never holds a visitor's
identity. That is why every React page shows what an anonymous visitor may see, and why it can be cached and shared.

## Related pages

- [React or PHP: which answered?](react-or-php-which-answered.md)
- [The PHP fallback](the-php-fallback.md)
- [Caching overview](caching-overview.md)
