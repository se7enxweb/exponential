# Tasks

Abbreviations (`$WT_ROOT` = the local worktree root on the external disk): **KWT** = kernel worktree `$WT_ROOT/exponential-valkey-cache`;
**VWT** / **CWT** = clones of `se7enxweb/sevenx_valkey` / `se7enxweb/sevenx_valkey_cache` under
`$WT_ROOT/`. **VALKEY** = a Valkey container (single node); **VALKEYC** = a three-node
Valkey cluster with TLS (docker compose file in CWT `tests/`).

## 1. Shared connection (sevenx_valkey, VWT)

- [ ] 1.1 Tests first for settings parsing (single, cluster, TLS, user, password from environment, fallback to the old `valkeycache.ini` keys with a deprecation notice), then `sevenxValkeyConnection` (D1); verify the unit tests and connections to VALKEY and VALKEYC (Scenario: ElastiCache Serverless).
- [ ] 1.2 Switch the template operator to the connection; verify its existing tests and a template call against VALKEY.
- [ ] 1.3 README and `valkey.ini` comments for the new keys; verify the documented settings connect to VALKEYC.

## 2. Kernel (KWT)

- [ ] 2.1 `expExpiryStorage` with `expExpiryFileStorage` (today's code moved, behaviour unchanged) and `site.ini [FileSettings] ExpiryStorage` (D6); verify the existing expiry tests pass unchanged and the kernel-classes suite with a cold INI cache.
- [ ] 2.2 `expDispatchClusterFileHandler` with path classification and `[DispatchClusteringSettings]` (D4); verify unit tests for classification (cache, storage, public cache, var/cache) and the cluster handler tests run through the dispatcher with the file handler on both sides.
- [ ] 2.3 Comments with #16915 and AGENTS.md kernel-table rows; verify `openspec/bin/ref --check` reports 0 errors.

## 3. Cache handler and storage (sevenx_valkey_cache, CWT)

- [ ] 3.1 Use the shared connection everywhere, declare the `sevenx_valkey` dependency in `composer.json` and `extension.xml`; verify the existing extension tests against VALKEY and VALKEYC.
- [ ] 3.2 Hash tags for cluster mode (D2, D2a); verify lock plus entry, the Lua scripts, the index `RENAME` on purge and the member deletion across at least three slots run on VALKEYC without `CROSSSLOT` errors, and `put()` without pipeline in cluster mode.
- [ ] 3.3 `sevenxValkeyClusterFileHandler`: entries, directory index, wildcard translation, local copies (D3); verify with VALKEY (Scenario: View cache in the store; Scenario: Uploaded image stays on the file storage; Scenario: Second instance hits the cache; Scenario: Compiled cache file is included; Scenario: Node published).
- [ ] 3.4 Locks and stale entries (D3); verify with two processes against VALKEY (Scenario: Stale entry during regeneration; Scenario: Generating instance dies).
- [ ] 3.5 Generation-based clear and `ezvalkeycacheclear.php --purge-old` (D5); verify with 100 000 entries that clear-all returns within one second and no old entry is served (Scenario: Clear all).
- [ ] 3.6 `sevenxValkeyExpiryStorage` (D6); verify concurrent updates from two processes keep both values (Scenario: Two instances expire different caches).
- [ ] 3.7 Down state (D7); verify with VALKEY stopped mid-test: page delivered, one log line with address and error, no password in the log (Scenario: Redis down).
- [ ] 3.8 `ezvalkeycachecheck.php` (D8); verify against VALKEY with `allkeys-lru` and `volatile-lru` (Scenario: Eviction policy warning).
- [ ] 3.9 Feature page and README: settings, migration, rollback, sizing, eviction policy; verify the migration steps on a test installation (Scenario: Existing installation; Scenario: Off by default by running without the settings).

## 4. Integration

- [ ] 4.1 Test installation with the S3 backend (MinIO) as storage handler and the Valkey cache handler: publish, clear caches, image upload, two PHP-FPM containers in front of one Valkey; verify every scenario of `cache-store-valkey` once end to end and record timings with and without Valkey.

## 5. Owner decisions 2026-12-15

- [ ] 5.1 `PasswordSecret` through the kernel secret store next to `PasswordEnvVar`; verify no password value in any log line.
- [ ] 5.2 Releases of `sevenx_valkey` and `sevenx_valkey_cache` with the last position raised, `ezinfo.php` and `extension.xml` in step.
- [ ] 5.3 Throwaway copy of a real installation with every cache in Valkey (podman on the build host), together with the S3 backend on MinIO.

## Workflow follow-up

- PRs to `se7enxweb/sevenx_valkey`, `se7enxweb/sevenx_valkey_cache` and `se7enxweb/exponential`, each naming #16915.
- Archive the change after review.
