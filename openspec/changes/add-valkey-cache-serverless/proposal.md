# Proposal: All caches in Valkey for serverless and multi-node installations

Redmine: #16915 (https://pm.team.in-mv.com/issues/16915). Meant for **upstream** (se7enxweb): the extension part
goes to `se7enxweb/sevenx_valkey_cache` (https://github.com/se7enxweb/sevenx_valkey_cache), the kernel part to
`se7enxweb/exponential`. Written for any Exponential installation. Part of the AWS Lambda series:
`add-dfs-s3-backend` (files), `add-valkey-cache-serverless` (caches), `add-readonly-runtime`,
`add-aws-lambda-deployment`.

## Owner decisions (2026-12-15)

These decisions override the text below where they differ.

- **The connection layer lives in `sevenx_valkey` exactly as D1 specifies** (TLS, ACL user, password from the
  environment, cluster mode, read replica).
- **Valkey stays optional.** It is required only for serverless mode (no shared or writable file system). Normal
  installations keep their file caches; nothing changes without the new settings.
- **Kernel pieces** (`expDispatchClusterFileHandler`, `expExpiryStorage`) ship in the kernel, off by default, in
  6.0.15. Extension releases raise the last position of their version (for example 1.0.2.13 -> 1.0.2.14).
- **Passwords never in an INI file:** `PasswordEnvVar` as in D1, or `PasswordSecret` naming a secret of the
  kernel's secret store (`env:<VAR>` or an encrypted stored secret).
- **Tests:** a Valkey container in CI; on the maintainers' build host Valkey runs as a podman container.
  ElastiCache Serverless is tested once an AWS account exists.


`sevenx_valkey_cache` already keeps the content view cache, the compiled INI cache and `{valkey-block}` entries in
Redis or Valkey, with generation locks and node and subtree indexes. Three things stop it from carrying a
serverless or multi-node installation:

- It connects to one host and port without TLS, authentication or cluster mode. Managed services such as
  ElastiCache Serverless for Valkey require all three.
- The other caches (`{cache-block}`, template block cache, user and class caches, the expiry timestamps in
  `expiry.php`) still go through the cluster file handler to files. On function instances that means the object
  store for every cache entry, and `expiry.php` is locked with a local `flock()` that does not protect two
  instances against each other (the extension's TODO item 6).
- Clearing all caches scans the key space (`SCAN`), which grows with the number of keys and, in cluster mode, has
  to visit every node.

## What Changes

- Shared connection layer in `sevenx_valkey` (https://github.com/se7enxweb/sevenx_valkey): TLS, user and password
  (password from an environment variable), cluster mode, read replica; works with ElastiCache Serverless for Valkey.
  `sevenx_valkey_cache` and the `sevenx_valkey` template operator both use it instead of their own `new Redis()`.
  Upstream (Graham, 2026-12-09) wants both extensions expanded and cleaned up; caches in Redis/Valkey for speed are agreed.
- Extension: a cluster file handler for cache paths, so every cache the kernel writes below its cache directory is
  kept in Valkey; stored files (images, uploads, image aliases) keep using the configured handler, for example the
  S3 backend from `add-dfs-s3-backend`.
- Extension: stale entries are served while another process regenerates (the extension's TODO item 4).
- Extension: clearing all caches by switching a generation number instead of scanning keys.
- Kernel: `eZExpiryHandler` reads and writes through a storage interface; the extension provides a Valkey storage
  with atomic updates (TODO item 6). Default behaviour unchanged.
- Kernel: a small dispatching cluster file handler that sends cache paths to one handler and all other paths to
  another, configurable in `file.ini`.
- Extension: the check reports memory, eviction policy and cluster mode and warns about settings that can lose
  locks or expiry timestamps.

## Capabilities

### New Capabilities

- `cache-store-valkey`: where caches live when the Valkey store is active, generation locking, stale entries,
  clearing, expiry timestamps, connection modes, failure behaviour.

### Modified Capabilities

None (no spec covers the extension or the cluster handler yet).

## Out of scope

- Sessions in Valkey: `add-aws-lambda-deployment` (PHP's own `redis` session handler, configuration only).
- Compiling `{valkey-block}`, batch reads with `MGET`, payload compression (extension TODO items 1, 3, 5): own
  tickets, not needed for serverless.
- Further features of the `sevenx_valkey` template operator beyond switching it to the shared connection: own ticket.
- Memcached or other stores.

## Impact

- Extension `sevenx_valkey`: connection factory and settings (`valkey.ini`), operator switched to it.
- Extension `sevenx_valkey_cache`: depends on `sevenx_valkey`; cache cluster file handler, expiry storage, generation based
  clear, settings in `valkeycache.ini`, tests, README and feature page.
- Kernel: `eZExpiryHandler` behind `expExpiryStorage` (surgical change, file storage stays the default), new
  `expDispatchClusterFileHandler`, settings comments in `file.ini` and `site.ini`.
- Requires the PHP `redis` extension, as the extension does today; on Lambda from a Bref extension layer.
- No database schema change. Installations without the new settings behave exactly as before.
