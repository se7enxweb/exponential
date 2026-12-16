# Design: All caches in Valkey for serverless and multi-node installations

## Context

See proposal.md - Why.

**Extension today** (`sevenx_valkey_cache`, settings `valkeycache.ini [ValkeyCacheSettings]`):
`sevenxValkeyCacheBlock` opens a `Redis` connection (PHP `redis` extension) to `Host`/`Port`/`Database`, optionally a
read replica (`ReadHost`), with `pconnect` as an option and igbinary serialisation when available. It stores entries
with a TTL, generation locks (`LockTTL`, `LockWait`, `LockRetryDelay`), node and subtree index sets, a request-local
copy, and a key prefix per installation (`KeyPrefix` + `InstallationHash`). `sevenxValkeyINICache` keeps compiled INI
arrays in one hash. Kernel hooks call the extension from `eZINI` and from the content view
(`kernel/private/classes/views/content/view.php`); clearing reaches it through `[Cache] ClearListeners[]`
(`sevenxValkeyCacheClearListener`). `clearAll()` deletes by `SCAN` (`deleteKeys()`).

**Kernel today:** every other cache goes through `eZClusterFileHandler::instance( $path )`, built from
`file.ini [ClusteringSettings] FileHandler` (an `eZClusterFileHandlerInterface`, about 45 methods). The same handler
serves caches and stored files. `eZExpiryHandler` keeps the timestamps in `expiry.php` through the cluster handler and
serialises writers with a local `flock()`. Pattern clears come from `eZContentCache` (`fileDeleteByDirList()` with
`"$nodeID-..."` suffixes) and `ezjscCacheManager`.

## Goals / Non-Goals

Goals: managed Valkey (TLS, auth, cluster mode); every cache in Valkey; atomic expiry timestamps; stale serving;
clear-all without scanning; no change without configuration.

Non-goals: extension TODO items 1, 3, 5; a general key-value API; Memcached.

## Architecture rules touched

- **New functionality in an extension; kernel changes surgical and offered upstream:** the cache handler, the
  expiry storage and the connection live in the extension. The kernel gets two generic pieces any cache backend
  can use: the dispatching handler (new class) and the storage interface in `eZExpiryHandler` (existing file, comment
  with #16915, row in the kernel table of AGENTS.md).
- **Upstream changes name no installation detail.**
- **INI precedence and clearing:** new keys in the extension's `valkeycache.ini`; after a change the whole cache
  is cleared, including Valkey through the clear listener.
- **Secrets not in git:** the password comes from an environment variable named in the INI (D1).
- **Tests never write to a site database or store:** a throwaway Valkey container per test run.

## Decisions

### D1 One connection factory with TLS, auth and cluster mode, in `sevenx_valkey`

`sevenxValkeyConnection::get( $role )` (`$role` = `write` or `read`) lives in `sevenx_valkey` and replaces every
`new Redis()` in both extensions (the cache block, the INI cache, the check, the template operator).
`sevenx_valkey_cache` declares `sevenx_valkey` as a Composer dependency. The connection keys move to
`valkey.ini [ValkeySettings]`; the old `[ValkeyCacheSettings] Host/Port/Database/ReadHost/ReadPort/Persistent` keep
working as a fallback for one release and log a deprecation notice. Alternative: keep the factory inside
`sevenx_valkey_cache`. Rejected: the operator would keep its own connection code, which is what upstream wants
cleaned up. New keys:

| Key | Default | Meaning |
|---|---|---|
| `Mode` | `single` | `single` (today's behaviour) or `cluster` (`RedisCluster`) |
| `Seeds[]` | empty | cluster seed nodes `host:port`; for ElastiCache Serverless the one endpoint |
| `TLS` | `disabled` | `enabled` uses `tls://` and the system CA store |
| `TLSCAFile` | empty | own CA file |
| `Username` | empty | ACL user |
| `PasswordEnvVar` | empty | name of the environment variable holding the password |
| `PasswordSecret` | empty | name of a secret in the kernel secret store (`env:<VAR>` or stored); used when `PasswordEnvVar` is empty |
| `ConnectTimeout`, `ReadTimeout` | `1.0`, `1.0` | seconds |

`Database` is ignored in cluster mode (only database 0 exists); the factory logs that once. Existing keys keep
their meaning. Alternative: `predis/predis` via Composer. Rejected: the extension already depends on the `redis`
PHP extension, igbinary serialisation and `pconnect`; a second client would double the code paths.

### D2 Hash tags for cluster mode

In cluster mode every multi-key operation (lock plus entry, entry plus index, Lua scripts) must hit one slot. Keys of
one entry use the hash tag `{<prefix>:<entry key>}`; index sets are separate single-key operations. `MGET` on
`RedisCluster` splits across slots by itself (prefetch keeps working). The generation counter (D5) and the expiry
hash (D6) are single keys.

### D2a Cluster mode after sevenx_valkey_cache 1.0.2.13 (added with #16917)

`sevenx_valkey_cache` 1.0.2.13 (se7enxweb/sevenx_valkey_cache#1) changed what D2 assumed about the indexes and
added multi-key operations. In cluster mode:

- **Index take on purge:** a purge renames the index (`zidx:node:<id>`, `zidx:subtree:<id>`, sorted sets scored by
  expiry) to `<index>:purge:<token>` before deleting its members. `RENAME` needs both names in one slot: the index
  name carries its own hash tag, `{<prefix>zidx:node:<id>}`, and the taken name keeps it,
  `{<prefix>zidx:node:<id>}:purge:<token>`. The sentence "index sets are separate single-key operations" in D2 no
  longer holds for the purge.
- **Member deletion:** members of one index are entry keys in different slots. The batched `UNLINK` (up to 500
  keys per call) is grouped by slot (`RedisCluster` does not split a multi-key `UNLINK`), or sent per key.
- **Pipelines:** `put()` writes entry, index (`ZADD`, `ZREMRANGEBYSCORE`, `EXPIRE … GT`) and lock release in one
  pipeline. php-redis `RedisCluster` has no pipeline mode; in cluster mode these become single commands, the entry
  first, so a failure leaves at most an index member without entry (harmless) and never an entry without index.
- **Single-key scripts:** the lock compare-and-delete and the `EXPIRE … GT` fallback each touch one key and need
  no hash tag. The `INFO server` probe for `EXPIRE … GT` asks one node; a mixed-version cluster is not supported.
- **Key layout:** the prefix of 1.0.2.13 is `<KeyPrefix><installation hash>:<serializer marker>:`; the generation of
  D5 follows it, so a generation switch never crosses installations or serializers.

Tests for D9: the three-node cluster run covers a purge with members in at least three slots.

### D3 Cache cluster file handler

`sevenxValkeyClusterFileHandler` implements `eZClusterFileHandlerInterface` for cache paths:

- **Entry:** a hash with fields `data`, `mtime`, `size`, `datatype`, key `<prefix><gen>:f:{<path>}`, TTL
  `FileTTL` (new key, default 7 days), refreshed on write.
- **Directory index:** a set per directory with the file names, so `fileDeleteByDirList()` (the node view cache
  clear) deletes exactly the matching entries without scanning. `fileDeleteByWildcard()` with a wildcard only in the
  last segment uses the index; any other pattern switches the generation (D5): it may clear more than asked, never
  less.
- **Locks and stale entries:** `startCacheGeneration()` = `SET NX PX` on the lock key with a token,
  `endCacheGeneration()` stores and releases by compare-and-delete (Lua, same slot). `hasStaleCacheSupport()` is
  true: while the lock is held, `processCache()` returns the expired entry; without one it follows
  `[ClusteringSettings] NonExistantStaleCacheHandling`. The expiry checks reuse the kernel's static logic with the
  stored `mtime`.
- **Callers that need a path:** retrieve callbacks receive a file path and some `include` it. The handler writes the
  entry to the same relative path below the writable var directory when the local copy is missing or its mtime
  differs from the entry (one `HMGET mtime size`; data only on change). `fetchContents()` callers never touch the
  disk.
- `requiresPurge()` false (TTL does it); `getFileList()` from the directory indexes of the current generation.

### D4 Dispatching handler in the kernel

`expDispatchClusterFileHandler` (kernel, generic) as `[ClusteringSettings] FileHandler`, with
`[DispatchClusteringSettings] CacheHandler=sevenxValkeyClusterFileHandler` and `StorageHandler=<previous handler>`.
A path is a cache path when it lies below `<VarDir>/<CacheDir>` of any siteaccess or below `var/cache`, except
the public caches (packed JavaScript and CSS, text-to-image), which browsers fetch by URL and therefore stay with
the storage handler and its `applyServerUri()` (CDN). Instance methods forward by the instance's path; static and
multi-path methods by their arguments; a copy or move across the boundary reads from one and writes to the other.
Alternative: let callers choose. Rejected: hundreds of call sites, and every extension would have to change.

### D5 Generation-based clear

The key prefix gains a generation number stored in `<prefix>gen` (no TTL). `clearAll()` and wildcard clears above
the last segment increment it; old entries become unreachable at once and expire by TTL (Scenario: Clear all). The
generation is read once per request. The INI hash keeps its own key outside the generation, so a content clear does
not drop INI data, as today. `deleteKeys()` stays for the CLI script `ezvalkeycacheclear.php --purge-old`, which
removes old generations on demand (on every master in cluster mode).

### D6 Expiry timestamps behind a storage interface

Kernel: `eZExpiryHandler` reads and writes through `expExpiryStorage` (`load()`, `set( $name, $value )`,
`increment( $name )`, `values( $names )`). `expExpiryFileStorage` is today's code (`expiry.php`, `withLock()`) and
stays the default. Selected by `site.ini [FileSettings] ExpiryStorage=<class>`. Extension:
`sevenxValkeyExpiryStorage` keeps a hash `<prefix>expiry` (no TTL, outside the generation); `increment()` is
`HINCRBY`; `set()` only ever raises a value (Lua `max`), so concurrent writers never lose an update (Scenario: Two
instances expire different caches).

### D7 Store unavailable

A connection or command error marks the store as down for the rest of the request, logs once with server and
error (never the password), and makes `processCache()` generate without storing; `exists()` returns false; deletes
are logged as skipped; expiry values count as unknown, which treats caches as expired. The view cache and INI hooks
already fall back to files; with the dispatching handler on a read-only system the INI fallback has to be the
pre-built cache from `add-readonly-runtime`.

### D8 Eviction and the check

Entries, index sets and INI data carry TTLs; the generation counter, the expiry hash and locks in flight must not be
evicted before their time. The documented policy is `volatile-lru`. A new CLI check
`bin/php/ezvalkeycachecheck.php` connects with the settings, writes, reads and deletes a test entry, and reports
version, mode, used and max memory and eviction policy; it warns on `allkeys-*` and `noeviction` and exits non-zero
on a failed check.

### D9 Tests

Extension CI: a Valkey container (single node) and a three-node cluster with TLS for the cluster cases; skipped
with a message without Docker. Unit tests for connection settings (D1), hash tags (D2), path classification (D4),
directory index and wildcard translation (D3), lock release by token, generation clear (D5), expiry storage
(D6) and the down state (D7). Kernel: the existing cluster handler tests run through the dispatching handler with
the file handler on both sides; `eZExpiryHandler` tests run against both storages.

## Risks / Trade-offs

- [Memory for view caches of large sites] → `FileTTL`, `volatile-lru`, the check reports usage; the feature page
  names the sizing.
- [One round trip per cache use for the mtime check (D3)] → generation and expiry hash once per request; the
  request-local copy of the extension covers repeated reads.
- [Wildcard clears above the last segment clear a whole generation (D3/D5)] → measured against the cache-clear
  tests; such patterns are rare in the kernel.
- [Store restart loses caches and expiry values] → only caches; lost expiry values count as expired (safe side).
- [Two repositories] → the kernel part is generic and lands first; the extension declares the kernel version it
  needs, as it did for 6.0.15.

## Migration Plan

1. Update kernel and extension; set the connection keys; run `ezvalkeycachecheck.php`.
2. Set `FileHandler=expDispatchClusterFileHandler`, `CacheHandler=sevenxValkeyClusterFileHandler`,
   `StorageHandler=<previous handler>`, `ExpiryStorage=sevenxValkeyExpiryStorage`.
3. Clear all caches. Old cache files can be removed from the file storage afterwards.
4. Rollback: restore the previous `FileHandler` and `ExpiryStorage`, clear caches.
