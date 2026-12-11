# Reference: source files of the SSR service

> Exponential React · developer and operations guide · [All pages](README.md)

A map of the repository `sevenx_themes_react` (installed at `extension/sevenx_themes_react`): what each file does and
when you open it. The SSR service is TypeScript (strict), React 19, built with Vite; one build serves any installation.

## The service: `ssr/src/`

| File | Role |
|---|---|
| `server.ts` | the HTTP server: routing, declines, the page cache, search cache, session pages, warm-up, purge, health, webhook, asset serving, start and stop |
| `lib.ts` | pure helpers without network or React, built as `dist/lib.js` for the tests: `readConfig`, `parseRequestPath`, `MODULE_PAGES`, `moduleRoute`, `RENDERED_BLOCKS`, `unportedBlock`, `layoutDeclineReason`, `kernelErrorPage`, `jsonForScript`, `linkHref`, `searchViewPath` and more |
| `data.ts` | everything read from the API: `makeClient`, `signedFetch`, `pageQuery`, `ITEM_SELECTION`, `toItem`, `toFull`, `loadPage`, `loadModulePage`, `loadNodeViewPage`, `loadSessionForms`, `whyNoContent`, `LAYOUT_PAGES`, `REDIRECT_TO_ROOT` |
| `types.ts` | the serializable data of a page (`PageData`, `DocumentData`, `BlockData`, `Item`, `FullData` ...) sent to the browser for hydration |
| `Document.tsx` | the whole HTML document: media's head, the layout or module body, the hydration data `exp-react-data`, JSON-LD |
| `client.tsx` | the browser entry: `hydrateRoot(document, ...)`, then the editor chunk for signed-in users |
| `render.ts` | the document of a page for the tests (`dist/render.js`) |
| `siteconfig.ts` | reads `site.config.json` (or `EXP_SSR_SITE_CONFIG`) again when it changes |
| `theme.ts` | reads media's stylesheet links and first head script from media's page head (five-minute cache, `EXP_SSR_HEAD_TIMEOUT_MS`) |
| `apicache.ts` | the API answer cache: memory store, Valkey store, `cacheKey`, `cacheable`, `cachingFetch`, purge by tag |
| `resp.ts` | a minimal Valkey/Redis client (RESP2 over TCP, TLS or a Unix socket) |
| `webhook.ts` | the receiver of the kernel's webhooks, `MAX_WEBHOOK_BODY` 1 MiB |
| `selfsign.ts` | the request shield's own-request signature `X-Exp-Self` |
| `videothumb.ts` | the preview image of a YouTube video, as media's `video_thumbnail()` chooses it |
| `tourdata.ts` | the data of the showcase tour |
| `pagelayout/Header.tsx`, `Footer.tsx`, `CookieControl.tsx` | media's header (menus, search, user menu, color mode), footer and cookie control |
| `explayouts/Layout.tsx` | layouts, zones and blocks with media's markup |
| `explayouts/LoadMore.tsx`, `loadmore-markup.ts` | paged collections and their Load more link |
| `content/full.tsx` | the full views (`FULL_VIEWS`) |
| `content/views.tsx` | the item views (`overlay`, `standard`, `line`, `mini` ...) |
| `content/ContactForm.tsx` | `ng_contact_form`, posting to the kernel |
| `content/tour.tsx` | the showcase tour page |
| `module/*.tsx` | module pages: `Login`, `Profile`, `Register`, `ForgotPassword`, `Basket`, `Wishlist`, `Search`, `Navigator`, `Sitemap`, `TagCloud`, `ErrorPage` |
| `module/search.ts` | the search page's data from `searchPage` |
| `edit/index.ts` | inline editing for signed-in users (a chunk of its own) |

## Build, tests and runners

| Path | Role |
|---|---|
| `ssr/package.json` | scripts `deps`, `typecheck`, `build`, `test`, `start`; Node `>=22`; the `@exponentialcms/*` packages from npm (`^1.0.2`) |
| `ssr/vite.client.config.ts` | the browser bundle into `dist/client/` with its manifest |
| `ssr/vite.server.config.ts` | `dist/server.js` and the test entries `lib`, `apicache`, `webhook`, `selfsign`, `loadmore`, `render`, with React and the SDK bundled in |
| `ssr/bundle.sha256` | the SHA-256 of the release's prebuilt bundle, pinned in the tagged release |
| `ssr/site.config.json` | the site settings (written by `exp:react:config`) |
| `ssr/test/*.test.mjs` | the unit tests (`node --test`) |
| `ssr/scripts/screens.mjs` | the screenshot comparison of `exp:react:parity --screens` |
| `ssr/systemd/exp-react-ssr@.service`, `example.env`, `README.md` | the systemd unit, its environment and the nginx snippet |

## PHP and settings

| Path | Role |
|---|---|
| `bin/php/reactparity.php` | `exp:react:parity` |
| `bin/php/reactconfig.php` | `exp:react:config` |
| `classes/expreactparitydom.php` | the normalized DOM tokens of the parity comparison |
| `classes/expreactupgradestepssrbundle.php` | the upgrade step `6.0.15-sevenx-themes-react-ssr-bundle` (stage `scripts`) |
| `settings/design.ini.append.php`, `settings/upgrade.ini.append.php`, `settings/siteaccess/react/*` | see [Reference: INI settings](reference-ini-settings.md) |
| `doc/siteaccess/react/` | a guide and example for a test siteaccess next to the media site |
| `design/react_media/` | the design, empty on purpose: everything falls through to media |
| `tests/parity-dom-test.php`, `tests/ssr-bundle-unpack-test.php` | PHP tests |
| `tests/ci/php-server-router.php`, `tests/ci/parity-report.php` | the parity workflow's router (sends `/api/` to `index_rest.php`) and report |
| `.github/workflows/ci.yml`, `parity.yml` | CI and the parity proof on seven database engines |

## See also

- [Testing: unit, PHP and parity](testing.md)
- [Reference: console commands](reference-console-commands.md)
- [The parts: design, SSR service, commands, site package](architecture-parts.md)
