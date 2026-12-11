---
title: Exponential React FAQ
audience: user, editor, website-creator, admin, hosting, non-technical
category: support
order: 96
summary: Short answers about Exponential React - what it is, what it costs, which pages are React, what happens when Node is down, editing, speed, SEO, languages, the shop, switching back, versions and license.
keywords: FAQ, questions, Exponential React, react_media, Node.js, PHP fallback, license, MIT, LGPL, GPL, versions, single-page app, SEO, speed, shop, languages, switch back, Docker
type: help
---
# Exponential React FAQ

**What is it?**
The media design of Exponential drawn by React on the server, with the PHP design as its safety net.
[What Exponential React is](what-exponential-react-is.md).

**Is it a single-page app?**
No. Every page is rendered on the server and works without JavaScript; links are normal links.

**Which pages are React?**
Front, landing and topic pages, articles, blog posts, news, categories, recipes, galleries, contact forms, the site
map, the forgotten password form, the cart, the search page and the 404 page, each switched on in
`site.config.json`. [Pages React renders today](pages-react-renders-today.md).

**What if the Node.js service is down?**
Visitors get the same pages from PHP. [The PHP fallback](the-php-fallback.md).

**Do editors need to learn anything?**
No. [Editing a React site](editing-a-react-site.md).

**Is it faster?**
Pages come from the SSR page cache, ready before anyone asks. React was built to answer at least as fast as the PHP
design.

**Is it good for SEO?**
Yes: complete server HTML and the same head tags as media. [SEO and head tags](seo-and-head-tags.md).

**Does the shop work?**
Yes. The cart is drawn by React, the checkout and payment steps by the kernel. [The shop and the cart](shop-and-cart.md).

**Several languages?**
One service per language siteaccess. [Languages on a React site](languages-on-a-react-site.md).

**What does it need?**
Exponential 6.0.15, the media design, and Node.js 22 or later on the web server.

**Can we switch back?**
At any time. [Switch back to media](switch-back-to-media.md).

**Do I need Valkey or Redis?**
No. Valkey shares API answers between services and nodes when you have it.

**Is there a Docker image?**
None ships; the service is one Node.js file tree (`ssr/dist`) and runs anywhere Node.js 22 runs.

**Which version?**
`sevenx_themes_react` counts on in its last position (0.0.1.x) until the release gate is passed; a 1.x release follows,
as for the TypeScript SDK, whose packages are on npm at 1.0.2 (`@exponentialcms/api` and `@exponentialcms/mock` at
1.0.3).

**Under which license?**
`MIT OR LGPL-2.1-or-later OR GPL-2.0-or-later`, at your choice, the same as the `@exponentialcms` SDK packages.

**Can I use it on another design?**
The components copy media's templates and classes. Another design forks the extension; its guide "Fork us please!"
explains how.
