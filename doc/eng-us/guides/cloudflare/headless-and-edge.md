---
title: Headless Exponential on Cloudflare Workers and Pages
audience: developer, admin
summary: Running front ends and apps against Exponential's headless contract through Cloudflare - CORS for an app on Pages ([CorsSettings]), OAuth with PKCE for apps behind the edge, which API answers Cloudflare may cache (persisted GraphQL queries by GET, ETags and 304, Vary on Origin and Authorization), Workers with the @exponentialcms/edge package, webhooks that purge Cache-Tag at the edge, an Astro or React front end on Cloudflare Pages, static publishing to a repository Pages builds from, and Workers KV.
keywords: Cloudflare, Workers, Pages, KV, headless, content API, /api/content/v1, GraphQL, /api/graphql, persisted query, ETag, 304, Vary, Origin, Authorization, CORS, CorsSettings, AllowedOrigins, exp:graphql:enable, OAuth, PKCE, redirect URI, webhooks, X-Exponential-Signature, Cache-Tag, @exponentialcms/edge, @exponentialcms/client, @exponentialcms/astro, cloudflarePurgeTags, cachedQuery, Astro, React, static publishing, subscriptions, Server-Sent Events, WebSockets
type: guide
---
# Headless and edge

[Cloudflare guide](README.md) · Previous: [Storage and media](storage-and-media.md) · Next: [Clusters and reliability](clusters-and-reliability.md)

Exponential's headless contract (the content API at `/api/content/v1`, GraphQL at `/api/graphql`, the OpenAPI
document, webhooks, [Headless Exponential: start here](../../headless/README.md)) works unchanged behind Cloudflare.
This page covers the places where the edge and the API meet.

## Contents

1. [CORS for an app on another host](#cors-for-an-app-on-another-host)
2. [OAuth for apps](#oauth-for-apps)
3. [Caching the API at the edge](#caching-the-api-at-the-edge)
4. [A Worker in front of the API](#a-worker-in-front-of-the-api)
5. [Purging a front end at the edge](#purging-a-front-end-at-the-edge)
6. [A front end on Cloudflare Pages](#a-front-end-on-cloudflare-pages)
7. [Workers KV](#workers-kv)
8. [Subscriptions and long requests](#subscriptions-and-long-requests)

## CORS for an app on another host

A browser app on Pages (`https://app.example.com`, or `https://<project>.pages.dev` while you build it) calls the API
on the site's host, so the site must allow that origin ([CORS for the REST API](../../bc/6.0/rest-cors.md)):

```ini
# settings/override/rest.ini.append.php
[CorsSettings]
Cors=enabled
AllowedOrigins[]
AllowedOrigins[]=https://app.example.com
```

Or with the console: `./console exp:graphql:enable --siteaccess=site --origin=https://app.example.com --apply`.

- List each origin exactly (scheme, host, port); every Pages preview deployment has its own host, so allow previews
  only on a staging site, not on production.
- Keep `AllowCredentials=disabled` for apps that send an OAuth token or an API key; it is the usual case.
- Cloudflare passes the `OPTIONS` preflight and the `Access-Control-*` headers through. Do not answer preflights in a
  Transform Rule or a Worker as well: two sets of CORS headers make the browser refuse.

## OAuth for apps

Apps sign users in with the authorization code flow and PKCE ([OAuth for apps](../../headless/oauth-for-apps.md)):

- the authorization page (`/oauth/authorize`) and the token end point (`/api/auth/v1/oauth/token`) must never be
  cached: no Cache Rule covers `/oauth/` or `/api/auth/`;
- register the app's redirect URI with its final host; a `pages.dev` address is a different redirect URI;
- the [rate limiting rule](security.md#rate-limiting-rules) on the token end point protects the password grant;
- [Access](security.md#zero-trust-access-in-front-of-the-administration) in front of the administration must not cover
  `/oauth/authorize` on the public host, or app users meet a staff sign-in.

## Caching the API at the edge

What the API sends ([Cache tags and invalidation](../../headless/caching.md)):

| Answer | `Cache-Control` | `Vary` |
|---|---|---|
| ad-hoc GraphQL query, mutation, error | `private, no-store` | |
| persisted query, anonymous | `public, max-age=0, must-revalidate` | `Origin, Authorization` |
| persisted query, signed in | `private, no-cache` | `Origin, Authorization` |

Every answer has an `ETag`; a request with `If-None-Match` gets `304`, answered early and cheaply for persisted queries.

- **Cache only anonymous persisted queries by `GET`.** Never `POST`, never answers to a request with an `Authorization`
  header or a session cookie, never `/api/graphql/subscribe`.
- **Cloudflare keeps no separate copies per `Origin` or `Authorization`.** A Cache Rule for the API must therefore
  match only requests **without** `Authorization` and without cookies, and either serve one origin only, or put the
  `Origin` header into the cache key where the plan allows custom cache keys. Otherwise one app's CORS headers reach
  another.
- With `max-age=0` Cloudflare revalidates every time. To let the edge answer without asking, give the rule a short
  Edge TTL (a few seconds to a minute) for those requests only, and accept that staleness, or purge by tag: with
  `httpcache.ini TagHeader=Cache-Tag` the answers carry the tags, and a webhook receiver purges them.
- `/api/content/v1/health/*` answers may be cached for `[ContentApiSettings] AnonymousMaxAge` seconds; keep health
  routes out of edge caching ([Clusters and reliability](clusters-and-reliability.md#health-checks)).

## A Worker in front of the API

The npm package **`@exponentialcms/edge`** (repository `se7enxweb/exponentialcms-edge`) runs Exponential front ends on
edge runtimes, Cloudflare Workers among them: query answers cached in the Worker's Cache API with their purge tags,
the webhook end point as a `fetch` handler, tag purges for Cloudflare, tag headers for pages, and a small router.

```ts
import { createClient } from '@exponentialcms/client';
import { cachedQuery, cloudflarePurgeTags, createEdgeHandler } from '@exponentialcms/edge';
```

- `cachedQuery()` keys an answer by siteaccess, query and variables, and lets previews and sessions bypass the cache.
- `cloudflarePurgeTags({ zoneId, apiToken })` purges the tags a webhook names.
- Keep `EXPONENTIAL_URL`, `EXPONENTIAL_WEBHOOK_SECRET`, `CF_ZONE_ID` and `CF_API_TOKEN` as Worker secrets
  (`wrangler secret put`), never in the code or `wrangler.toml`.

See the package's own documentation for the full API, its platforms and its tests.

## Purging a front end at the edge

When the front end renders the pages (Workers, Pages Functions, an Astro or React build), Exponential's
`exp_proxy_purge` does not know those pages. Its webhooks do:

1. Make a webhook end point in the administration (Setup > GraphQL) or through the API, pointing at your Worker or
   Pages Function, with a secret ([Events, webhooks and subscriptions](../../headless/events-and-webhooks.md)).
2. The receiver checks `X-Exponential-Signature` (`sha256=` HMAC of the timestamp and the body) and
   `X-Exponential-Timestamp`, then purges the event's tags in the zone (`cloudflarePurgeTags`, or the
   `purge_cache` call with `tags`).
3. Each page the front end serves carries the union of the tags of the answers it used, in `Cache-Tag`
   (`cdnCacheTagHeaders(..., 'cloudflare', 'site1-')` of `@exponentialcms/client`). Use a prefix per site or
   environment when several share a zone, so a purge on staging never drops production.

The token for the purge needs only **Zone > Cache Purge** on that zone; [Operations](operations-and-checklist.md#api-tokens).

## A front end on Cloudflare Pages

- **Astro or React** ([Exponential headless with Astro and React in 10 minutes](../../headless/astro-react-in-10-minutes.md)):
  connect the front end's repository to Pages, set the build command (`npm run build`) and the output directory
  (`dist`), and give the build the site's address as an environment variable (`EXPONENTIAL_URL`, or
  `VITE_EXPONENTIAL_URL` for Vite). A build-time site reads the content while building; trigger a new build from a
  webhook (a Pages deploy hook) when content changes. The Astro integration `@exponentialcms/astro` adds a content
  loader, the webhook end point and cache-tag headers; its adapters for Cloudflare are expected to work but are not
  tested in its CI.
- **Never** put an API key with write scopes into a front end's build variables if the code can show it; use a
  public read key (`./console exp:graphql:public-key --siteaccess=site --apply`).
- **Static publishing** ([Static publishing](../static-publishing.md)): Exponential can publish a static copy of the
  site to a git repository ([targets and credentials](../static-publishing-targets-and-credentials.md)). Connect that
  repository and branch to a Pages project and Pages serves every new publish. Exponential itself pushes only to the
  repository; it has no direct upload to Pages.

## Workers KV

Exponential has no KV integration. KV fits what the edge decides alone, without asking the site: a maintenance
banner, an A/B split, a redirect list you export from the site and load into KV, feature flags of a front end.
Content stays in Exponential; do not copy content into KV as a second source of truth.

## Subscriptions and long requests

- GraphQL subscriptions use Server-Sent Events and WebSockets; Cloudflare proxies both. Never cache
  `/api/graphql/subscribe`, and check Cloudflare's connection and idle timeouts for long-lived connections.
- Cloudflare ends a request whose origin does not start answering within its proxy timeout (about 100 seconds on most
  plans) with a `524`. Bulk jobs, large exports and imports through the API should use the job routes
  ([Bulk operations and jobs](../../headless/bulk-and-jobs.md)) and poll, rather than one long request.

## Related pages

- [Headless Exponential: start here](../../headless/README.md)
- [Cache tags and invalidation](../../headless/caching.md)
- [CORS, rate limits and the request shield](../../headless/cors-rate-limits-and-shield.md)
- [CORS for the REST API](../../bc/6.0/rest-cors.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
