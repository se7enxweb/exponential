# Glossary
> Exponential React · developer and operations guide · [All pages](README.md)

The terms these pages use, with the identifier you find in the code or the configuration. Terms are sorted
alphabetically.

| Term | Meaning |
|---|---|
| **API answer cache** | the SSR service's cache of GraphQL answers, in process or in Valkey (`EXP_SSR_VALKEY_URL`); keyed by query, variables and siteaccess, dropped by cache tags. See [The API answer cache](api-answer-cache.md). |
| **`accountForms`** | the GraphQL field of the session end point that gives the sign-in form, the profile and the registration draft of the visitor's own session (`expGraphQLAccountFormsExtension`). |
| **Cache tag** | a label the API puts on every answer (`X-Exponential-Cache-Tags`), such as `c312` for content object 312; `ez-all` stands for everything. Purges name tags. |
| **Decline** | the service's answer for a page it does not render: status `501` (or `503` on an error), `X-Exp-SSR: pass`, `X-Accel-Redirect: @exp_ssr_php` and the reason in `X-Exp-SSR-Reason`. |
| **Design chain** | the list `SiteDesign` plus `AdditionalSiteDesignList[]`; `react_media` first, then `media, ezwebin, standard, base`. |
| **`enabledModules`** | the list in `site.config.json` of module pages and node views React draws (`content/search`, `shop/cart`, `user/login` ...). |
| **`enabledTypes`** | the list in `site.config.json` of content classes React renders; a class left out goes to PHP. |
| **Front** | whatever receives the visitor's request and routes it: Plesk's nginx set up by vcc, Velocity with its node module, or a plain nginx. |
| **`holdAliases`** | addresses in `site.config.json` that stay with PHP, each with a reason. |
| **Hydration** | the browser's React taking over the server's HTML (`hydrateRoot` in `ssr/src/client.tsx`) so menus, the color mode and sliders work. |
| **`kernelError`** | the number `view.resolve` gives for an address without content: 1 access denied, 3 not available, 20 module not found. React draws media's error page for 3 and 20. |
| **media** | the PHP design of `sevenx_themes_media`, the reference every React page is compared with. |
| **Page cache** | the service's cache of rendered documents (`pageCache` in `ssr/src/server.ts`), fresh for 60 s and then served stale while one render refreshes it. |
| **Parity** | the proof that a React page equals its PHP twin: normalized DOM, head, screenshots, JavaScript off, hydration. |
| **PHP fallback** | the PHP media page served for a declined request; marked `X-Exp-Render: php-fallback`. |
| **Prefix** | the siteaccess's URI prefix the service serves (`EXP_SSR_PATH_PREFIX`, e.g. `/react`); empty when the whole host is React. |
| **Public read key** | an API key that may only read, in named siteaccesses (`exp:graphql:public-key`); gives the service its own rate limit (`EXP_SSR_API_KEY`). |
| **`react_media`** | the design of `sevenx_themes_react`; empty on purpose, so every file falls through to media. |
| **Render cap** | the longest a visitor waits for a render without a cached copy: `EXP_SSR_RENDER_WAIT_MS` (3500 ms), then PHP answers while the render finishes for the next visitor. |
| **`search.page`** | the search set's operation (GraphQL `searchPage`) that answers the site's search page as media's template sees it. |
| **Session end point** | `<prefix>/graphql/query`: GraphQL with the visitor's own session cookie, for pages drawn for one session. |
| **Site config** | `ssr/site.config.json`, written by `exp:react:config`, read again whenever the file changes. |
| **SSR service** | the Node.js process (`ssr/dist/server.js`) listening on `127.0.0.1:7390` by default. |
| **STALE / HIT / MISS** | the value of `X-Exp-SSR-Cache`: an old copy served while it renders again, a fresh copy, or rendered now. |
| **`view.resolve`** | the view set's operation (GraphQL `viewResolve`) that tells what the site's design does with an address. |
| **Warm-up** | the background crawl that renders the front page and every address it links to, at start and every 30 minutes. |
| **`X-Exp-Self`** | the request shield's own-request signature on every server-side call of the service. |
| **`X-Exp-SSR: off`** | a request header that asks for the PHP page of a React address; used by parity and by the service itself. |

## Names that are easy to mix up

- `sevenx_themes_react` is the extension's directory and ezinfo name; `se7enxweb/sevenx-themes-react` is its
  Composer package; `react_media` is the design it provides.
- `react` is the name of the test siteaccess the extension's settings describe (`settings/siteaccess/react/`); the
  site package `sevenx_multisite_react` puts `react_media` on the normal public siteaccess `site` instead.
- `exp-react-ssr@<user>` is the systemd unit of the shipped template, `vcc-node@<site>` the unit vcc writes; both run
  the same `ssr/dist/server.js`.

## See also

- [Overview](overview.md)
- [Reference: HTTP headers](reference-http-headers.md)
- [Reference: decline reasons](reference-decline-reasons.md)
- [Exponential glossary](../../glossary.md)
