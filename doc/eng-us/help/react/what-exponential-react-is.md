---
title: What Exponential React is
audience: user, editor, website-creator, non-technical
category: getting-started
order: 2
summary: Exponential React in plain words - the same media site, drawn by React on the server and taken over by the browser, with the PHP design as a safety net - and what visitors, editors and administrators notice.
keywords: Exponential React, React, what is, server-side rendering, SSR, hydration, react_media, media, Fit & Healthy, Node.js, fallback, plain words
type: help
---
# What Exponential React is

Exponential React is a way of drawing the public pages of a site with **React**, the JavaScript library for user
interfaces, while the content stays in Exponential.

## The same site, drawn another way

The media design (`media`) is the PHP design of the Fit & Healthy demo site. Its React copy is called
**`react_media`**. Both use:

- the same content, from the same database;
- the same addresses (URL aliases, view parameters, redirects);
- the same stylesheets, fonts and images, unchanged;
- the same markup, compared page by page with the command `exp:react:parity`.

A visitor who opens a React page and the same page in PHP sees the same page.

## What happens when a page is opened

1. The web server sends the request to the **SSR service**, a small Node.js program on the same server.
2. The service asks Exponential's GraphQL API for the page's content and renders the complete HTML with React.
3. The browser shows the finished page at once, then loads a small script and takes the page over (hydration):
   menus, the search box and the color mode button become interactive.

If the service does not render a page, or does not answer in time, the web server serves the same page from PHP.
The response header `X-Exp-Render` says which one answered: `react-ssr` or `php-fallback`.

## What each group notices

| Who | What changes |
|---|---|
| Visitors | Usually nothing, apart from quick pages. Everything works without JavaScript too. |
| Editors | Nothing in the administration. Signed-in editors can also change a page's title and intro on the page itself. |
| Site builders | A file, `ssr/site.config.json`, switches page types and module pages to React one by one. |
| Administrators | One more service to run (Node.js 22 or later), with its own caches, health check and log. |

## Optional, and reversible

`react_media` is an addition, never a replacement. A site switches between `media` and `react_media` at any time
and in either direction; content, addresses and settings are shared. See
[Switch back to media](switch-back-to-media.md).

## Related pages

- [How a React page is made](how-a-react-page-is-made.md)
- [Pages React renders today](pages-react-renders-today.md)
- [Exponential React: start here](README.md)
