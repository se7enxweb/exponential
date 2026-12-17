# Headless overview: architecture, data flow and choosing an approach

**What this is.** The big picture of Exponential as a headless CMS: which parts of the kernel answer a program, how a
request travels through them, how changes travel back out, and how to choose between plain HTTP, the TypeScript SDK,
persisted queries, webhooks and subscriptions.

**When to use it.** Before you design a front end, an app or an integration; when you explain the system to a new team
member; when you decide where a cache or a CDN belongs.

**Quick example.** The front page and its first three children, anonymously:

```bash
EXP=https://www.example.com
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' \
  -d '{"query":"{ node(urlAlias: \"\") { name url children(limit: 3) { totalCount nodes { name urlAlias } } } }"}'
```

```json
{"data":{"node":{"name":"Fit & Healthy","url":"https://www.example.com/","children":{"totalCount":16,
 "nodes":[{"name":"Fitness","urlAlias":"fitness"},{"name":"Healthy eating","urlAlias":"healthy-eating"},
 {"name":"Recipes","urlAlias":"recipes"}]}}},"extensions":{"requestId":"9ec7706373d6dfc4","schemaHash":"19deb36636de"}}
```

## Contents

1. [What "headless" means here](#what-headless-means-here)
2. [The parts](#the-parts)
3. [The life of a request](#the-life-of-a-request)
4. [The life of a change](#the-life-of-a-change)
5. [Who may read and change what](#who-may-read-and-change-what)
6. [Choosing an approach](#choosing-an-approach)
7. [Rendering strategies](#rendering-strategies)
8. [The TypeScript SDK](#the-typescript-sdk)
9. [Clients, integrations and tools](#clients-integrations-and-tools)
10. [What the API does not do](#what-the-api-does-not-do)
11. [Limits at a glance](#limits-at-a-glance)
12. [Planning for the long term](#planning-for-the-long-term)

## What "headless" means here

Exponential renders its own pages with templates, and it can also hand its content to programs that render it
themselves: a React or Vue front end, a mobile app, a static site generator, a search indexer, a shop, an AI agent.
"Headless" means the second way. Both can run at the same time on the same installation: the editors keep the
administration, the templates keep serving the classic site, and the API serves the new clients. Nothing about the
content model changes for the API: content classes, translations, locations, sections, object states, roles and
workflows are exactly those of the administration.

The kernel offers these programmatic interfaces. This section is about the first three, which share one contract,
one set of credentials and one rate limit:

| Interface | Address | Use it for |
|---|---|---|
| **GraphQL API** | `/api/graphql` (per siteaccess) | everything new: reading content with exactly the fields a page needs, writing it with policy checks, real-time events |
| **Content REST API** | `/api/content/v1`, the OpenAPI 3.1 document at `/api/openapi.json` | plain HTTP and JSON with the same classes and fields; clients generated from the OpenAPI document ([The content REST API](rest-and-openapi.md)); on wherever GraphQL is on |
| **Feature sets** | `/api/content/v1/<set>/...` and root fields of GraphQL | search, media, forms, commerce, webhooks, cache purge and 30 more, each switched on by name ([Feature sets](feature-sets.md)) |
| REST API v1/v2 | `/api/ezp/v1/...`, `/api/ezp/v2/...` | existing integrations built on it; see [REST API v1 and v2](../guides/rest-api-v1-and-v2.md) |
| Templates and `ezjscore` calls | the site's pages | classic server-rendered pages |

## The parts

```
                       ┌───────────────────────────── Exponential installation ─────────────────────────────┐
 browser / app /       │                                                                                    │
 server / build ──────►│ request shield ─► index_rest.php ─► early answer (response cache) ──► 200/304       │
   ▲                   │  (exp_request_     │   (anonymous GET, or a key/token whose rights are remembered)  │
   │                   │   shield)          ▼                                                                │
   │                   │              REST kernel: siteaccess (host, path, X-Siteaccess), CORS, auth         │
   │                   │              (API key, OAuth token, none) ─► rate limit ─► expGraphQLServer          │
   │                   │                                  │ schema per siteaccess (classes → types)          │
   │                   │                                  ▼                                                  │
   │                   │                  queries read through the user's policies ─► database, search       │
   │                   │                  mutations: policies, workflows, audit ─► publish ─┐                │
   │                   │                                                                    ▼                │
   │                   │  event journal (var/<site>/graphql/events/*.jsonl) ◄── every content change          │
   │                   │      │                         │                                                    │
   │ signed POST       │      ▼                         ▼                                                    │
   └───────────────────┤  webhooks (cron part or      subscriptions (/api/graphql/subscribe:                 │
     (webhook) / SSE   │  expqueue jobs)               SSE, WebSocket through Velocity)                       │
                       └────────────────────────────────────────────────────────────────────────────────────┘
```

| Part | Code | What it does |
|---|---|---|
| Request shield | extension `exp_request_shield` | decides every request before the kernel: methods, paths, budgets, browser checks. See [CORS, rate limits and the request shield](cors-rate-limits-and-shield.md). |
| Early answer | `index_rest.php`, `expGraphQLResponseCache` | answers a cached persisted query before the settings and the database are loaded. See [Cache tags and invalidation](caching.md). |
| REST kernel | `kernel/private/rest/` | picks the siteaccess, answers CORS preflights, signs the request in (`expApiKeyRest`, OAuth), routes `/api/graphql` to `expGraphQLRestController`. |
| Rate limiter | `expGraphQLRateLimiter` | counts requests per key, user or address in `var/cache/graphql/rate/`. |
| Schema builder | `expGraphQLSchemaBuilder`, `expGraphQLTypes`, `expGraphQLFieldMapper`, `expGraphQLNaming` | builds one schema per siteaccess from the content classes; its hash is the schema hash. |
| Server | `expGraphQLServer` | parses, checks the limits (depth, complexity, length), resolves persisted queries, runs the query, formats errors. |
| Repository | `expGraphQLRepository`, `expGraphQLContent`, `expGraphQLLocation`, `expGraphQLBatchLoader` | reads content through the kernel's fetch functions with the user's policies, batching what a level of the query asks for. |
| Writer | `expGraphQLWriter`, `expGraphQLMutations`, `expGraphQLFieldInput`, `expGraphQLUpload` | the mutations: the same operations, workflows and audit as the administration. |
| Event listener and journal | `expGraphQLEventListener`, `expGraphQLEvents` | notes every content change during a request and appends it to the journal at the end of the request. |
| Webhooks | `expGraphQLWebhooks`, cron part `graphqlwebhooks`, `expGraphQLWebhookQueueHandler` | sends events to end points, signed, with retries. |
| Subscriptions | `expGraphQLSubscriptions` | streams events to clients that may read them. |

## The life of a request

1. **The shield** looks at the method, the path and the client's budget. For `/api/**` the shipped rules answer a
   browser check as JSON (HTTP 429 with the header `Request-Shield-Challenge`), never as an HTML page.
2. **The early answer.** For a `GET` (or a JSON `POST`) of a persisted query, `index_rest.php` looks into the response
   cache first. An anonymous request, or a request whose key or token was seen in the last `CredentialCacheTtl`
   seconds, is answered from there with `X-GraphQL-Cache: HIT`, before settings or database are touched. A client
   that sends `If-None-Match` with the `ETag` it has gets `304 Not Modified`.
3. **The siteaccess** is chosen as for every REST request: by host or path, or by the header `X-Siteaccess` when it
   names a siteaccess that exists (an unknown name is ignored and the host decides). The API answers only where
   `graphql.ini [GraphQLSettings] Enabled=enabled` and, when `SiteAccessList[]` is not empty, the siteaccess is
   listed; elsewhere `404` with `extensions.code` `DISABLED`.
4. **Sign-in.** `Authorization: Bearer expk_...` is a personal API key; another `Bearer` token is an OAuth token; no
   header means the anonymous user. A key that is wrong, expired, revoked, limited to other siteaccesses, or whose
   owner is disabled answers `401` with `{"error":"invalid_token"}` before GraphQL runs. A key may never be sent in
   the query string or the body.
5. **The rate limit** is counted before the schema is built: over the limit is `429` with `RATE_LIMITED` and
   `Retry-After`.
6. **The schema** of the siteaccess is built from the content classes it shows (cached per siteaccess, keyed by its
   hash).
7. **The query** is checked: at most `MaxQueryLength` bytes, `MaxDepth` levels, `MaxComplexity` points; introspection
   only where `Introspection` allows it; a mutation only by `POST`, signed in, with the right scope. Then it runs as the
   user: every object, location and field is read through that user's policies. What the user may not read is `null`
   or left out of a list, never an error.
8. **The answer** is JSON with `data`, `errors` (if any) and `extensions` (`requestId`, `schemaHash`), and the headers
   `X-GraphQL-Schema`, `X-Request-Id`, `ETag`, `X-Exponential-Cache-Tags` (queries), the `X-RateLimit-*` headers and
   `Cache-Control`. An answer of a persisted query is stored in the response cache for the next request.

The status is `200` for every answer GraphQL produced, errors of the query included. `400` means the request could
not be read (not JSON, a `variables` that is not an object), `401` a bad credential, `404` a switched-off API, `429`
a rate limit or a subscription limit, `503` a missing library.

## The life of a change

1. An editor publishes in the administration, a migration runs, a script imports, or a client sends a mutation.
2. Wherever content changes (publish, move, hide, reveal, trash, delete, a GraphQL mutation, a whole-cache clear), the
   kernel calls `expGraphQLEventListener`. It only notes the change.
3. At the end of the request, after the database transaction, the notes become records and are appended to the
   journal `var/<site>/graphql/events/events-<generation>.jsonl` in one locked write. Nothing is sent from the request
   that made the change; a failure here is logged and never reaches the editor.
4. The **response cache** is expired: every publish clears the view caches, and the GraphQL answers with them.
5. The **webhooks**: the cron part `graphqlwebhooks` (in the `frequent` group) reads the journal from its cursor, puts
   one delivery per interested end point into the outbox (or the job queue), and sends them signed, with retries.
6. The **subscriptions**: every open stream polls the journal (every `SubscriptionPollInterval` ms), and for each
   matching event checks the subscriber's rights at that moment, runs the subscription's selection and sends it.
7. Your front end turns the event into cache tags (`c<object>`, `l<node>`, `pl<parent>`) and drops exactly the pages
   that showed that content. See [Cache tags and invalidation](caching.md).

The journal is written only while somebody listens: the API is on in some siteaccess, and subscriptions are enabled or
a webhook is configured.

## Who may read and change what

Every request runs as one user of the installation, and that user's roles and policies decide, exactly as in the web
interface:

| Request | Runs as | Reads | Writes |
|---|---|---|---|
| no `Authorization` | the anonymous user | what the role *Anonymous* allows in the siteaccess | nothing (unless `AnonymousMutations=enabled`, or a schema extension opens a mutation to anonymous callers) |
| a personal API key | the key's owner | within the owner's policies, if the key has `graphql:read` | with `graphql:write` too, within the owner's policies |
| a public read key | its owner, who may only read | within the owner's policies | never |
| an OAuth token | the signed-in person | within their policies | within their policies |
| the session of the administration (playground, `/graphql/query`) | the signed-in editor | within their policies | with the form token (`X-CSRF-Token`) |
| the console (`exp:graphql:query --as=<login>`) | that user, or anonymous | within their policies | within their policies |

The schema settings decide what can be asked at all (`ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`,
`HiddenDatatypeList[]`); the policies decide what a given user gets. The user account classes (`user`, `user_group`)
and the datatypes `ezuser` and `ezpassword` are excluded by default. Details: [Authentication](authentication.md).

## Choosing an approach

Start from what your project is, then pick the transport and the way you learn about changes.

| Your project | Fetch with | Learn about changes by | Cache in |
|---|---|---|---|
| Server-rendered front end (Next.js, Nuxt, SvelteKit, Astro SSR, Remix) | the SDK on the server with a read key, persisted queries | a webhook to a revalidation route | the framework's data cache, tagged with the cache tags; a CDN in front |
| Static site (Astro static, Eleventy, Gatsby, Hugo with a script) | the SDK or `fetch` at build time, cursor pagination over everything | a webhook that starts a rebuild | the build output |
| Single-page app in the browser | anonymous `GET` of persisted queries, or a public read key | a subscription for live parts, otherwise a normal reload | the browser cache with `ETag`/`304` |
| Mobile app | the SDK (`@exponentialcms/expo`) with an OAuth token per person, or anonymous | push from your own server that receives webhooks | the app's store |
| Search index, data warehouse, ERP sync | the SDK or `fetch` with a server key | a webhook with `Payload=query` (the answer of a persisted query in the body) | your target system |
| Editorial tools, importers | a key with `graphql:write`, mutations | (you are the source) | none |
| Live dashboard, ticker, notifications | a subscription | the subscription itself | none |

**Plain HTTP or the SDK?** Every feature works with plain HTTP: GraphQL over HTTP is one `POST` with a JSON body.
Use plain `fetch` or `curl` for scripts, other languages and one-off tools. Use the
[TypeScript SDK](#the-typescript-sdk) in JavaScript and TypeScript projects: it adds typed results, the stable error
codes as error classes, retries that honor `Retry-After`, the cache tags parsed, persisted queries as `GET`,
subscriptions with automatic resume, webhook verification and framework adapters.

**Ad-hoc or persisted queries?** Ad-hoc queries (the query text in each request) are the simplest and fine for
servers and builds. Persisted queries (stored with `exp:graphql:persist` and called by name) are the fast path: they
are the only answers the server caches, they can be served before the kernel starts, and with
`PersistedQueriesOnly=anonymous` they lock anonymous clients to the queries you shipped. Use them for every public,
high-traffic page.

**Webhooks or subscriptions?** Webhooks reach servers (your revalidation route, a build service, a search indexer);
they are retried for hours and survive the receiver being down. Subscriptions reach clients that hold a connection
open (a browser tab, a dashboard); they are best effort while connected, resume with `Last-Event-ID` across
reconnects, and hold one PHP process (or Velocity worker) each.

**One siteaccess or several?** A siteaccess has its own languages, root node and settings. A multilingual or multisite
front end either calls one siteaccess per language or site (`X-Siteaccess`), or one siteaccess and passes
`language:` per query. See the cookbook recipes [Multisite](cookbook.md#14-multisite-one-front-end-several-siteaccesses)
and [Language switcher](cookbook.md#13-a-language-switcher).

## Rendering strategies

| Strategy | Request pattern | Invalidation | Notes |
|---|---|---|---|
| Server-side rendering per request | one or a few queries per page view | none needed, or a short CDN TTL | simplest; the response cache and persisted queries keep it fast |
| Incremental static regeneration / data cache | queries cached by the framework, tagged | webhook → `revalidateTag()` for `tagsForEvent(event)` | the most efficient for most sites |
| Full static build | cursor walk over the whole tree at build time | webhook → build hook (debounced) | simplest hosting; rebuild time grows with the site |
| CDN-cached HTML | your pages carry `Cache-Tag`/`Surrogate-Key` from the answers' tags | webhook → the CDN's purge-by-tag API | see [Cache tags and invalidation, "CDN purging"](caching.md#cdn-purging) |
| Client-side rendering | queries from the browser | normal reloads, or subscriptions | needs CORS; never ship a writing key |

## The TypeScript SDK

A first app in five minutes, the starters and the order to add packages in: [The TypeScript SDK: getting
started](typescript-sdk.md).

The SDK is a set of npm packages under `@exponentialcms/`, one repository each, documented at
`https://github.com/se7enxweb/exponentialcms-<name>#readme`, released on npm as `@exponentialcms/<name>`
(`npm install @exponentialcms/client`; version 1.0.2, and 1.0.3 for `api` and `mock`). All of them build on the
client. Each package name below links to its npm page; [The released packages](typescript-sdk.md#the-released-packages)
lists versions and release notes.

| Package (npm) | Repository | What it adds |
|---|---|---|
| [`@exponentialcms/client`](https://www.npmjs.com/package/@exponentialcms/client) | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme) | the dependency-free client: queries, mutations, persisted queries, uploads, subscriptions (SSE), keys and tokens, retries, errors, cache tags, webhook verification, preview handlers, CDN tag headers |
| [`@exponentialcms/query`](https://www.npmjs.com/package/@exponentialcms/query) | [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query#readme) | a typed query builder: a node by id, remote id, path or URL alias, children, subtree, search |
| [`@exponentialcms/write`](https://www.npmjs.com/package/@exponentialcms/write) | [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write#readme) | typed mutations: create, update, translate, publish drafts, preview tokens, move, hide, reveal, locations, delete |
| [`@exponentialcms/codegen`](https://www.npmjs.com/package/@exponentialcms/codegen) | [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen#readme) | TypeScript types per content class from `contentClasses` |
| [`@exponentialcms/datatypes`](https://www.npmjs.com/package/@exponentialcms/datatypes) | [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes#readme) | the types of field values and the string formats mutations write |
| [`@exponentialcms/richtext`](https://www.npmjs.com/package/@exponentialcms/richtext) | [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext#readme) | rich text (ezxmltext) as a tree; render to HTML, text or Markdown |
| [`@exponentialcms/next`](https://www.npmjs.com/package/@exponentialcms/next) | [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next#readme) | Next.js App Router: revalidation route, tags for cached functions, previews |
| [`@exponentialcms/nuxt`](https://www.npmjs.com/package/@exponentialcms/nuxt) | [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt#readme) | Nuxt: a query composable, a tag index for the Nitro cache, the webhook handler |
| [`@exponentialcms/sveltekit`](https://www.npmjs.com/package/@exponentialcms/sveltekit) | [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit#readme) | SvelteKit: queries in load functions with tags, the webhook route |
| [`@exponentialcms/astro`](https://www.npmjs.com/package/@exponentialcms/astro) | [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro#readme) | Astro: a content loader, the webhook end point |
| [`@exponentialcms/react`](https://www.npmjs.com/package/@exponentialcms/react) | [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react#readme) | React: provider, query hooks, rich text and image components |
| [`@exponentialcms/react-router`](https://www.npmjs.com/package/@exponentialcms/react-router) | [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router#readme) | React Router 7 and Remix loaders with tags, webhook and preview routes |
| [`@exponentialcms/vue`](https://www.npmjs.com/package/@exponentialcms/vue) | [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue#readme) | Vue 3: plugin, query composable, rich text and images |
| [`@exponentialcms/angular`](https://www.npmjs.com/package/@exponentialcms/angular) | [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular#readme) | Angular: provider, TransferState queries, purge tags |
| [`@exponentialcms/solid`](https://www.npmjs.com/package/@exponentialcms/solid) | [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid#readme) | SolidJS and SolidStart |
| [`@exponentialcms/qwik`](https://www.npmjs.com/package/@exponentialcms/qwik) | [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik#readme) | Qwik City |
| [`@exponentialcms/lit`](https://www.npmjs.com/package/@exponentialcms/lit) | [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit#readme) | Lit controllers and templates |
| [`@exponentialcms/ember`](https://www.npmjs.com/package/@exponentialcms/ember) | [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember#readme) | Ember helpers and a tag-invalidated store |
| [`@exponentialcms/web-components`](https://www.npmjs.com/package/@exponentialcms/web-components) | [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components#readme) | `<exp-node>`, `<exp-richtext>`, `<exp-image>` without a framework |
| [`@exponentialcms/node`](https://www.npmjs.com/package/@exponentialcms/node) | [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node#readme) | Express, Fastify, Hono: webhook route, previews, CDN tags |
| [`@exponentialcms/edge`](https://www.npmjs.com/package/@exponentialcms/edge) | [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge#readme) | Cloudflare Workers, Vercel and Netlify edge, Deno Deploy |
| [`@exponentialcms/deno-fresh`](https://www.npmjs.com/package/@exponentialcms/deno-fresh) | [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh#readme) | Fresh 2 (Deno) |
| [`@exponentialcms/gatsby`](https://www.npmjs.com/package/@exponentialcms/gatsby) | [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby#readme) | a Gatsby 5 source plugin |
| [`@exponentialcms/eleventy`](https://www.npmjs.com/package/@exponentialcms/eleventy) | [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy#readme) | Eleventy 3 data, filters and collections |
| [`@exponentialcms/docusaurus`](https://www.npmjs.com/package/@exponentialcms/docusaurus) | [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus#readme) | Docusaurus 3 plugin and Markdown exporter |
| [`@exponentialcms/vitepress`](https://www.npmjs.com/package/@exponentialcms/vitepress) | [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress#readme) | VitePress data loaders |
| [`@exponentialcms/expo`](https://www.npmjs.com/package/@exponentialcms/expo) | [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo#readme) | Expo and React Native |
| [`@exponentialcms/electron`](https://www.npmjs.com/package/@exponentialcms/electron) | [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron#readme) | Electron, the key kept in the main process |
| [`@exponentialcms/tauri`](https://www.npmjs.com/package/@exponentialcms/tauri) | [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri#readme) | Tauri, the key in the OS keyring |
| [`@exponentialcms/api`](https://www.npmjs.com/package/@exponentialcms/api) | [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api#readme) | a typed client of every feature set, generated from the kernel's operations OpenAPI document |
| [`@exponentialcms/layouts`](https://www.npmjs.com/package/@exponentialcms/layouts) | [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts#readme) | pages of Exponential Layouts: zones and blocks to components, live editing with the opt-in layout editor |
| [`@exponentialcms/forms`](https://www.npmjs.com/package/@exponentialcms/forms) | [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms#readme) | forms from the class definition, validation, submit through the set `forms` |
| [`@exponentialcms/commerce`](https://www.npmjs.com/package/@exponentialcms/commerce) | [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce#readme) | products, basket, checkout and orders through the set `commerce` |
| [`@exponentialcms/auth`](https://www.npmjs.com/package/@exponentialcms/auth) | [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth#readme) | sign-in with the site's form (OAuth authorization code with PKCE), tokens, sign-out |
| [`@exponentialcms/realtime`](https://www.npmjs.com/package/@exponentialcms/realtime) | [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime#readme) | refetch the queries a published change touches, over subscriptions |
| [`@exponentialcms/mock`](https://www.npmjs.com/package/@exponentialcms/mock) | [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock#readme) | an in-memory site for tests |
| [`@exponentialcms/devtools`](https://www.npmjs.com/package/@exponentialcms/devtools) | [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools#readme) | a request log for debug panels |
| [`@exponentialcms/ai-tools`](https://www.npmjs.com/package/@exponentialcms/ai-tools) | [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools#readme) | typed tools for AI agents on the client and Exponential Tron (MCP) |

The kernel also ships starter projects: `./console exp:graphql:starter --kit=next|nuxt|astro|expo|html --to=<dir>
--apply` writes a project with queries generated from the schema of your siteaccess.

## Clients, integrations and tools

Every client, framework integration, library and tool of the contract, kept current from one list:

<!-- exp:clients:start (generated by xsh clients:pages-sync from the client data; edit the data, not this list) -->

41 clients, generated from the contract in CI, and 47 framework integrations, libraries, tools and examples. Every repository lists all the others in its README.

### Web and JavaScript

- **TypeScript**: typed client for browsers, Node.js and edge runtimes. `npm install @exponentialcms/client-typescript`, [npm](https://www.npmjs.com/package/@exponentialcms/client-typescript), source [exponentialcms-client-typescript](https://github.com/se7enxweb/exponentialcms-client-typescript).
- **WebAssembly (WASI)**: WASI 0.2 component built from the Rust client on wasi-http, for wasmtime, jco (Node.js and browsers), Spin and wasmCloud. `wkg oci pull ghcr.io/se7enxweb/exponentialcms-client-wasm:0.0.1`, [GitHub Container Registry](https://github.com/se7enxweb/exponentialcms-client-wasm/pkgs/container/exponentialcms-client-wasm), source [exponentialcms-client-wasm](https://github.com/se7enxweb/exponentialcms-client-wasm).

### Mobile and Apple platforms

- **Dart and Flutter**: client for Dart and Flutter apps on every Flutter platform. `dart pub add exponentialcms_client`, [pub.dev](https://pub.dev/packages/exponentialcms_client), source [exponentialcms-client-dart](https://github.com/se7enxweb/exponentialcms-client-dart).
- **Swift and Objective-C**: Swift package for Linux and Apple platforms, with an Objective-C bridge and SwiftUI examples. `.package(url: "https://github.com/se7enxweb/exponentialcms-client-swift.git", from: "0.0.2")`, [Swift Package Index](https://swiftpackageindex.com/se7enxweb/exponentialcms-client-swift), source [exponentialcms-client-swift](https://github.com/se7enxweb/exponentialcms-client-swift).

### Desktop

- **C++/Qt**: library for KDE and other Qt 5 and Qt 6 applications, built with CMake. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-qt/releases), source [exponentialcms-client-qt](https://github.com/se7enxweb/exponentialcms-client-qt).
- **Vala/GObject**: library for GNOME applications, built with Meson. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-vala/releases), source [exponentialcms-client-vala](https://github.com/se7enxweb/exponentialcms-client-vala).
- **C++/WinRT**: header-only client for Windows 10 1809+ desktop and packaged apps, with a vcpkg port. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-cppwinrt/releases), source [exponentialcms-client-cppwinrt](https://github.com/se7enxweb/exponentialcms-client-cppwinrt).
- **C for Windows**: WinHTTP client from Windows 7 SP1 to 11, with a legacy build for Windows 2000 to Vista. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-win32/releases), source [exponentialcms-client-win32](https://github.com/se7enxweb/exponentialcms-client-win32).

### Systems languages

- **Rust**: async client on reqwest and Tokio, with an optional blocking feature ([docs.rs](https://docs.rs/exponentialcms-client/0.0.1/exponentialcms_client/)). `cargo add exponentialcms-client`, [crates.io](https://crates.io/crates/exponentialcms-client), source [exponentialcms-client-rust](https://github.com/se7enxweb/exponentialcms-client-rust).
- **Go**: client on the standard library's net/http. `go get github.com/se7enxweb/exponentialcms-client-go@v0.0.1`, [pkg.go.dev](https://pkg.go.dev/github.com/se7enxweb/exponentialcms-client-go), source [exponentialcms-client-go](https://github.com/se7enxweb/exponentialcms-client-go).
- **Zig**: native client on std.http.Client and std.json for Zig 0.17 and 0.16. `zig fetch --save git+https://github.com/se7enxweb/exponentialcms-client-zig#v0.0.1`, [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-zig/releases), source [exponentialcms-client-zig](https://github.com/se7enxweb/exponentialcms-client-zig).
- **D**: DUB package on Phobos (std.net.curl, std.json) for DMD and LDC on Linux, macOS and Windows. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-d/releases), source [exponentialcms-client-d](https://github.com/se7enxweb/exponentialcms-client-d).
- **Pascal**: client for Free Pascal 3.2+ and Delphi, with a Lazarus package; fphttpclient and fpjson. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-pascal/releases), source [exponentialcms-client-pascal](https://github.com/se7enxweb/exponentialcms-client-pascal).
- **Nim**: client on std/httpclient and std/json for Nim 2.2 and 2.0. `requires "https://github.com/se7enxweb/exponentialcms-client-nim#v0.0.1"`, [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-nim/releases), source [exponentialcms-client-nim](https://github.com/se7enxweb/exponentialcms-client-nim).
- **Crystal**: shard on HTTP::Client and JSON::Serializable for Crystal 1.10+, no dependencies. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-crystal/releases), source [exponentialcms-client-crystal](https://github.com/se7enxweb/exponentialcms-client-crystal).
- **Ada**: Alire crate for Ada 2012 and later on the Ada Web Server client (HTTP and HTTPS) and GNATCOLL.JSON. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-ada/releases), source [exponentialcms-client-ada](https://github.com/se7enxweb/exponentialcms-client-ada).
- **C++**: standard C++17 library on libcurl and nlohmann/json for Linux, macOS and Windows, with a CMake package, pkg-config, a vcpkg port and a Conan recipe. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-cpp/releases), source [exponentialcms-client-cpp](https://github.com/se7enxweb/exponentialcms-client-cpp).

### JVM

- **Kotlin and Java**: client for Android (API 24+) and the JVM (11+). `implementation("earth.exponential:exponentialcms-client:0.0.1")`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client), source [exponentialcms-client-kotlin](https://github.com/se7enxweb/exponentialcms-client-kotlin).
- **Java**: pure Java client for Java 11+ on java.net.http and Jackson, synchronous and CompletableFuture, with a JPMS module. `implementation("earth.exponential:exponentialcms-client-java:0.0.1")`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client-java), source [exponentialcms-client-java](https://github.com/se7enxweb/exponentialcms-client-java).
- **Scala**: client for Scala 3 and 2.13 on sttp client 4 and circe, for any sttp backend (JDK HTTP client, Futures, cats-effect, ZIO). `libraryDependencies += "earth.exponential" %% "exponentialcms-client-scala" % "0.0.1"`, [Maven Central](https://central.sonatype.com/artifact/earth.exponential/exponentialcms-client-scala_3), source [exponentialcms-client-scala](https://github.com/se7enxweb/exponentialcms-client-scala).
- **Clojure**: data-oriented client on hato (the JDK's HttpClient) and jsonista, with the contract as data, for Clojure 1.11+ on JDK 11+. Source on GitHub; the Clojars release is pending: [exponentialcms-client-clojure](https://github.com/se7enxweb/exponentialcms-client-clojure).

### .NET

- **.NET (C#)**: client for .NET 8 and .NET Standard 2.0 (.NET Framework 4.6.2+, Unity, MAUI). `dotnet add package ExponentialCMS.Client`, [NuGet](https://www.nuget.org/packages/ExponentialCMS.Client), source [exponentialcms-client-dotnet](https://github.com/se7enxweb/exponentialcms-client-dotnet).
- **PowerShell**: module on the .NET client for Windows PowerShell 5.1 and PowerShell 7. `Install-Module ExponentialCMS`, [PowerShell Gallery](https://www.powershellgallery.com/packages/ExponentialCMS), source [exponentialcms-powershell](https://github.com/se7enxweb/exponentialcms-powershell).
- **F#**: records, Async and Task functions with Result errors, on top of the .NET client ExponentialCMS.Client. Source on GitHub; the NuGet release is pending: [exponentialcms-client-fsharp](https://github.com/se7enxweb/exponentialcms-client-fsharp).

### Scripting languages

- **PHP**: client for PHP applications. `composer require se7enxweb/exponentialcms-client-php`, [Packagist](https://packagist.org/packages/se7enxweb/exponentialcms-client-php), source [exponentialcms-client-php](https://github.com/se7enxweb/exponentialcms-client-php).
- **Python**: client for Python, also from PyQt and PyGObject applications. `pip install exponentialcms-client`, [PyPI](https://pypi.org/project/exponentialcms-client/), source [exponentialcms-client-python](https://github.com/se7enxweb/exponentialcms-client-python).
- **Ruby**: client for Ruby 3.1+ on Faraday 2. `gem install exponentialcms-client`, [RubyGems](https://rubygems.org/gems/exponentialcms-client), source [exponentialcms-client-ruby](https://github.com/se7enxweb/exponentialcms-client-ruby).
- **CFML**: components for Lucee 5.4 and 6, Adobe ColdFusion 2021 to 2025 and BoxLang on cfhttp, also a ColdBox and CommandBox module. Source on GitHub; the ForgeBox release is pending: [exponentialcms-client-cfml](https://github.com/se7enxweb/exponentialcms-client-cfml).
- **Lua**: client for Lua 5.1 to 5.4 and LuaJIT, on OpenResty (lua-resty-http), LuaSocket and Neovim. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-lua/releases), source [exponentialcms-client-lua](https://github.com/se7enxweb/exponentialcms-client-lua).
- **Perl**: CPAN distribution for Perl 5.16 and later, on HTTP::Tiny, LWP or Mojo::UserAgent. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-perl/releases), source [exponentialcms-client-perl](https://github.com/se7enxweb/exponentialcms-client-perl).
- **Tcl**: package for Tcl 8.6 and 9, on the http and tls packages. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-tcl/releases), source [exponentialcms-client-tcl](https://github.com/se7enxweb/exponentialcms-client-tcl).

### Functional languages

- **Elixir and Erlang**: client on Req and Finch with Telemetry events, and the module exponentialcms for Erlang and rebar3. `{:exponentialcms_client, "~> 0.0.1"}`, [Hex](https://hex.pm/packages/exponentialcms_client), source [exponentialcms-client-elixir](https://github.com/se7enxweb/exponentialcms-client-elixir).
- **OCaml**: client on cohttp-lwt-unix and Yojson, records and variants for every schema, results with the API's problem details. Source on GitHub; the opam release is pending: [exponentialcms-client-ocaml](https://github.com/se7enxweb/exponentialcms-client-ocaml).
- **Haskell**: client on http-client and http-client-tls with aeson records, errors as values with the API's problem details, and a replaceable transport for tests. Source on GitHub; the Hackage release is pending: [exponentialcms-client-haskell](https://github.com/se7enxweb/exponentialcms-client-haskell).

### Data and science

- **R**: R package on httr2, with content lists as data frames (tibbles when installed). [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-r/releases), source [exponentialcms-client-r](https://github.com/se7enxweb/exponentialcms-client-r).
- **Julia**: Julia package ExponentialCMS on HTTP.jl and JSON3, with typed results. [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-julia/releases), source [exponentialcms-client-julia](https://github.com/se7enxweb/exponentialcms-client-julia).

### Retro and alternative systems

- **Haiku**: native C++ on the Network Kit, with a HaikuPorts recipe. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-haiku/releases), source [exponentialcms-client-haiku](https://github.com/se7enxweb/exponentialcms-client-haiku).
- **Amiga**: C89 library for AmigaOS 3.x with HTTPS through AmiSSL, also AmigaOS 4.x and MorphOS, as LHA archives. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-amiga/releases), source [exponentialcms-client-amiga](https://github.com/se7enxweb/exponentialcms-client-amiga).
- **C for DOS**: client for 32-bit DOS with DJGPP and Watt-32, TLS through Mbed TLS. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-dos/releases), source [exponentialcms-client-dos](https://github.com/se7enxweb/exponentialcms-client-dos).
- **COBOL**: batch programs on fixed-length records generated from the contract: GnuCOBOL 3.x on libexponentialcms (Linux, the BSDs, macOS, Windows) and a z/OS Enterprise COBOL set on the Client Web Enablement Toolkit (HWTHTTP, HWTJSON). [GitHub releases](https://github.com/se7enxweb/exponentialcms-client-cobol/releases), source [exponentialcms-client-cobol](https://github.com/se7enxweb/exponentialcms-client-cobol).

### Embedded

- **C for POSIX and embedded systems**: libexponentialcms for Linux, the BSDs, macOS and illumos (libcurl or Mbed TLS) and for ESP-IDF, Zephyr and FreeRTOS with lwIP, with expcat and the curses reader expread; the canonical copy of the shared C core. [GitHub releases](https://exponential.gateway.scarf.sh/exponentialcms-client-c/releases), source [exponentialcms-client-c](https://github.com/se7enxweb/exponentialcms-client-c).

### Examples

- **Flutter example**: a reader app built on the Dart client. Source [exponentialcms-example-flutter](https://github.com/se7enxweb/exponentialcms-example-flutter).
- **Swift server example**: a Vapor web server that renders a site and serves JSON for apps, built on the Swift client. Source [exponential-swift-server](https://github.com/se7enxweb/exponential-swift-server).

### Framework integrations

- **React**: React bindings for the Exponential CMS: provider, query hook, rich text and image components. `npm install @exponentialcms/react`, [npm](https://www.npmjs.com/package/@exponentialcms/react), source [exponentialcms-react](https://github.com/se7enxweb/exponentialcms-react).
- **Next.js**: Next.js App Router integration for the Exponential CMS: revalidation by cache tags and draft previews. `npm install @exponentialcms/next`, [npm](https://www.npmjs.com/package/@exponentialcms/next), source [exponentialcms-next](https://github.com/se7enxweb/exponentialcms-next).
- **React Router and Remix**: React Router 7 (framework mode) and Remix integration for the Exponential CMS: queries in loaders with the purge tags of the page, header merging for routes, the webhook action and the draft preview loaders. `npm install @exponentialcms/react-router`, [npm](https://www.npmjs.com/package/@exponentialcms/react-router), source [exponentialcms-react-router](https://github.com/se7enxweb/exponentialcms-react-router).
- **Vue**: Vue 3 integration for the Exponential CMS: a plugin that provides the client, a query composable that follows reactive variables and drops stale answers, and rich text and image components built with render functions. `npm install @exponentialcms/vue`, [npm](https://www.npmjs.com/package/@exponentialcms/vue), source [exponentialcms-vue](https://github.com/se7enxweb/exponentialcms-vue).
- **Nuxt**: Nuxt integration for the Exponential CMS: query composable on useAsyncData and a tag index for the Nitro cache. `npm install @exponentialcms/nuxt`, [npm](https://www.npmjs.com/package/@exponentialcms/nuxt), source [exponentialcms-nuxt](https://github.com/se7enxweb/exponentialcms-nuxt).
- **Angular**: Angular integration for the Exponential CMS: the client as a provider, queries that hydrate through TransferState, the page's purge tags. `npm install @exponentialcms/angular`, [npm](https://www.npmjs.com/package/@exponentialcms/angular), source [exponentialcms-angular](https://github.com/se7enxweb/exponentialcms-angular).
- **SvelteKit**: SvelteKit integration for the Exponential CMS: queries in load functions with the page's purge tags, the webhook route and draft previews. `npm install @exponentialcms/sveltekit`, [npm](https://www.npmjs.com/package/@exponentialcms/sveltekit), source [exponentialcms-sveltekit](https://github.com/se7enxweb/exponentialcms-sveltekit).
- **Astro**: Astro integration for the Exponential CMS: content loader, webhook endpoint and cache tag header. `npm install @exponentialcms/astro`, [npm](https://www.npmjs.com/package/@exponentialcms/astro), source [exponentialcms-astro](https://github.com/se7enxweb/exponentialcms-astro).
- **SolidJS and SolidStart**: SolidJS and SolidStart integration for the Exponential CMS: a query resource that aborts stale requests and exposes cache tags, webhook and preview routes, cache-tag headers for server functions, and safe rich text and image helpers. `npm install @exponentialcms/solid`, [npm](https://www.npmjs.com/package/@exponentialcms/solid), source [exponentialcms-solid](https://github.com/se7enxweb/exponentialcms-solid).
- **Qwik City**: Qwik City integration for the Exponential CMS: queries in routeLoader$ with the purge tags of the page, the webhook end point as onPost and the draft preview routes as onGet. `npm install @exponentialcms/qwik`, [npm](https://www.npmjs.com/package/@exponentialcms/qwik), source [exponentialcms-qwik](https://github.com/se7enxweb/exponentialcms-qwik).
- **Lit**: Lit integration for the Exponential CMS: a reactive controller for queries that aborts on disconnect and drops stale answers, and rich text and image templates. `npm install @exponentialcms/lit`, [npm](https://www.npmjs.com/package/@exponentialcms/lit), source [exponentialcms-lit](https://github.com/se7enxweb/exponentialcms-lit).
- **Ember**: Ember integration for the Exponential CMS: plain-function template helpers for rich text and images, a deduplicating, tag-invalidated store for route model hooks, and live invalidation over subscriptions. `npm install @exponentialcms/ember`, [npm](https://www.npmjs.com/package/@exponentialcms/ember), source [exponentialcms-ember](https://github.com/se7enxweb/exponentialcms-ember).
- **Gatsby**: Gatsby 5 source plugin for the Exponential CMS: ExponentialContent nodes from a cursor walk that deletes nothing when it fails, explicit base types, and incremental builds through the plugin cache. `npm install @exponentialcms/gatsby`, [npm](https://www.npmjs.com/package/@exponentialcms/gatsby), source [exponentialcms-gatsby](https://github.com/se7enxweb/exponentialcms-gatsby).
- **Eleventy**: Eleventy 3 integration for the Exponential CMS: rich text and image filters, an async shortcode, global data, and collections for _data files built on a cursor walk that fails the build instead of publishing a partial site. `npm install @exponentialcms/eleventy`, [npm](https://www.npmjs.com/package/@exponentialcms/eleventy), source [exponentialcms-eleventy](https://github.com/se7enxweb/exponentialcms-eleventy).
- **Docusaurus**: Docusaurus 3 integration for the Exponential CMS: a plugin that loads content into global data, and an exporter that writes Markdown docs with escaped frontmatter and MDX-safe bodies, removing only files it wrote, after a complete walk. `npm install @exponentialcms/docusaurus`, [npm](https://www.npmjs.com/package/@exponentialcms/docusaurus), source [exponentialcms-docusaurus](https://github.com/se7enxweb/exponentialcms-docusaurus).
- **VitePress**: VitePress integration for the Exponential CMS: data loaders for *.data.ts files and dynamic route paths with rich text as Markdown that VitePress's Vue compiler cannot misread, built on a cursor walk that fails the build when incomplete. `npm install @exponentialcms/vitepress`, [npm](https://www.npmjs.com/package/@exponentialcms/vitepress), source [exponentialcms-vitepress](https://github.com/se7enxweb/exponentialcms-vitepress).
- **Deno Fresh**: Fresh 2 (Deno) integration for the Exponential CMS: a middleware with a query function on ctx.state that tags responses with the purge tags of every answer, the webhook handler and the draft preview handlers. `npm install @exponentialcms/deno-fresh`, [npm](https://www.npmjs.com/package/@exponentialcms/deno-fresh), source [exponentialcms-deno-fresh](https://github.com/se7enxweb/exponentialcms-deno-fresh).
- **Web components**: Framework-free custom elements for the Exponential CMS: <exp-node> fills a template with the text of a node, <exp-richtext> renders rich text safely and <exp-image> renders an image alias. `npm install @exponentialcms/web-components`, [npm](https://www.npmjs.com/package/@exponentialcms/web-components), source [exponentialcms-web-components](https://github.com/se7enxweb/exponentialcms-web-components).
- **Expo and React Native**: Expo and React Native bindings for the Exponential CMS: native rich text, image sources and secure-store auth. `npm install @exponentialcms/expo`, [npm](https://www.npmjs.com/package/@exponentialcms/expo), source [exponentialcms-expo](https://github.com/se7enxweb/exponentialcms-expo).
- **Electron**: Electron integration for the Exponential CMS: the client and its API key stay in the main process, renderers run named operations of an allow-list over IPC, and the key is stored encrypted with safeStorage. `npm install @exponentialcms/electron`, [npm](https://www.npmjs.com/package/@exponentialcms/electron), source [exponentialcms-electron](https://github.com/se7enxweb/exponentialcms-electron).
- **Tauri**: Tauri integration for the Exponential CMS: the web view's client sends requests through a Tauri command that adds the API key from the OS keyring on the Rust side, so the key never reaches the web view. `npm install @exponentialcms/tauri`, [npm](https://www.npmjs.com/package/@exponentialcms/tauri), source [exponentialcms-tauri](https://github.com/se7enxweb/exponentialcms-tauri).
- **Edge runtimes**: Edge runtime integration for the Exponential CMS (Cloudflare Workers, Vercel and Netlify edge functions, Deno Deploy): the webhook fetch handler, query answers cached in the Cache API by purge tag, and tag purges for Cloudflare and Netlify. `npm install @exponentialcms/edge`, [npm](https://www.npmjs.com/package/@exponentialcms/edge), source [exponentialcms-edge](https://github.com/se7enxweb/exponentialcms-edge).
- **Node servers**: Node server integration for the Exponential CMS: the webhook route that drops cached pages on content changes, draft previews and CDN cache tags for Express, Fastify, Hono and NestJS, on shared raw-body and Web Request helpers. `npm install @exponentialcms/node`, [npm](https://www.npmjs.com/package/@exponentialcms/node), source [exponentialcms-node](https://github.com/se7enxweb/exponentialcms-node).

### Libraries and tooling

- **GraphQL client**: Typed, dependency-free TypeScript client for the Exponential CMS GraphQL API. `npm install @exponentialcms/client`, [npm](https://www.npmjs.com/package/@exponentialcms/client), source [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client).
- **Feature-set API client**: The typed client of the Exponential feature sets, generated from the kernel's reference OpenAPI document. `npm install @exponentialcms/api`, [npm](https://www.npmjs.com/package/@exponentialcms/api), source [exponentialcms-api](https://github.com/se7enxweb/exponentialcms-api).
- **Code generator**: TypeScript types for the content classes of an Exponential CMS siteaccess. `npm install @exponentialcms/codegen`, [npm](https://www.npmjs.com/package/@exponentialcms/codegen), source [exponentialcms-codegen](https://github.com/se7enxweb/exponentialcms-codegen).
- **Field types**: Field value types and mutation value formats of the Exponential CMS GraphQL API. `npm install @exponentialcms/datatypes`, [npm](https://www.npmjs.com/package/@exponentialcms/datatypes), source [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes).
- **Query builder**: A typed query builder for the Exponential CMS GraphQL API. `npm install @exponentialcms/query`, [npm](https://www.npmjs.com/package/@exponentialcms/query), source [exponentialcms-query](https://github.com/se7enxweb/exponentialcms-query).
- **Mutations**: Typed mutations of the Exponential CMS GraphQL API. `npm install @exponentialcms/write`, [npm](https://www.npmjs.com/package/@exponentialcms/write), source [exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write).
- **Rich text**: The rich text of the Exponential CMS as a typed tree, rendered to HTML, text or Markdown. `npm install @exponentialcms/richtext`, [npm](https://www.npmjs.com/package/@exponentialcms/richtext), source [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext).
- **Forms**: Forms of an Exponential site (information collection) for any front end: per-class form definitions, Zod and Valibot schemas generated from the content classes, validation by the kernel's own rules, submit with typed errors, a honeypot and idempotency keys, and adapters for React, Vue, Solid and Qwik. `npm install @exponentialcms/forms`, [npm](https://www.npmjs.com/package/@exponentialcms/forms), source [exponentialcms-forms](https://github.com/se7enxweb/exponentialcms-forms).
- **Sign-in (OAuth and OpenID Connect)**: Sign users of an Exponential site, or any OpenID Connect provider, into apps: authorization code with PKCE where the site's own web form does login and two-step sign-in, single-flight token refresh, a browser redirect flow, a back end for front end with an encrypted HttpOnly cookie, and id_token validation with JWKS. `npm install @exponentialcms/auth`, [npm](https://www.npmjs.com/package/@exponentialcms/auth), source [exponentialcms-auth](https://github.com/se7enxweb/exponentialcms-auth).
- **Live updates**: Live updates for front ends of an Exponential site: one shared SSE or WebSocket connection per tab or per browser, resumed with Last-Event-ID, and cache-tag invalidation that refetches exactly the queries an event made stale, with adapters for React, Vue, TanStack Query, SWR, Next.js, Nuxt and SvelteKit and a server relay for back ends fo. `npm install @exponentialcms/realtime`, [npm](https://www.npmjs.com/package/@exponentialcms/realtime), source [exponentialcms-realtime](https://github.com/se7enxweb/exponentialcms-realtime).
- **Commerce**: The shop of an Exponential site for any front end: exact money with the kernel's rounding, VAT per country, prices of ezprice and ezmultiprice fields, a basket, checkout, order and business-customer client over the proposed shop API, a back end for front end that keeps the basket token on the server and never trusts client totals, and Rea. `npm install @exponentialcms/commerce`, [npm](https://www.npmjs.com/package/@exponentialcms/commerce), source [exponentialcms-commerce](https://github.com/se7enxweb/exponentialcms-commerce).
- **Exponential Layouts**: Exponential Layouts (the page builder of the Exponential CMS) in React, Vue, Svelte and Astro: a typed layout, zone and block model, a block registry, zone linking and cache tags; and a click-to-edit overlay that writes drafts, updates the preview over postMessage without a reload, and publishes with a separate Publish button. `npm install @exponentialcms/layouts`, [npm](https://www.npmjs.com/package/@exponentialcms/layouts), source [exponentialcms-layouts](https://github.com/se7enxweb/exponentialcms-layouts).
- **Mock API**: An in-memory mock of Exponential's GraphQL API for unit and end-to-end tests: real GraphQL execution against the site's schema, fixture and generated content, mutations, cache tags, persisted queries, keys, faults, subscriptions and signed webhooks, with a fetch and an HTTP server. `npm install @exponentialcms/mock`, [npm](https://www.npmjs.com/package/@exponentialcms/mock), source [exponentialcms-mock](https://github.com/se7enxweb/exponentialcms-mock).
- **Developer tools**: Developer tools for the Exponential CMS TypeScript SDK, without a browser extension: a client middleware that records each request (cache tags, schema hash, request id, cache state, rate limit, error codes), an overlay element for development, and the exponential-devtools command line. `npm install @exponentialcms/devtools`, [npm](https://www.npmjs.com/package/@exponentialcms/devtools), source [exponentialcms-devtools](https://github.com/se7enxweb/exponentialcms-devtools).
- **AI agent tools**: Typed tools for AI agents on the Exponential CMS: read tools, Exponential Tron's tools and their types, adapters for the Vercel AI SDK, LangChain.js and Mastra. `npm install @exponentialcms/ai-tools`, [npm](https://www.npmjs.com/package/@exponentialcms/ai-tools), source [exponentialcms-ai-tools](https://github.com/se7enxweb/exponentialcms-ai-tools).
- **Shared CI**: the shared CI of the @exponentialcms TypeScript packages: the reusable package workflow, the cross-repository version and type sync check, and the internal pin updates. Source [exponentialcms-ci](https://github.com/se7enxweb/exponentialcms-ci).

### Tools

- **Command line and shells**: `exp`, the content tree as a file system, with an interactive shell and completion for bash, zsh and fish. `pipx install exponentialcms-cli`, [PyPI](https://pypi.org/project/exponentialcms-cli/), source [exponentialcms-cli](https://github.com/se7enxweb/exponentialcms-cli).
- **DuckDB extension**: table functions exp_children, exp_search, exp_content, exp_resolve and exp_classes, with filter pushdown, paging and secrets. [GitHub releases](https://github.com/se7enxweb/exponentialcms-duckdb/releases), source [exponentialcms-duckdb](https://github.com/se7enxweb/exponentialcms-duckdb).
- **PostgreSQL foreign data wrapper**: foreign tables exp_locations, exp_content and exp_search, IMPORT FOREIGN SCHEMA per content class, qual and LIMIT pushdown. [GitHub releases](https://github.com/se7enxweb/exponentialcms-pg-fdw/releases), source [exponentialcms-pg-fdw](https://github.com/se7enxweb/exponentialcms-pg-fdw).
- **Exponential Edge (Swift web front end)**: a Vapor server in front of one Exponential installation or a cluster: SSR with Leaf, static pages renewed by the publish webhook, API and GraphQL routes, image aliases, preview, Valkey/Redis cache, failover between backend nodes. `docker pull ghcr.io/se7enxweb/exponential-edge:0.1.0`, [GitHub Container Registry](https://github.com/se7enxweb/exponential-edge/pkgs/container/exponential-edge), source [exponential-edge](https://github.com/se7enxweb/exponential-edge).
- **The Exponential app**: read, edit and administer any Exponential site; eight apps from one specification: Flutter, the web (PWA), SwiftUI, WinUI 3, Qt for KDE, GTK for GNOME, Jetpack Compose and Haiku. [GitHub releases](https://github.com/se7enxweb/exponential-app/releases), source [exponential-app](https://github.com/se7enxweb/exponential-app).
- **fork-exponential**: forks the official Exponential repositories into a GitHub organization or user account, keeps the forks in sync and reports how far each is ahead or behind; a PHP 8.0 to 8.5 command line tool. [Packagist](https://packagist.org/packages/se7enxweb/fork-exponential), source [fork-exponential](https://github.com/se7enxweb/fork-exponential).

<!-- exp:clients:end -->

## What the API does not do

Knowing the edges saves time:

- **No user administration.** Users, user groups, roles and policies are never changed through the API (the classes
  `user` and `user_group` are excluded, `ezuser` and `ezpassword` hidden). Administrators can read them through the
  feature sets `users` and `roles` when a site switches them on ([Users](users.md), [Roles](roles.md)); manage them in
  the administration or with the console.
- **No class administration.** Content classes are read (`contentClasses`), never changed through GraphQL. Change them
  in the administration or with migrations.
- **No rendering of pages.** The API gives data. `RichText.html` is rendered rich text and `url` fields are site
  addresses, but whole pages come from your front end (or from the classic templates).
- **No exactly-once delivery.** Webhooks are at least once: de-duplicate by `X-Exponential-Delivery`.
- **No ordering guarantee across retries.** Deliveries are sent oldest first, but a retried delivery can arrive after
  a later one. See [Events, webhooks and subscriptions, "Ordering"](events-and-webhooks.md#ordering).
- **Search facets need Solr.** With the kernel's own search engine `SearchResult.facets` is empty.
- **No caching of ad-hoc queries on the server.** Only persisted queries are kept in the response cache.

## Limits at a glance

| Setting (`graphql.ini [GraphQLSettings]`) | Default | Effect |
|---|---|---|
| `MaxQueryLength` | `100000` bytes | a longer query: `BAD_USER_INPUT` |
| `MaxDepth` | `12` | deeper: `DEPTH_LIMIT` |
| `MaxComplexity` | `1000` | every field 1 point; a list field counts its `limit`/`first` times the fields below it: `COMPLEXITY_LIMIT` |
| `MaxListLimit` | `100` | a larger `limit` or `first` is lowered to it |
| `DefaultListLimit` | `25` | a list without `limit`/`first` |
| `RateLimit` / `RateLimitAnonymous` / `RateLimitPublicKey` | `600` / `120` / `3000` per `RateLimitWindow` (`60` s) | over it: `429` `RATE_LIMITED` |
| `MaxUploadSize` | `32M` | a larger file is refused |
| `MaxSubscriptions` / `PerUser` / `PerAddress` | `200` / `5` / `10` | over it: `429` `SUBSCRIPTION_LIMIT` |
| `SubscriptionMaxDuration` | `280` s | the stream ends; the client resumes with `Last-Event-ID` |
| `PreviewTokenTtl` / `MaxPreviewTokenTtl` | `3600` / `86400` s | lifetime of preview tokens |

## Planning for the long term

A headless project lives for many years and outlives several front-end frameworks. Decisions that age well:

- **Address content by remote id or URL alias, not by node id**, in anything stored outside the installation. Node ids
  differ between environments; remote ids travel with content packages and migrations.
- **Keep your queries in `.graphql` files** in your repository and persist them on deploy (`exp:graphql:persist
  queries/ --apply`). They are then checked against the schema before they go live.
- **Watch the schema hash.** Fail your build when `X-GraphQL-Schema` differs from the hash your types were generated
  for, and regenerate them (`@exponentialcms/codegen`).
- **Decide by `extensions.code`, never by `message`.** Codes are a stable contract; messages are translated and may be
  reworded.
- **Treat webhook delivery as at least once and unordered.** Make every receiver idempotent.
- **Give every client its own key** with the smallest scope and an expiry, and rotate them on a schedule. See
  [Authentication, "Rotating keys"](authentication.md#rotating-keys).
- **Read the [compatibility policy](compatibility-and-upgrades.md)** before every upgrade.

## Related pages

- [Start here and glossary](README.md) · [GraphQL API reference](graphql-reference.md) ·
  [Authentication](authentication.md) · [Cache tags and invalidation](caching.md) ·
  [Events, webhooks and subscriptions](events-and-webhooks.md) · [Cookbook](cookbook.md)
- The feature page: [The GraphQL API](../features/6.0/graphql.md)
