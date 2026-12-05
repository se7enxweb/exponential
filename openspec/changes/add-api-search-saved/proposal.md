# Proposal

Set 4 (search), the saved searches, after `add-api-notifications`. Meant for upstream.

## Why

Front ends had saved searches only in the administration (bookmarks of content/search).

## What Changes

- `search.saved.list|create|delete|run` on the bookmarks of content/search (expBookmarkTypeSearch), own searches only; offered where the table of system page bookmarks exists.

## Capabilities

### Modified Capabilities
- `api/search`

## Impact

Kernel: `kernel/classes/api/sets/expapisearchoperations.php`, EN and DE documentation, tests. Off by default (the set search).
