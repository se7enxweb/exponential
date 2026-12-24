# Upgrading to 6.0.15: no cache entries from a failing database

A page rendered while the database fails the request is no longer kept in the caches. Before 6.0.15 a
`{cache-block}` whose body ran a fetch that timed out was stored with what the template made of the empty result,
for instance a header menu without its items, and every visitor got that block until it expired (a day for
`expiry=86400`), long after the database was healthy again.

## In short

- **A request is degraded** from its first database error on: a statement that failed (a timeout, a lock wait, a
  lost connection), a statement sent without a connection, a connection that could not be opened, or a connection
  that was lost and opened again during the request. A duplicate key (MySQL/MariaDB `1062`, PostgreSQL `23505`) does
  not count: code expects it and handles it.
- **Nothing a degraded request renders is stored**: no cache-block, no content view cache entry (neither the file
  nor the shared view cache in Valkey), no other entry generated through the cluster file handler's
  `processCache()`. The page is shown once as it was rendered. The next healthy request stores the entry.
- **Stale-if-error**: while the database fails, a cache-block or view whose previous copy expired at most a day ago
  (`StaleIfError`) is shown from that copy instead of the degraded render. The copy stays expired, so the next healthy
  request renders it again.
- **A warning** in the debug output (and in `warning.log` with `[DebugSettings] AlwaysLog[]=warning`) names each
  entry that was not stored and the first database error of the request; the error itself is in `error.log` as before (`Not stored in the cache: <file>, because it was rendered while the database failed
  the request (...)`), and each stale copy shown.
- **Opt-in**: `RefuseEmptyCacheBlock=enabled` never stores a cache-block whose output is empty or only whitespace.
- **Cache files are complete or absent**: a file is written under a temporary name and renamed into place (as
  before), a write that stops short (a full disk) is no longer renamed into place, and the DFS handler's copy from the
  shared storage to the local disk is atomic as well.

## Settings

`settings/site.ini`, section `[DegradedRenderSettings]`; override them in `settings/override/site.ini.append.php` or a
siteaccess:

| Setting | Default | Meaning |
| --- | --- | --- |
| `StoreOnDatabaseError` | `disabled` | `enabled`: store what a degraded request renders, as before 6.0.15 |
| `StaleIfError` | `86400` | seconds after its expiry an entry's previous copy may still be shown while the database fails; `0`: never |
| `IgnoreErrorCodes[]` | `1062`, `23505` | driver error numbers that do not make a request degraded |
| `RefuseEmptyCacheBlock` | `disabled` | `enabled`: never store a blank cache-block |

## What you do

- **Nothing**, in most installations. Clear the template compile cache once after the upgrade
  (`php bin/php/ezcache.php --clear-id=template`), so compiled templates show the stale copy of a cache-block as
  well; until they are compiled again, they only refrain from storing it.
- **If the warning appears on every request of a page**, a template of that page runs a statement that always fails
  (a query against a table that does not exist, a broken custom fetch). The page is then never cached: fix the
  statement, or add its error number to `IgnoreErrorCodes[]`.
- **Enable `RefuseEmptyCacheBlock`** when no cache-block of the site is ever empty on purpose. A block that may be
  empty (a list without items yet) is then rendered on every request.

## What stays as it was

- A healthy request stores exactly what it stored before, byte for byte.
- The `{valkey-block}` template function of the `sevenx_valkey_cache` extension writes to Valkey itself; the
  extension needs its own release to ask `expCacheStoreGuard::allowStore()` there. Its cluster file handler builds on
  `eZFSFileHandler` and refuses with it.
- Twig's `{% expcacheblock %}` is not stored while degraded, but shows the degraded render rather than a stale copy.
- The HTTP page cache and Velocity's response cache follow their own rules: a page with a degraded block in it is
  kept by them as before.

## For developers

- `expDegradedRender` (`lib/ezdb/classes/expdegradedrender.php`): `mark()`, `isDegraded()`, `summary()`, `reset()`.
  A driver of its own calls `eZDBInterface::noteDegraded( $reason, $errorNumber )` in its error path, or
  `reportError()` as the shipped drivers do.
- `expCacheStoreGuard` (`kernel/classes/expcachestoreguard.php`): `allowStore( $path, $scope, $data )` before a cache
  of your own stores what was rendered, `staleCopy( $handler, $retrieveCallback, $ttl, $expiry )` for stale-if-error.
- `eZTemplateCacheBlock::store()` returns the text to show (the rendered text, or the stale copy); compiled templates
  output what it returns.
- The flag is cleared at the start of each request (reset hook `degradedrender` of `expKernelServiceScope`), also in a
  persistent Velocity worker. A command-line script is one request from start to end: a long script that renders and
  caches pages after it handled a database error calls `expCacheStoreGuard::resetRequest()` once the database is
  healthy again. The PHPUnit extension of the test suite clears it after each test.
