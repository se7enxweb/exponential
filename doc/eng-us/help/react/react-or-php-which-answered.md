---
title: "React or PHP: which answered?"
audience: website-creator, admin, editor, developer
category: website-creation
order: 4
summary: Tell in a second whether React or the PHP media design served a page - the X-Exp-Render header in curl and in the browser's developer tools, the reason a page was declined, and how to ask for the PHP page on purpose.
keywords: X-Exp-Render, react-ssr, php-fallback, X-Exp-SSR-Reason, X-Exp-SSR, off, curl, developer tools, network panel, which design, compare, declined
type: help
---
# React or PHP: which answered?

## In a terminal

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp-render'
# X-Exp-Render: react-ssr
curl -sI https://www.example.com/react/content/search | grep -i '^x-exp-render'
# X-Exp-Render: php-fallback       (when the search page is left to PHP)
```

`curl` never involves the browser's cache or a service worker, so it shows what the server sends.

## In the browser

1. Open the developer tools (F12) and the **Network** panel.
2. Reload the page and click the first request (the page itself).
3. Under **Response headers**, read `X-Exp-Render`.

If the header is missing, the answer came from the browser's cache or a service worker, not from the server: see
[The service worker](the-service-worker.md).

## Why was a page declined?

The service names the reason in `X-Exp-SSR-Reason` of its own answer. That answer is internal (the web server
replaces it with the PHP page), so ask the service directly on the server:

```bash
curl -sI http://127.0.0.1:7390/react/user/login | grep -i '^x-exp-ssr'
# X-Exp-SSR: pass
# X-Exp-SSR-Reason: module switched off
```

Common reasons: `method` (not GET or HEAD), `off`, `query` (a query string), `view parameters`, `module switched
off`, `session form`, `switched off: <class>`, `not ported: <class>`, `held back: <reason>`,
`block not ported: <block>`, `render takes longer than 3500 ms`, `error`. Each is explained in
[Why a page stays with PHP](why-a-page-stays-with-php.md).

## Ask for the PHP page on purpose

The request header `X-Exp-SSR: off` always gets the PHP media page at the same address:

```bash
curl -s -H 'X-Exp-SSR: off' https://www.example.com/react/recipes -o media.html
curl -s https://www.example.com/react/recipes -o react.html
```

`exp:react:parity` does exactly this, and compares the two for you: see [Compare React and media](compare-react-and-media.md).

## Which node answered?

On a site with several web nodes, a header such as `X-Exp-Node` (set by the hosting) names the node. Each node runs
its own SSR service, see [Several web nodes](several-web-nodes.md).
