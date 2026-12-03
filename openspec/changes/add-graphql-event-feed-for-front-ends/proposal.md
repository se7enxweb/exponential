# Proposal

Part of the kernel work for the TypeScript SDK of Exponential (`@exponentialcms/*`, decisions 6 and 13 of the SDK
plan): a front end revalidates on demand when content changes, by signed webhooks with retries, a Server-Sent Events
stream and durable delivery through expqueue. Meant for upstream (se7enxweb/exponential); the queue delivery depends
on the package `se7enxweb/expqueue`.

## Why

Most of the feed exists: the event journal (`publish`, `update`, `trash`, `delete`, `move`, `hide`, `reveal`,
`mutation`, package kinds), HMAC-SHA-256 signed webhooks with retries for hours, the SSE stream
`/api/graphql/subscribe` with `Last-Event-ID`, and since 2026-12-03 the purge tags of every answer
(`X-Exponential-Cache-Tags`). Three parts are missing:

1. **A whole cache clear is silent.** `ezcache --clear-tag=content`, `--clear-all` or Setup > Cache clear every view
   cache and the GraphQL response cache, but no event says so; a front end keeps answers the server itself no longer
   trusts.
2. **Delivery is files and a cronjob part.** The outbox of the webhooks is a directory per siteaccess, sent by
   `graphqlwebhooks` in the `frequent` cron group. An installation that runs expqueue workers (systemd, with leases,
   retries, a dead letter, a dashboard) cannot hand the deliveries to them, and a cluster with several nodes sends from
   whichever node runs the cron.
3. **The SDK's names.** The SDK and its docs speak of `content.published`, `node.moved`, `node.hidden`,
   `node.deleted`, `cache.cleared`; the journal's kinds are single words. The mapping must be fixed and documented in
   one place.

## What Changes

- A kernel event kind `clear` (the content caches were cleared as a whole), written once per clear with the scope
  (`content`, `all`, `graphql`) and the siteaccess, with no content object. It reaches a webhook end point or a
  subscription only when it names it (`Events[]=clear`, `contentEvents(events: [clear])`), so existing receivers
  that name no events see nothing new.
- A webhook delivery mode `Delivery=queue` (per end point, default `outbox`): while expqueue is active, each delivery
  is an expqueue job of the type `graphql.webhook` (idempotency key = delivery id, resource = the end point, the
  retry policy of the end point), run by the expqueue workers; the outbox stays the fallback when expqueue is not
  active. The delivery log and Setup > GraphQL show both.
- The documented mapping for SDKs: `content.published` = `publish` and `update`, `node.moved` = `move`, `node.hidden`
  = `hide` (and `reveal` as `node.revealed`), `node.deleted` = `trash` and `delete`, `cache.cleared` = `clear`.

## Capabilities

### New Capabilities
- `graphql/event-feed`: the cache clear event, queue delivery of webhooks and the SDK names of the events.

### Modified Capabilities

## Impact

- Kernel: `kernel/classes/graphql/` (events, listener, webhooks, subscriptions, setup), `kernel/classes/ezcache.php`
  or `eZContentCacheManager` (the clear hook), `settings/graphql.ini`, the GraphQL pages EN/DE, tests in
  `kernel-classes`.
- expqueue: a job type `graphql.webhook` registered from the kernel's settings only while the extension is active; no
  change in the package itself is planned (Depends on: none, if `expqueue.ini [JobType_graphql.webhook]` can live in
  the kernel's settings; else a pull request in se7enxweb/expqueue).

## Out of scope

- Pushing purges to a CDN from the kernel (a receiver of the webhook purges its own cache with the cache tags).
- A per-siteaccess API key (planned separately).
