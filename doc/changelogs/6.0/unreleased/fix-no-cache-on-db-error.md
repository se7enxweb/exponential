## 2026-12-23: Output rendered while the database fails is no longer kept in the caches

### Fixed

- Fixed: a cache-block, a content view cache entry and every other entry generated through the cluster file
  handler's `processCache()` are no longer stored when the database failed the request (a statement that timed out
  or failed, a lost or unavailable connection). Such output could miss parts, for instance a header menu block whose
  fetch failed, and was served until the entry expired (a day for `expiry=86400`). The page is shown once; the next
  healthy request stores the entry. A warning names each entry that was not stored and the first database error.
- Added: stale-if-error. While the database fails, an entry whose previous copy expired at most
  `[DegradedRenderSettings] StaleIfError` seconds ago (86400 by default, 0 turns it off) is shown from that copy
  instead of the degraded render (cluster file handlers, compiled and interpreted `{cache-block}`, Smarty
  `{expcacheblock}`).
- Added: `expDegradedRender` (the per-request flag, set by `eZDBInterface::reportError()`,
  `eZDBInterface::noteDegraded()`, `eZDBException` and `eZDBNoConnectionException`, cleared by the request reset hook
  `degradedrender`) and `expCacheStoreGuard` (`allowStore()`, `staleCopy()`). A duplicate key
  (`IgnoreErrorCodes[]`: 1062, 23505) does not count.
- Added: `[DegradedRenderSettings] RefuseEmptyCacheBlock=disabled`; enabled, a cache-block whose output is empty or
  only whitespace is never stored.
- Fixed: `eZFile::create()` no longer renames an incompletely written temporary file into place (a full disk), and
  the DFS backend copies files from the shared storage to the local disk through a temporary file, so a killed
  process never leaves a partial cache file under its real name.
- Upgrade note: `[DegradedRenderSettings] StoreOnDatabaseError=enabled` restores the old behavior. Clear the template
  compile cache once (`php bin/php/ezcache.php --clear-id=template`) so compiled templates show the stale copy of a
  cache-block. A page whose templates run a statement that always fails is no longer cached: fix the statement or add
  its error number to `IgnoreErrorCodes[]`. Guide:
  [No cache entries from a failing database](../../../eng-us/bc/6.0/degraded-render-cache.md).
