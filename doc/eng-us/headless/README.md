# Headless Exponential: start here

**What this is.** The documentation of everything a program needs to use an Exponential installation as a headless
content repository: the GraphQL API at `/api/graphql`, the content REST API at `/api/content/v1` with its OpenAPI
document, the feature sets of the API contract (search, media, forms, commerce, webhooks ...), its keys and tokens, its cache tags, its event journal with
webhooks and subscriptions, and the CORS, rate-limit and request-shield rules in front of it. The
[@exponentialcms TypeScript SDK](typescript-sdk.md) (available on npm as `@exponentialcms/*`) is built on exactly these
features, so these pages are also the reference behind every SDK package.

**When to use it.** Read this section when you build a front end, an app, a static site, a search index or an
integration on Exponential content; when you operate an installation that serves such clients; or when you maintain
the kernel code that answers them.

**A first request** (anonymous, read only; replace the host with your own site):

```bash
curl -s https://www.example.com/api/graphql \
  -H 'Content-Type: application/json' \
  -d '{"query":"{ siteaccess { name languages rootNodeId schemaHash } }"}'
```

```json
{"data":{"siteaccess":{"name":"site","languages":["eng-US"],"rootNodeId":89,"schemaHash":"19deb36636de"}},
 "extensions":{"requestId":"78f2afed30f21b72","schemaHash":"19deb36636de"}}
```

If you get `{"errors":[{"message":"The GraphQL API is switched off in this siteaccess." ... "code":"DISABLED"}]}`
with HTTP 404, switch it on first: [Operations, "Switching the API on"](operations.md#switching-the-api-on).

## The pages

| # | Page | What it answers |
|---|---|---|
| 1 | [Headless overview](overview.md) | the architecture, how data flows, and which approach (plain fetch, the SDK, persisted queries, webhooks, subscriptions) fits which project |
| 2 | [GraphQL API reference](graphql-reference.md) | every query, mutation, subscription, type, argument and error, with curl, fetch and SDK examples |
| 0 | [Headless with Astro and React in 10 minutes](astro-react-in-10-minutes.md) | the fastest start: switch headless on, generate types from the site, a typed React app and an Astro site |
| 2a | [The headless contract](headless-contract.md) | the map of the contract: one class catalogue in two formats, versions and hashes, class changes as contract changes (deprecation, the check, CI), permissions, generated clients, no Node.js on the server |
| 2b | [The content REST API and the contract](rest-and-openapi.md) | `/api/content/v1`, the OpenAPI 3.1 document and the GraphQL SDL generated from the classes, hashes, deprecation, the contract check, generated clients |
| 2c | [Feature sets: operations on the contract](feature-sets.md) | the operations the kernel and extensions add beside the classes (search, media, editorial ...): switching a set on, what a request sees, calling, errors, writing a set, the OpenAPI and GraphQL mapping, deprecation |
| 2d | [The services bridge](services-bridge.md) | the ezjscore server functions (1,160 expservices services and more) a site opts in to, as typed operations: the inventory (useful, ui-only, unsafe, dead), the allowlist, permissions, writes, typed answers, declaring other functions |
| 2e | [Health and status](health-and-status.md) | the set health: live and ready probes for monitors, the status of versions, contract hashes, extensions, queue and webhooks for dashboards |
| 2f | [The tron tool catalogue](tron-tools.md) | the set tron: the MCP tools of tron a requester may run, with input and output JSON Schemas, a hash per tool and for the catalogue, the export the AI tools SDK is generated from |
| 2g | [Search](search.md) | the set search: hits with highlighted names and snippets, filters, sort orders, facets (also with the kernel engine), type-ahead suggestions, the phrases people search for, spelling, similar content, saved searches with alerts |
| 2h | [Media](media.md) | the set media: the image alias catalogue, an image field with its variations, srcset, focal point and crop, file metadata (EXIF without position, PDF pages) |
| 2i | [Languages (i18n)](i18n.md) | the set i18n: the fallback order of a siteaccess, the translations of an item (outdated, missing), translation coverage of a subtree |
| 2j | [SEO and routing](seo-and-routing.md) | the set seo: resolve every address as the site does (redirects, aliases, wildcards, not found), hreflang alternates, sitemap entries, the redirects of old addresses |
| 2j | [View resolve](view-resolve.md) | the set view: what the design renders for an address: the location, the view mode, the template override content/view picks (from override.ini of the siteaccess), the view parameters |
| 2k | [The webhooks API](webhooks-api.md) | the set webhooks: end points with their state, the delivery log, a signed test ping, every event kind; create, update and delete end points, rotate the signing secret (shown once); never a stored secret or token in an answer |
| 2l | [Accounts (self-service)](accounts.md) | the set account: who am I, profile and picture, e-mail address, password, sessions, preferences a site opens, the own API keys, data export and deletion requests (an API key never makes a key; no 2FA through the API) |
| 2m | [Multi-site](multi-site.md) | the set sites: the siteaccesses a requester may see with languages, root node, design and address, reviewed settings (never a secret) |
| 2n | [Analytics and audit](analytics-and-audit.md) | the sets analytics and audit: view counts, popular content, publishing per day; the audit log with the console's filters, chain states |
| 2o | [Bulk operations and content jobs](bulk-and-jobs.md) | the set bulk: plan (dry run), start, follow and cancel the kernel's content jobs (subtree remove, copy, move, hide, section, state, locations, content export and import); the set migration: the state and runs of the migrations |
| 2p | [The event feed](events-feed.md) | the set events: the event journal as a paged feed after a cursor, as the requester may read it (the polling counterpart of subscriptions and webhooks) |
| 2q | [Forms](forms.md) | the set forms: the fields and JSON Schema of an information collection form, submitting it as the form view does (rules, validation, mail), its submissions for editors |
| 2r | [Commerce](commerce.md) | the set commerce: products with prices (VAT, discounts, another currency) and options, the customer's own orders, basket (token or user), checkout through the shop's operations and gateways, wish list |
| 2s | [Access: what may I do?](access.md) | the set access: per node what the requester may do (edit, remove, move, create which classes, translate which languages), and module functions as yes, limited or no |
| 2t | [Navigation](navigation.md) | the set navigation: menus (menu.ini classes, depth) and the breadcrumb from the site's root, as the requester may read them |
| 2u | [Relations, states, sections and the trash](objects.md) | the set objects: relations both ways with their kind, an object's states, the sections, the trash; set states, assign a section, restore from and purge the trash as the administration pages do; relations added to and removed from a draft as the edit form does |
| 2v | [Cache: state and purge](cache.md) | the set cache: the state of the HTTP caches, purging them by cache tag (setup/managecache, key scope cache) |
| 2w | [E-mail preferences and consent](mail-preferences.md) | the set mailpreferences: categories, frequencies, unsubscribe and "send me a link", signed in or by a mail's link, logged as consent |
| 2x | [Bookmarks](bookmarks.md) | the set bookmarks: the signed-in user's bookmarks of content and their folders |
| 2y | [Community: comments, reviews, polls](community.md) | the set community: comments (list, add, moderate), reviews with stars, poll results |
| 2z | [Feeds as JSON Feed](feeds.md) | the set feeds: the RSS exports as JSON Feed 1.1, the same items as their public address |
| 2z | [Content as PDF](pdf-export.md) | the set export: a node (and its children) as PDF through the PDF export templates, a background job with a signed download |
| 2z | [Versions and editorial work](versions-and-editorial.md) | the set editorial: versions, drafts, differences, the schedule, the collaboration inbox and approvals |
| 2z | [Collaboration](collaboration.md) | the set collaboration: the requester's collaboration groups, items by group with state and read state, an item with participants and messages; groups managed, items filed, messages added, items marked read (collaboration/*) |
| 2z | [Links](links.md) | the set links: the external links of published content, broken or never checked, where each is used, marking one valid or invalid (url/*) |
| 2z | [Roles](roles.md) | the set roles: roles with their policies and limitations, and to whom each is assigned; read only (role/*) |
| 2z | [Workflows](workflows.md) | the set workflows: workflows with events and triggers, the workflow processes and what each waits for, cancel a waiting one (workflow/*) |
| 2z | [Users directory](users.md) | the set users: the user accounts for administrators as the page Check user accounts lists them (state, last sign-in, groups, roles, role assignments, profile fields by the field rule), the user groups; read only (user/hygiene) |
| 2z | [Content classes](content-classes.md) | the set contentclasses: the class definitions as the class pages show them (groups, patterns, default sort, translations, object counts, every attribute, datatypes); read only (class/*) |
| 2z | [URL aliases and wildcards](url-aliases.md) | the set urlaliases: the generated and custom aliases of a node, URL wildcards; add and remove as the URL alias pages do (content/urltranslator) |
| 2z | [Notifications](notifications.md) | the set notifications: the requester's user notifications, unread count, read, dismiss, types, one's own channel preferences per type |
| 2z | [Layouts](layouts.md) | pages of Exponential Layouts: the published layout with zones and blocks, shared layouts, cache tags, the opt-in layout editor (drafts, blocks, publish, previews), the SDK package |
| 2a | [Datatypes in GraphQL](datatypes.md) | the GraphQL shape of every datatype when read, and the string format of every datatype when written |
| 3 | [Authentication](authentication.md) | anonymous access, personal API keys, public read keys, keys limited to siteaccesses, OAuth tokens, sessions; rotation; the roles and policies needed |
| 3a | [OAuth for apps](oauth-for-apps.md) | public clients for mobile, desktop and browser apps: PKCE with S256, several redirect URIs (loopback with any port, private-use schemes), discovery at `/.well-known/oauth-authorization-server`, refresh token rotation with reuse detection, CORS for browser apps |
| 3b | [OpenID Connect](openid-connect.md) | other applications sign users in with their Exponential account: ID tokens (RS256, ES256), discovery at `/.well-known/openid-configuration`, JWKS with key rotation, userinfo, signing out, token revocation |
| 4 | [Cache tags and invalidation](caching.md) | the response cache, ETags, HTTP caching, CDN purging and the SDK's cache |
| 5 | [Events, webhooks and subscriptions](events-and-webhooks.md) | the event journal, every event's payload, webhook signing and verification (Node, PHP), retries, ordering, idempotency, replay, the job queue |
| 6 | [CORS, rate limits and the request shield](cors-rate-limits-and-shield.md) | calling the API from browsers and programs without being refused |
| 7 | [Operations](operations.md) | switching on, monitoring, logs, troubleshooting (a table of errors and fixes), performance tuning |
| 8 | [Compatibility and upgrades](compatibility-and-upgrades.md) | what stays stable, how things are deprecated, which PHP and Exponential versions are supported, how to upgrade safely |
| 9 | [Exponential React: developer and operations guide](react/README.md) | the design `react_media` rendered by a Node.js SSR service with the PHP `media` design as fallback: the request flow, the caches, the API operations it uses (`view.resolve`, `search.page`, `accountForms`), porting a page type with the parity gate, building, deploying and upgrading, operations and a full reference |
| 9 | [Maintainer guide](maintainer-guide.md) | where the code lives; how to add a field, a datatype, a mutation or an event kind; the tests; the release checklist |
| 10 | [Cookbook](cookbook.md) | 30 complete recipes: listings, menus, search, images, forms, previews, multisite, languages, sitemaps, static rebuilds and more |
| 11 | [The TypeScript SDK: getting started](typescript-sdk.md) | a first app in five minutes, the full-stack starters, which packages to use, codegen, keys, webhooks, tests with the mock, the packages that wait for kernel features |

Every page stands on its own: the facts a page needs are repeated there, and each page links to the page that goes
deeper. The feature page [The GraphQL API](../features/6.0/graphql.md) is the original description of the feature
and stays valid; these pages reorganize and extend it per task.

## Start here: a reading path for your role

### Site builder (you set up an installation for a front-end team)

1. [Headless overview](overview.md): what the API is and what it is not.
2. [Operations, "Switching the API on"](operations.md#switching-the-api-on): `exp:graphql:enable`, the siteaccess, a
   read-only API.
3. [Authentication](authentication.md): which key or token each client gets, and which role its user needs.
4. [CORS, rate limits and the request shield](cors-rate-limits-and-shield.md): the browser origins and the API path in
   the shield.
5. [Events, webhooks and subscriptions, "Setting up a webhook"](events-and-webhooks.md#setting-up-a-webhook): tell
   the front end when content changes.
6. [Operations, "Checklist before go-live"](operations.md#checklist-before-go-live).

### Frontend developer (you build on the API)

1. [Headless overview, "Choosing an approach"](overview.md#choosing-an-approach).
2. [GraphQL API reference](graphql-reference.md), from "Your first query" down; keep
   [Datatypes in GraphQL](datatypes.md) open beside it.
3. [Cache tags and invalidation](caching.md): tag your cache, purge by events.
4. [Cookbook](cookbook.md): copy the recipe closest to your page.
5. [Authentication, "Which credential for which client"](authentication.md#which-credential-for-which-client): never
   ship a writing key to a browser.

### Operations (you run the servers)

1. [Operations](operations.md): monitoring, the files under `var/`, logs, the error table, tuning.
2. [CORS, rate limits and the request shield](cors-rate-limits-and-shield.md).
3. [Events, webhooks and subscriptions, "Operating webhooks"](events-and-webhooks.md#operating-webhooks).
4. [Compatibility and upgrades, "Upgrading safely"](compatibility-and-upgrades.md#upgrading-safely).

### Maintainer (you change the kernel code)

1. [Maintainer guide](maintainer-guide.md).
2. [Compatibility and upgrades](compatibility-and-upgrades.md): the contract you must not break.
3. [GraphQL API reference, "Errors"](graphql-reference.md#errors): the stable error codes.
4. [Events, webhooks and subscriptions, "The event record"](events-and-webhooks.md#the-event-record): the journal
   format, version 1.

## Glossary

The same words mean the same thing on every page of this section.

| Term | Meaning |
|---|---|
| **Siteaccess** | One configured face of an installation (a host, a path prefix or a header chooses it): its languages, its root node, its settings. The API answers per siteaccess; a client picks one with the host, the path, or the header `X-Siteaccess`. |
| **Content object** | A piece of content (an article, an image), with versions and translations. Its id is `Content.id` in GraphQL (`objectId` in events). |
| **Location (node)** | A place of a content object in the content tree. One object can have several locations; one is its main location. Its id is `Location.id` (`nodeId` in events and mutations). Node ids and object ids are different numbers. |
| **Content class** | The type of a content object (`article`, `image`), with attributes. Every class shown in the schema is a GraphQL type that implements the interface `Content`. |
| **Attribute / field** | A part of a class (`title`, `image`). In GraphQL each attribute is a field of the class type; its datatype decides its GraphQL type. |
| **Datatype** | The kind of value an attribute holds (`ezstring`, `ezimage`, `ezxmltext` ...). See [Datatypes in GraphQL](datatypes.md). |
| **Translation / language** | Content languages are codes like `eng-GB`, `ger-DE`. A query reads one translation; `Content.language` says which. |
| **Remote id** | A stable, installation-independent string id of an object or a location, useful across environments. |
| **URL alias** | The path of a location in a siteaccess (`about/company`); `""` is the front page. |
| **Section** | A grouping of content used by policies (who may read what). `Content.sectionId`. |
| **Object state** | A state in a state group (`review/approved`) that policies can depend on. |
| **Role / policy / limitation** | The access rules: a role is a set of policies (`content/read`, `content/edit` ...), each with limitations (class, section, subtree, state). Every request runs as a user and its roles decide. |
| **Anonymous user** | The user a request without credentials runs as; the role *Anonymous* decides what it reads. |
| **Personal API key** | A key `expk_<12 characters>_<40 characters>` a user makes for programs; the request runs as that user, limited to the key's scopes. |
| **Scope** | What a key may be used for: `graphql:read` (queries, subscriptions), `graphql:write` (mutations), and the scopes of the other REST routes. |
| **Public read key** | A key with only `graphql:read`, limited to siteaccesses, owned by a user that only reads, with its own rate limit; meant to be shipped in a front end. |
| **OAuth token** | A bearer token of the REST layer's OAuth server, for a signed-in person using an app. |
| **Persisted query** | A query stored on the server and called by a name or its SHA-256; the only kind of query the response cache keeps. |
| **Automatic persisted query (APQ)** | Apollo's protocol: the client sends a SHA-256 and, when the server does not know it, the text with it, which stores it. |
| **Response cache** | The server-side cache of answers of persisted queries, under `var/cache/graphql/responses/`, expired on every publish. |
| **Cache tag (purge tag)** | A short name of something an answer shows (`c57` the object 57, `l59` the node 59 ...), sent in `X-Exponential-Cache-Tags`, so a client or a CDN can drop exactly the answers an event concerns. |
| **Schema hash** | A 12-character hash of the schema of a siteaccess (`X-GraphQL-Schema`, `extensions.schemaHash`). It changes when a class, the naming or the extensions change: regenerate your types then. |
| **Event journal** | The files `var/<site>/graphql/events/events-<generation>.jsonl`: one JSON line per content change, read by webhooks and subscriptions. |
| **Event / event kind** | One line of the journal; its kind is `publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`, `mutation`, `clear`, or a kind a package registers (`newsletter.subscription.confirmed`). |
| **Position** | `<generation>.<byte offset>` in the journal: the id of an event in a subscription stream (`Last-Event-ID`) and the cursor of the webhooks. |
| **Webhook / end point** | A URL the installation POSTs signed events to, configured as `[GraphQLWebhook_<name>]` in `graphql.ini`. |
| **Delivery** | One event sent to one end point, with its own id (`X-Exponential-Delivery`) kept over its retries. |
| **Outbox** | The files `var/<site>/graphql/webhooks/outbox/` holding deliveries that wait to be sent (the default delivery). |
| **expqueue** | The job queue extension; with `Delivery=queue` each delivery is a job `graphql.webhook` with the queue's retries and dead letter. |
| **Subscription** | A GraphQL subscription over Server-Sent Events (`/api/graphql/subscribe`) or a WebSocket through Velocity. |
| **Preview token** | `exp1.<payload>.<signature>`: a short-lived permission to read one version (a draft) without signing in. |
| **Request shield** | The extension `exp_request_shield`, a small web application firewall that decides every request before the kernel. |
| **Velocity** | Exponential's own application server (persistent PHP workers), an alternative to PHP-FPM; it also carries WebSockets. |
| **Request id** | 16 hexadecimal characters in `X-Request-Id` and `extensions.requestId`; quote it when you report a problem. |

The general glossary of Exponential is [glossary.md](../glossary.md).

## Where the code and the other documentation are

| What | Where |
|---|---|
| The GraphQL kernel code | `kernel/classes/graphql/` (the classes `expGraphQL*`), `kernel/classes/graphql/rest/` (the REST controller), `kernel/classes/graphql/extensions/` (tags, layouts) |
| Settings | `settings/graphql.ini`, `settings/rest.ini` (`[ApiKeySettings]`, `[CorsSettings]`), `settings/expqueue.ini` (the job type `graphql.webhook`) |
| Console commands | `bin/php/expgraphql*.php`, run as `./console exp:graphql:<name>` |
| Tests | `tests/tests/kernel/classes/graphql/` |
| The feature page | [The GraphQL API](../features/6.0/graphql.md) |
| Personal API keys | [Personal API keys](../guides/api-keys.md) (guide), [api-keys.md](../bc/6.0/api-keys.md) (upgrade notes) |
| CORS of the REST layer | [CORS for the REST API](../bc/6.0/rest-cors.md) |
| Upgrading to 6.0.15 | [headless-api.md](../bc/6.0/headless-api.md) (upgrade notes: what the headless API brings, the database steps, switching it on) |
| Webhook policies | [webhook-policies.md](../bc/6.0/webhook-policies.md) (upgrade notes: `webhook/read`, `webhook/manage`) |
| Webhook end points in the database | [webhook-endpoint-table.md](../bc/6.0/webhook-endpoint-table.md) (upgrade notes: table `exp_webhook_endpoint`, `--import`) |
| The request shield | [The request shield](../features/6.0/request-shield.md), [Setting up the request shield](../guides/request-shield.md) |
| The SDK | [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme) and the framework packages listed in the [overview](overview.md#the-typescript-sdk) |
