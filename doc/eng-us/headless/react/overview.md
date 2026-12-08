# Exponential React for developers and operators: overview
> Exponential React · developer and operations guide · [All pages](README.md)

This page explains what Exponential React is, which pieces it consists of, and where to start reading depending on
whether you develop page types, run the service, or both.

## What Exponential React is

Exponential React is the `media` design of the extension `sevenx_themes_media`, rendered by React. It ships as the
extension `sevenx_themes_react` (Composer `se7enxweb/sevenx-themes-react`, version 0.0.1.5), which provides:

- the design **`react_media`**, listed before `media` in a siteaccess's design list;
- a small **Node.js server-side rendering (SSR) service** in `ssr/` (TypeScript, React 19, Vite) that renders whole
  HTML documents with media's markup and stylesheets;
- the console commands **`exp:react:parity`** (compare a page with its PHP twin) and **`exp:react:config`** (write
  the service's site settings);
- the upgrade step **`expReactUpgradeStepSsrBundle`**, which puts the prebuilt service in place after an update.

The site package **`sevenx_multisite_react`** installs a complete media multisite with the extension active and the
design `react_media` on its public siteaccess.

## The three promises

| Promise | How it is kept |
|---|---|
| The same site | one component per media template, media's class names and markup, media's stylesheets unchanged; the parity gate compares DOM, head and screenshots |
| Data only from the API contract | every page is read through the Exponential GraphQL API (`@exponentialcms/client`, `@exponentialcms/layouts`); `view.resolve`, `search.page` and `accountForms` answer what a template would otherwise compute |
| Always a page | a page the service does not render is declined, and the front serves the PHP `media` page of the same address; when Node is down, PHP answers every page |

## A request in one paragraph

The front (Plesk's nginx through vcc, Velocity's node module, or a plain nginx) sends `GET` and `HEAD` requests below
the siteaccess prefix to the SSR service on `127.0.0.1:7390`. The service answers from its page cache or renders the
page from API answers. A page it cannot draw as media does is answered with `501` and `X-Exp-SSR: pass`, and the
front serves PHP. Every answer says who rendered it: `X-Exp-Render: react-ssr` or `X-Exp-Render: php-fallback`.

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp'
# X-Exp-Render: react-ssr
# X-Exp-SSR-Cache: HIT
```

## What React draws today

Switched on by name in `ssr/site.config.json`: the front page, landing and topic pages, articles, blog posts, news,
categories, recipes, galleries, contact forms, the site map, the search page, the basket, the forgotten password page,
the sign-in, profile and registration pages for one session, and media's 404 pages. Every other page comes from PHP
media through the same address, so a partly ported site is always complete.

## Where to read next

| You want to | Start with |
|---|---|
| understand the moving parts | [The parts](architecture-parts.md), [How a request flows](request-flow.md) |
| port a page type or a block | [Porting overview](porting-overview.md), [Porting a block](porting-a-block.md) |
| prove a port | [The parity gate](parity-gate.md) |
| install, build and deploy | [Building the SSR service](building-the-ssr-service.md), [Running with vcc](running-with-vcc.md) |
| upgrade an installation | [Upgrading with xne](xne-upgrade.md) |
| keep it fast and fresh | [The page cache](page-cache.md), [Purging with webhooks](purging-and-webhooks.md) |
| find out why PHP answered | [Why did PHP answer?](why-php-answered.md) |
| look up a setting | [Environment variables](reference-environment.md), [site.config.json keys](reference-site-config.md) |

The editor and administrator help for the React site is a separate set of pages in the help center.

## Requirements in short

- Exponential 6.0.15 with `sevenx_themes_media` and `sevenx_themes_react`.
- The GraphQL API switched on for the siteaccess, and the feature sets `view` and `search` in its `rest.ini`.
- Node.js 22 or 24 on each web node. The built service needs no `node_modules`.

Details: [Versions and requirements](versions-and-requirements.md).

## See also

- [Glossary](glossary.md)
- [Headless Exponential: start here](../README.md)
- [View resolve](../view-resolve.md)
- [Exponential Layouts through the API](layouts-api.md)
