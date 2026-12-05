# Proposal

Feature set 25 of the headless program (cache and CDN purge), after `add-api-objects`. Meant for upstream
(se7enxweb/exponential).

## Why

Deploy pipelines and editors' tools need to purge what a change made stale without a shell on the server, by the same
cache tags the API sends, and see whether the caches work.

## What Changes

- The set `cache` (`expApiCacheOperations`): `cache.status` and `cache.purge` (tags, all, dry run), for
  `setup/managecache`; purging with a key needs the new scope `cache` (`rest.ini [ApiKeySettings] Scopes[cache]`).
- The role-aware HTTP cache purges by tag; the response cache expires as a whole; audited as `system.cache.clear`.

## Capabilities

### New Capabilities
- `api/cache`: cache state and purge.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (provider, scope), EN and DE documentation, tests. Off by
default.
