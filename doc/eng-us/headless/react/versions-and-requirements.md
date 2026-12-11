# Versions and requirements
> Exponential React · developer and operations guide · [All pages](README.md)

Which versions of Exponential, PHP, Node.js and React the React design needs, which kernel features each part of it
uses, and how the versions of the extension and its SSR bundle are numbered.

## The extension

| Item | Value |
|---|---|
| Extension | `sevenx_themes_react` |
| Composer package | `se7enxweb/sevenx-themes-react` |
| Current release | 0.0.1.5 (the kernel's root `composer.json` requires `~0.0.1.5`) |
| PHP | `^7.4 \|\| ^8.0` (`composer.json`); the PHP parts are the two console commands and the upgrade step |
| License | `MIT OR LGPL-2.1-or-later OR GPL-2.0-or-later` |
| Needs | `sevenx_themes_media` (the design `media`: stylesheets, images, templates, fallback) |

The release numbers count on in the last position (0.0.1.4, 0.0.1.5, then 0.0.1.6 ...). The version is written in
`ezinfo.php` and `extension.xml`, and the SHA-256 of the release's prebuilt SSR bundle is pinned in
`ssr/bundle.sha256` in the same tagged commit:

```text
4530f0e1600d6e2cb4b30dbc0265854e42fe456e8fdc6e4b882a58b8e6ba2514  sevenx_themes_react-ssr-dist-0.0.1.5.tar.gz
```

## The SSR service

| Item | Value |
|---|---|
| Node.js | 22 or later (`"engines": {"node": ">=22"}`); the extension's CI builds and tests on 22 and 24 |
| React | `react` and `react-dom` `^19.2.0` |
| Build | Vite 7 (`vite.client.config.ts`, `vite.server.config.ts`), TypeScript 5.9 in strict mode |
| SDK | [`@exponentialcms/client`](https://www.npmjs.com/package/@exponentialcms/client), [`layouts`](https://www.npmjs.com/package/@exponentialcms/layouts), [`query`](https://www.npmjs.com/package/@exponentialcms/query), [`react`](https://www.npmjs.com/package/@exponentialcms/react), [`richtext`](https://www.npmjs.com/package/@exponentialcms/richtext), [`write`](https://www.npmjs.com/package/@exponentialcms/write), from npm with `^1.0.2` ranges (1.0.2 at release 0.0.1.16); `ssr/package-lock.json` resolves them from `registry.npmjs.org` |
| Runtime files | `ssr/dist/server.js`, `ssr/dist/lib.js` and the browser bundle `ssr/dist/client/`; no `node_modules` at run time |

vcc picks Plesk's Node builds (`/opt/plesk/node/<major>/bin/node`), preferring 24, then 22, and refuses a node
without Node 22 or newer.

## The kernel

The service reads everything through the API contract. These kernel features of Exponential 6.0.15 (main branch,
December 2026) are used:

| Kernel feature | Used for | Without it |
|---|---|---|
| GraphQL API on for the siteaccess (`exp:graphql:enable`) | every page | every page comes from PHP |
| `view.resolve` with `kernelError` (set `view`) | media's 404 pages drawn by React | the 404 page comes from PHP |
| `search.page` / `searchPage` (set `search`) | the search page | the search page comes from PHP |
| `accountForms` (`expGraphQLAccountFormsExtension`) | sign-in, profile, registration, basket for one session | those pages come from PHP |
| `Content.formFields` | contact forms | the contact form comes from PHP |
| `LayoutBlock.totalCount` | paged layout collections (Load more) | the layout query goes without totals; paged blocks decline |

The kernel pull requests that brought them: `view.resolve` and `seo.resolve` `kernelError` (482), `search.page`
(479, refined in 486), account forms (484), `Content.formFields` (478).

The service probes several of these at run time: a layout query refused for `totalCount` is retried without it and
asked again after five minutes, and a missing `viewResolve` simply leaves error pages to PHP. A newer kernel reaches
the pages without a restart of the service.

## The front

| Front | Version |
|---|---|
| vcc node engine (Plesk) | vcc 0.2.6 or later; `--prefix=/` for a whole host from vcc's 2026-12-07 release |
| Velocity node module | the Velocity release that contains the `node` module (`docs/node.md` in the Velocity repository) |
| plain nginx | any nginx with `proxy_intercept_errors` and named locations |

## Browsers

The pages are media's HTML and CSS. Hydration needs a browser with ES modules (`type="module"`); without it, or with
JavaScript off, the server's HTML is a complete page.

## See also

- [The parts](architecture-parts.md)
- [Building the SSR service](building-the-ssr-service.md)
- [The prebuilt bundle](prebuilt-bundle.md)
- [Compatibility and upgrades of the API](../compatibility-and-upgrades.md)
