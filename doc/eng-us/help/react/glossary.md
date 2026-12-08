---
title: Exponential React glossary
audience: user, editor, website-creator, admin, hosting
category: support
order: 97
summary: The words used in the Exponential React help - SSR, hydration, react_media, the SSR service, PHP fallback, pass, page cache, API answer cache, purge, cache tags, warm-up, site.config.json, enabledTypes, enabledModules, holdAliases, parity, view resolve, X-Exp-Self.
keywords: glossary, terms, SSR, server-side rendering, hydration, react_media, media, SSR service, PHP fallback, pass, page cache, API answer cache, purge, cache tags, warm-up, site.config.json, enabledTypes, enabledModules, holdAliases, parity, view resolve, X-Exp-Self, Valkey
type: help
---
# Exponential React glossary

| Term | Meaning |
|---|---|
| **API answer cache** | the SSR service's store of GraphQL answers, in the process or in Valkey |
| **Cache tags** | labels of everything a page shows (`X-Exponential-Cache-Tags`); a publish purges by them |
| **`enabledModules`** | the module pages React renders, in `site.config.json` |
| **`enabledTypes`** | the content classes React renders, in `site.config.json` |
| **`holdAliases`** | addresses kept on PHP, each with a reason, in `site.config.json` |
| **Hydration** | the browser taking over a page rendered on the server, so its menus and buttons work |
| **media** | the PHP design of the Fit & Healthy demo, the reference React matches |
| **Page cache** | the SSR service's store of rendered pages, kept on disk across restarts |
| **Parity** | how equal a React page is to the media page at the same address; measured by `exp:react:parity` |
| **Pass** | the service declining a page (status 501, `X-Exp-SSR: pass`) so PHP serves it |
| **PHP fallback** | PHP media serving a page React does not, shown as `X-Exp-Render: php-fallback` |
| **Purge** | marking cached pages as out of date and dropping API answers, by cache tag |
| **`react_media`** | the React design; it has no templates, so PHP falls through to media |
| **`site.config.json`** | the SSR service's site settings and switches, read at run time |
| **SSR** | server-side rendering: React draws the HTML on the server |
| **SSR service** | the Node.js program that renders React pages, on 127.0.0.1:7390 by default |
| **`sevenx_multisite_react`** | the site package that installs the multisite with React |
| **`sevenx_themes_react`** | the extension with the React design and its service |
| **Valkey** | an open source key-value store (compatible with Redis) for sharing API answers |
| **View resolve** | the kernel telling the service which media template applies to a page |
| **Warm-up** | the service rendering pages ahead of visitors: at start, after purges, regularly |
| **`X-Exp-Self`** | the signature of the installation's own requests, which the request shield recognizes |
