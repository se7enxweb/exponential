---
title: What the APIs do not do
audience: mobile-app-developer, app-creator, developer, project-manager
category: mobile-apps
order: 12
summary: The known gaps of Exponential's older HTTP interfaces (REST v1/v2, ezjscore, expservices) for app developers, each checked in the code, what the headless API of 6.0.15 (GraphQL, the content REST API, the feature sets, the TypeScript SDK) closes, and what is still open - push notifications, listAtom answering 500 - with the way around each one.
keywords: limitations, gaps, known issues, not implemented, listAtom, PKCE, state, client secret, CORS, push notifications, SDK, upload, image alias, search, mobile app
type: help
---
# What the APIs do not do

This page is for app developers and the people who plan an app with them. Read it before you design screens and
estimate work: each gap below was checked in the code, and each has a way around it. Nothing here is a reason not to
build an app; it is a list of things to plan instead of discovering them in the last sprint.

**Since 6.0.15 most of these gaps are closed by the headless API**, which a site switches on per siteaccess: the
GraphQL API (`/api/graphql`), the content REST API (`/api/content/v1`, with an OpenAPI 3.1 document at
`/api/openapi.json`) and the feature sets (search, media with signed uploads, the event feed, notifications ...), with
CORS, public read keys and the TypeScript SDK, available on npm as `@exponentialcms/*`. Start at
[Headless Exponential: start here](../../headless/README.md). The tables below say for each gap of the REST API v1/v2
what to use instead.

## Contents

1. [The REST API](#the-rest-api)
2. [Authentication](#authentication)
3. [Browsers and web apps](#browsers-and-web-apps)
4. [Things outside the APIs](#things-outside-the-apis)
5. [How to report a gap](#how-to-report-a-gap)

## The REST API

| Gap | Evidence | Way around it |
|---|---|---|
| No search route | the route table of `ezp7xRestApiProvider` has none | the content API's `/api/content/v1/search` or GraphQL `search` ([The content REST API](../../headless/rest-and-openapi.md)); with v1/v2 `expsearch::search` ([Searching content](json-endpoints/searching-content.md)) |
| Images come as the original file path only | `attributeOutputData()` cuts the `ezimage` string at `\|` | the content API lists aliases per image field (`imageAliases=`), GraphQL `variations(aliases:)`, the set `media` ([Media](../../headless/media.md)); with v1/v2 `expimage::url` ([Images in REST answers](media-and-images/images-in-rest-answers.md)) |
| Rich text comes as plain text | `ezxmltext` values pass through `strip_tags()` | `OutputFormat=xhtml` with a site template, or your own endpoint ([Rich text in apps](content-modeling/rich-text-in-apps.md)) |
| `listAtom` answers `500` at v1 and v2 | [Known issue: listAtom](../../guides/rest-api-v1-and-v2.md#8-known-issue-listatom) | the `list` route |
| No list of drafts or versions | only published content is read | the set `editorial` ([Versions and editorial work](../../headless/versions-and-editorial.md)); with v1/v2 expservices version services, as an editor ([Drafts, preview and publishing](publishing-workflow/drafts-preview-and-publishing.md)) |
| No filter by class in a list | the `list` route takes offset, limit and sort only | the content API's `children?class=` or GraphQL `children(classes:)`; with v1/v2 `expnode::byClass` or `expnode::children` with a filter |
| Sort order must follow paging in the URL | the route's regular expression: `list(/offset/<n>)(/limit/<n>)(/sort/<key>(/asc\|desc))` | build URLs in that order ([Listing children and pagination](rest-api/listing-children-and-pagination.md)) |

## Authentication

| Gap | Evidence | Way around it |
|---|---|---|
| The token endpoint needs `client_secret` for clients made in Setup > oAuth admin | they are confidential clients; only a client stored without a secret is public | keep the secret on a server of yours ([A back end for your app](auth/a-backend-for-your-app.md)), or register a public client and use PKCE |
| Three grants at most | `authorization_code` and `refresh_token`; `password` only for the clients in `rest.ini [OAuthSettings] PasswordGrantClients[]` (`validateGrantType()`) | no client credentials grant; use the code flow unless the site lists your app for the password grant |
| PKCE and `state` (closed in 6.0.15) | the token endpoint checks `code_verifier`; `oauth/authorize` returns `state`; a client without a secret is a public client that must use PKCE | use PKCE with `S256` ([PKCE and state](../../bc/6.0/oauth-pkce.md)); `@exponentialcms/auth` does it |
| Personal API keys are personal | made by one user at **My account > API access**, shown once | never ship one in an app ([Personal API keys for tools](auth/personal-api-keys-for-tools.md)); a public read key (read only, limited to siteaccesses) is the one key meant for apps ([Authentication](../../headless/authentication.md#public-read-keys)) |

## Browsers and web apps

| Gap | Evidence | Way around it |
|---|---|---|
| CORS (closed in 6.0.15 for `/api/`) | everything `index_rest.php` serves sends `Access-Control-*` for the origins in `rest.ini [CorsSettings]`; ezjscore and expservices do not | list your app's origin ([CORS for the REST API](../../bc/6.0/rest-cors.md)); for ezjscore and expservices serve the web app from the same origin or add the headers in a proxy ([Web apps, CORS and CSP](offline-and-performance/web-apps-cors-and-csp.md)) |
| The service worker is for site pages | `/index.js` caches only same-origin GET navigations without a session cookie | an app needs its own offline store ([Syncing and offline reading](offline-and-performance/syncing-and-offline-reading.md)) |

Native apps are not browsers and are not affected by CORS.

## Things outside the APIs

- **SDKs.** For JavaScript and TypeScript apps (React Native with Expo, Electron, Tauri, web apps) the TypeScript SDK
  is available on npm as `@exponentialcms/*` ([The TypeScript SDK](../../headless/typescript-sdk.md)). There is no
  native Kotlin or Swift SDK: generate a client from the site's OpenAPI document with openapi-generator
  ([The content REST API, "Generating clients"](../../headless/rest-and-openapi.md#generating-clients)), or start from
  the [expservices reference](../../bc/6.0/backend_ezjscore_services.md#clients).
- **No push notifications.** Nothing in the APIs sends messages to devices. Content events on the server can call
  your push service through a workflow event or a listener written by an application creator
  ([Workflows, triggers and events](../creators/app-creators/workflows-and-events.md)).
- **Uploads.** The headless API takes files: GraphQL `uploadImage` (multipart) and signed uploads into a draft through
  the set `media` ([Media](../../headless/media.md)). REST v1/v2 takes a file value only as a public `http(s)` URL
  that the server downloads (`ezprestapi` 1.2.9), and expservices refuses remote writes to `ezimage`,
  `ezbinaryfile`, `ezmedia`, `ezuser`, `ezpassword` and `ezflowblock` fields
  ([Files and uploads](media-and-images/files-and-uploads.md)).
- **Change feed.** The event journal is readable as a feed after a cursor (the set `events`,
  [The event feed](../../headless/events-feed.md)), as webhooks and as subscriptions
  ([Events, webhooks and subscriptions](../../headless/events-and-webhooks.md)). REST v1/v2 has none; see
  [Syncing and offline reading](offline-and-performance/syncing-and-offline-reading.md).

## How to report a gap

If a gap blocks your app, report it with the route, the request, the answer and what you expected. The help's
**Report an error** page and [When something goes wrong](../when-something-goes-wrong.md) say where. Until it is
closed, an application creator can add the route to your installation
([Your own REST provider](../creators/app-creators/rest-api.md#your-own-rest-provider)).

## Related pages

- [Which API for your app](which-api-for-your-app.md)
- [REST API v1 and v2 for businesses: known gaps](../businesses/mobile-and-headless/rest-api-v1-and-v2-for-businesses.md#known-gaps)
- [Mobile app developers FAQ](mobile-app-developers-faq.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
