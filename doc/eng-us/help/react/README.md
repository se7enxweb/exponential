---
title: "Exponential React: start here"
audience: user, editor, website-creator, admin, hosting
category: website-creation
order: 1
summary: What Exponential React is - the media design rendered by React on the server, with PHP as the automatic fallback - and a map of every help page about it, for visitors, editors, site builders and administrators.
keywords: Exponential React, React, react_media, sevenx_themes_react, sevenx_multisite_react, server-side rendering, SSR, Node.js, media design, help, start here, overview
type: help
---
# Exponential React: start here

**Exponential React** is the public site of the media design (the Fit & Healthy demo), drawn by React. A small
Node.js service renders each page on the server, the browser takes it over (hydration), and every page also works
without JavaScript. Content, addresses, stylesheets and markup are those of the PHP `media` design, so visitors see
the same site, and editors keep working in the administration exactly as before.

Three packages make it up:

| Package | What it is |
|---|---|
| `sevenx_themes_react` (Composer: `se7enxweb/sevenx-themes-react`) | The extension with the design `react_media` and its Node.js SSR service |
| `sevenx_multisite_react` | The site package: the media multisite with its public siteaccess on `react_media` |
| `sevenx_themes_media` | The PHP `media` design that React matches and falls back to |

Any page React does not render (yet) is served by the PHP media design, automatically. A site is never incomplete,
and it never shows an error because the Node.js service is busy or down.

## For visitors

- [What Exponential React is](what-exponential-react-is.md)
- [Visiting without JavaScript](visiting-without-javascript.md)
- [Dark mode and color modes](dark-mode-and-color-modes.md)
- [Accessibility](accessibility.md)
- [The browser check: "One moment, please"](the-browser-check-one-moment-please.md)
- [Search on a React site](search-on-a-react-site.md)
- [The shop and the cart](shop-and-cart.md)
- [Forms and the contact form](forms-and-the-contact-form.md)
- [Signing in and your account](signing-in-and-your-account.md)
- [The 404 and error pages](the-404-and-error-pages.md)

## For editors

- [Editing a React site](editing-a-react-site.md)
- [Editing in place](editing-in-place.md)
- [When your changes appear](when-your-changes-appear.md)
- [Preview and version view](preview-and-version-view.md)
- [Layouts and blocks on React pages](layouts-and-blocks-on-react-pages.md)
- [Images on React pages](images-on-react-pages.md)
- [Rich text and tables of contents](rich-text-and-tables-of-contents.md)
- [Languages on a React site](languages-on-a-react-site.md)
- [FAQ for editors](editor-faq.md)

## For site builders

- [How a React page is made](how-a-react-page-is-made.md)
- [Siteaccesses: react, site, admin and editor](siteaccesses-react-site-admin-editor.md)
- [Install with the site package](install-with-the-site-package.md) and [what the installer does](what-the-installer-does.md)
- [Add React to an existing media site](add-react-to-an-existing-media-site.md) and [switch back to media](switch-back-to-media.md)
- [Compare React and media](compare-react-and-media.md)
- [The demo site](the-demo-site.md)
- [The file site.config.json](site-config-json.md), [exp:react:config](write-the-site-settings-exp-react-config.md)
- [Switch page types on and off](switch-page-types-on-and-off.md), [module pages](switch-module-pages-on-and-off.md),
  [hold back a page](hold-back-a-page.md)
- [Pages React renders today](pages-react-renders-today.md), [blocks React renders](blocks-react-renders.md),
  [why a page stays with PHP](why-a-page-stays-with-php.md)
- [Menus and footer](menus-and-footer.md), [design and stylesheets](design-and-stylesheets.md)
- [SEO and head tags](seo-and-head-tags.md), [canonical addresses](canonical-addresses-and-duplicate-content.md)

## For administrators

- [Running the SSR service](running-the-ssr-service.md): [with vcc](run-with-vcc.md),
  [with Velocity](run-with-velocity.md), [with systemd and nginx](run-with-systemd-and-nginx.md)
- [SSR service settings](ssr-service-settings.md), [health check and logs](health-check-and-logs.md)
- [The PHP fallback](the-php-fallback.md), [render time limits](render-time-limits.md),
  [React or PHP: which answered?](react-or-php-which-answered.md)
- [Caching overview](caching-overview.md): [the SSR page cache](the-ssr-page-cache.md),
  [the API answer cache and Valkey](the-api-answer-cache-and-valkey.md),
  [purging with the webhook](purging-with-the-webhook.md), [purging by hand](purging-by-hand.md),
  [Velocity, exphttpcache and a CDN](velocity-response-cache-exphttpcache-and-cdn.md)
- [Sessions and signed-in visitors](sessions-and-signed-in-visitors.md),
  [permissions and what React shows](permissions-and-what-react-shows.md)
- [The request shield and React](the-request-shield-and-react.md), [the public read key](public-read-key.md),
  [the GraphQL API for the siteaccess](graphql-api-for-the-siteaccess.md),
  [security of the SSR service](security-of-the-ssr-service.md)
- [Upgrading with xne](upgrading-with-xne.md), [the prebuilt SSR bundle](the-prebuilt-ssr-bundle.md),
  [several web nodes](several-web-nodes.md)

## When something is not right

- [Troubleshooting](troubleshooting.md)
- [A page shows php-fallback](page-shows-php-fallback.md)
- [A page is stale after publishing](stale-page-after-publishing.md)
- [The service worker](the-service-worker.md)
- [The Node.js service is down](node-service-is-down.md)
- [Editing in place does not save](inline-editing-does-not-save.md)
- [FAQ](faq.md) and [glossary](glossary.md)

## Related pages

- The extension's own guides for React developers and integrators (English and German):
  [sevenx_themes_react documentation](https://github.com/se7enxweb/sevenx_themes_react/blob/main/doc/eng-us/index.md)
- [Request shield: start here](../request-shield/README.md)
- [Demo mode](../demo-mode.md)
