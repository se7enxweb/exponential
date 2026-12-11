# The parts: design, SSR service, commands, site package
> Exponential React · developer and operations guide · [All pages](README.md)

What `sevenx_themes_react` contains, what each part does, and how the parts depend on the kernel and on the media
design. Read it before changing anything, so you know which part a change belongs in.

## The extension at a glance

```text
extension/sevenx_themes_react/
  design/react_media/                 the design (empty on purpose)
  settings/design.ini.append.php      DesignExtensions[]=sevenx_themes_react
  settings/upgrade.ini.append.php     ExtensionStepList[]=expReactUpgradeStepSsrBundle
  settings/siteaccess/react/          the media site's settings for a siteaccess named react
  classes/expreactparitydom.php       the normalized DOM tokens of exp:react:parity
  classes/expreactupgradestepssrbundle.php
  bin/php/reactparity.php             exp:react:parity
  bin/php/reactconfig.php             exp:react:config
  ssr/                                the SSR service (sources, tests, systemd unit, site.config.json)
  translations/                       the footer line naming React
  doc/                                guides for React designers and integrators (EN, DE)
```

## The design `react_media`

The design folder holds no templates. A siteaccess lists it first and `media` right after it:

```ini
[DesignSettings]
SiteDesign=react_media
AdditionalSiteDesignList[]=media
AdditionalSiteDesignList[]=ezwebin
AdditionalSiteDesignList[]=standard
AdditionalSiteDesignList[]=base
```

So every template, stylesheet, image and font comes from media, and whenever the SSR service does not answer, the
same siteaccess renders with PHP media. See [The design chain](design-chain.md).

## The SSR service (`ssr/`)

| File | Role |
|---|---|
| `src/server.ts` | the HTTP server: routing, declines, page cache, warm-up, purge and webhook end points |
| `src/lib.ts` | pure helpers (no network, no React): configuration, paths, block rules, module routes, error pages |
| `src/data.ts` | the API queries: `loadPage()`, `loadModulePage()`, `loadNodeViewPage()`, `loadSessionForms()` |
| `src/Document.tsx` | the whole HTML document: media's head, the pagelayout, the layout, the hydration data |
| `src/explayouts/Layout.tsx` | layouts, zones and blocks with media's markup |
| `src/content/full.tsx`, `views.tsx` | full views (`FULL_VIEWS`) and item views |
| `src/module/*` | module pages: search, sign-in, profile, registration, site map, tag cloud, error page |
| `src/apicache.ts`, `resp.ts` | the API answer cache and its small Valkey/Redis client |
| `src/webhook.ts`, `selfsign.ts`, `theme.ts` | the kernel's webhooks, the `X-Exp-Self` signature, media's page head |
| `src/client.tsx`, `src/edit/` | the browser entry (hydration) and the inline editor chunk |

The build is one server file plus the browser bundle; see [Building the SSR service](building-the-ssr-service.md).

## The console commands

```bash
./console exp:react:parity --url=https://www.example.com/react/ --ssr=http://127.0.0.1:7390 --min=99
./console exp:react:config --siteaccess=react --dry-run
```

`exp:react:parity` fetches each page twice (PHP with `X-Exp-SSR: off`, and React) and compares the normalized DOM of
body and head; `--screens=<dir>` adds screenshots. `exp:react:config` writes `ssr/site.config.json` from the
siteaccess's `site.ini`, `menu.ini` and `shop.ini`.

## The upgrade step

`expReactUpgradeStepSsrBundle` (id `6.0.15-sevenx-themes-react-ssr-bundle`, stage `scripts`) downloads the prebuilt
bundle of the installed release, checks it against `ssr/bundle.sha256` and unpacks it into `ssr/dist`. It never
replaces a build of your own. See [The upgrade step](upgrade-step-ssr-bundle.md).

## The site package

`sevenx_multisite_react` is the media multisite package with the extension active and `react_media` on its public
siteaccess. Its post-install step switches GraphQL on, runs `exp:react:config`, builds the service with npm or
installs the release's prebuilt bundle (checked against the pinned SHA-256), and prints the lines that start it.
See [The site package](site-package.md).

## What lives outside the extension

| Part | Where |
|---|---|
| The API operations (`viewResolve`, `searchPage`, `accountForms`, `formFields`) | the Exponential kernel |
| The route to Node with the PHP fallback | vcc, Velocity's node module, or your nginx |
| The SDK (`@exponentialcms/*`) | npm ([the released packages](../typescript-sdk.md#the-released-packages)), bundled into the build |
| The stylesheets, images and PHP templates | `sevenx_themes_media` |

## See also

- [How a request flows](request-flow.md)
- [From media's templates to React components](template-to-component-map.md)
- [Reference: source files](reference-source-files.md)
- [Reference: console commands](reference-console-commands.md)
