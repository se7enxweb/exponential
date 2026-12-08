# Exponential React: developer and operations guide

**What this is.** The documentation for developers and operators of Exponential React: the design `react_media`
(extension `sevenx_themes_react`), the `media` design of `sevenx_themes_media` rendered by React on the server and
hydrated in the browser, with the PHP `media` design answering every page React does not draw. It covers the
architecture of the SSR service, the content API it reads, porting a page type with the parity gate, building,
deploying and upgrading, operations, and a reference for every setting, header, end point, command and operation.

**When to use it.** Read it when you run a site with the siteaccess on `react_media`, port another page type,
build your own React design on the same API, or operate the SSR service on one or several web nodes.

Editors and administrators find the help for their work in the help center; the extension itself carries its
guides for React designers in `extension/sevenx_themes_react/doc/`. The kernel side of the API is documented in
[Headless Exponential](../README.md), especially [View resolve](../view-resolve.md), [Search](../search.md) and
[Layouts](../layouts.md).

## Start and architecture

What Exponential React is, how a request flows from the web server through the SSR service to the PHP fallback, and how the caches keep pages fast.

| # | Page |
|---|---|
| 1 | [Exponential React for developers and operators: overview](overview.md) |
| 2 | [Glossary](glossary.md) |
| 3 | [Versions and requirements](versions-and-requirements.md) |
| 4 | [The parts: design, SSR service, commands, site package](architecture-parts.md) |
| 5 | [How a request flows: front, SSR service, PHP fallback](request-flow.md) |
| 6 | [The decline contract and the PHP fallback](decline-and-fallback.md) |
| 7 | [Server rendering and hydration](rendering-and-hydration.md) |
| 8 | [The page cache of the SSR service](page-cache.md) |
| 9 | [The render cap: how long a visitor ever waits](render-wait-cap.md) |
| 10 | [The warm-up crawl](warm-up.md) |
| 11 | [The API answer cache (in process or Valkey)](api-answer-cache.md) |
| 12 | [Purging with the kernel's webhooks](purging-and-webhooks.md) |
| 13 | [Reading media's page head (stylesheets and head scripts)](media-head.md) |
| 14 | [The design chain: react_media, media and the fallback](design-chain.md) |
| 15 | [Several web nodes and load balancers](several-web-nodes.md) |

## The content API it uses

Every query and operation the SSR service sends to the kernel: the page query, view.resolve, search.page, accountForms, the layouts, REST equivalents and the settings that switch them on.

| # | Page |
|---|---|
| 16 | [The content API the SSR service uses](api-overview.md) |
| 17 | [The page query: loadPage() step by step](graphql-page-query.md) |
| 18 | [view.resolve (viewResolve) in the SSR service](view-resolve-in-react.md) |
| 19 | [Kernel errors and media's error pages (kernelError)](kernel-errors-and-error-pages.md) |
| 20 | [search.page (searchPage): the site's search page from the API](search-page-operation.md) |
| 21 | [accountForms: the user pages from the session end point](account-forms.md) |
| 22 | [Exponential Layouts through the API: zones, blocks, totals](layouts-api.md) |
| 23 | [The same operations over REST (/api/content/v1)](rest-content-api.md) |
| 24 | [Switching on GraphQL and the feature sets (rest.ini EnabledSetList)](enabling-feature-sets.md) |
| 25 | [The session end point <prefix>/graphql/query](graphql-session-endpoint.md) |
| 26 | [Load more: paged layout collections](load-more-endpoint.md) |
| 27 | [Content.formFields: forms that post to the kernel](form-fields-api.md) |
| 28 | [Rich text, links and table-of-contents anchors](rich-text-and-links.md) |
| 29 | [The document head: title, canonical, Open Graph, JSON-LD](head-and-seo.md) |

## Porting and the parity gate

Moving a page type from the PHP media design to React, step by step, and proving it is the same page.

| # | Page |
|---|---|
| 30 | [Porting a page type: the method](porting-overview.md) |
| 31 | [Porting a page type, step by step](porting-step-by-step.md) |
| 32 | [From media's templates to React components](template-to-component-map.md) |
| 33 | [Full views: FULL_VIEWS, LAYOUT_PAGES, REDIRECT_TO_ROOT](full-views.md) |
| 34 | [Item views and ITEM_SELECTION](item-views.md) |
| 35 | [Porting an Exponential Layouts block](porting-a-block.md) |
| 36 | [Block reference: what React draws and how](block-reference.md) |
| 37 | [Module pages and node views (enabledModules)](module-pages.md) |
| 38 | [Pages drawn for one session: sign-in, profile, registration, basket, wish list](session-pages.md) |
| 39 | [Forms post to the kernel](forms-post-to-kernel.md) |
| 40 | [Contact forms (ng_contact_form)](contact-forms.md) |
| 41 | [The search page in React](search-page.md) |
| 42 | [Interactive parts after hydration](interactive-parts.md) |
| 43 | [Inline editing for signed-in editors](inline-editing.md) |
| 44 | [The parity gate: how a page type is accepted](parity-gate.md) |
| 45 | [Parity: the normalized DOM diff](parity-dom-diff.md) |
| 46 | [Parity: the head diff](parity-head-diff.md) |
| 47 | [Parity: screenshots in light and dark at 375, 768 and 1440](parity-screenshots.md) |
| 48 | [Parity: pages without JavaScript](parity-javascript-off.md) |
| 49 | [Parity: hydration and console checks](parity-hydration-checks.md) |
| 50 | [Parity in CI: seven database engines](parity-ci-workflow.md) |
| 51 | [Recording parity results: defect classes and verdicts](parity-defect-classes.md) |

## Building and deploying

The build, the site settings, the switches, the prebuilt bundle, upgrades with xne, exp:velocity deploy and the three ways to run the service.

| # | Page |
|---|---|
| 52 | [Building the SSR service (ssr/dist)](building-the-ssr-service.md) |
| 53 | [site.config.json and exp:react:config](site-config-json.md) |
| 54 | [The switches: enabledTypes, enabledModules, holdAliases](switches.md) |
| 55 | [The prebuilt bundle and its pinned SHA-256](prebuilt-bundle.md) |
| 56 | [The upgrade step expReactUpgradeStepSsrBundle (ExtensionStepList)](upgrade-step-ssr-bundle.md) |
| 57 | [Upgrading an installation with React through xne](xne-upgrade.md) |
| 58 | [exp:velocity deploy and restarting the services](velocity-deploy.md) |
| 59 | [Running the SSR service with vcc](running-with-vcc.md) |
| 60 | [Running the SSR service behind Velocity (node module)](running-with-velocity.md) |
| 61 | [Running the SSR service with systemd and nginx](running-with-systemd-and-nginx.md) |
| 62 | [The site package sevenx_multisite_react](site-package.md) |
| 63 | [Switching a siteaccess between media and react_media](switching-a-siteaccess.md) |
| 64 | [Rolling back: per page type, per siteaccess, per release](rolling-back.md) |
| 65 | [Deploy checklist](deploy-checklist.md) |

## Operations, testing, troubleshooting and reference

Monitoring, logs, performance, security, the request shield, tests, symptoms and fixes, and a reference page for every setting, header, end point, command and operation.

| # | Page |
|---|---|
| 66 | [Health and monitoring](health-and-monitoring.md) |
| 67 | [The service log](logs.md) |
| 68 | [Performance tuning](performance-tuning.md) |
| 69 | [The request shield and the SSR service](request-shield-interplay.md) |
| 70 | [The public read key](public-read-key.md) |
| 71 | [Security model](security-model.md) |
| 72 | [The service worker, browser and CDN caches](service-worker-and-browser-caches.md) |
| 73 | [Testing: unit, PHP and parity](testing.md) |
| 74 | [Troubleshooting: symptoms and fixes](troubleshooting.md) |
| 75 | [Why did PHP answer? Finding the decline reason](why-php-answered.md) |
| 76 | [Stale or old pages](stale-pages.md) |
| 77 | [Hydration mismatches](hydration-mismatches.md) |
| 78 | [Developer and operator FAQ](faq.md) |
| 79 | [Reference: environment variables](reference-environment.md) |
| 80 | [Reference: site.config.json keys](reference-site-config.md) |
| 81 | [Reference: HTTP headers](reference-http-headers.md) |
| 82 | [Reference: decline reasons (X-Exp-SSR-Reason)](reference-decline-reasons.md) |
| 83 | [Reference: service end points](reference-service-endpoints.md) |
| 84 | [Reference: console commands](reference-console-commands.md) |
| 85 | [Reference: INI settings](reference-ini-settings.md) |
| 86 | [Reference: API operations and GraphQL fields](reference-api-operations.md) |
| 87 | [Reference: source files of the SSR service](reference-source-files.md) |
| 88 | [Reference: log events](reference-log-events.md) |
