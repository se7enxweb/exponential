# Design: Shared state on several servers

## Context

See proposal.md - Why, and `inventory.md` for every place with file, path and category. The series this change
completes routes everything that goes through `eZClusterFileHandler` (caches to Valkey, stored files to S3) and adds
a database cron lock (`add-aws-lambda-deployment` D6). Two kernel areas already know a shared state directory:
the HTTP cache (`httpcache.ini SharedStateDir`) and the SQL query cache (`querycache.ini SharedStateDir`, default
below the DFS mount); both need a mounted shared disk, which an object store setup does not have.

## Goals / Non-Goals

Goals: every C and D place of the inventory correct on several servers; no behaviour change without configuration;
the database as the default shared backend so no new service is needed; Valkey as the fast option; a guard that keeps
the inventory complete.

Non-goals: per-server logs across servers; extensions outside the kernel repository (they get the interface and
the guard pattern); a general key-value API for templates.

## Architecture rules touched

- **Kernel changes surgical, offered upstream:** a new interface with two implementations and one table; the places
  of the inventory change only where they read or write their state. Each touched place keeps its single-server code
  path behind the setting.
- **Upstream changes name no installation detail.**
- **Tests never write to a site database:** the database implementation is tested against throwaway databases, the
  Valkey implementation against a container.
- **Database tables reach existing installations through `exp:upgrade`** (database stage).

## Decisions

### D1 One interface, selected by one setting

`expSharedState` (kernel, `kernel/classes/sharedstate/`):

| Method | Meaning |
|---|---|
| `get( $key )` | value or `null` (expired counts as missing) |
| `set( $key, $value, $ttl = 0 )` | store a string; `0` = no expiry |
| `setIfAbsent( $key, $value, $ttl )` | atomic; `true` when stored (nonces, leases, one-time secrets) |
| `compareAndDelete( $key, $value )` | atomic; release of a lease by its holder |
| `increment( $key, $by, $ttl )` | atomic; creates with `$ttl` when absent, returns the new value (fixed windows) |
| `generation( $name )` / `bump( $name )` | a counter that only grows; read once per request (memo) |

Keys are namespaced by the installation (database name and host, as the Valkey cache's installation hash) so several
installations can share a backend.

`site.ini [SharedStateSettings] Handler=` selects the implementation: empty (default) = **single-server mode**, every
inventory place runs its code from before this change; `expSharedStateDB` = database; `sevenxValkeySharedState` =
Valkey (in `sevenx_valkey_cache`, on the connection of `add-valkey-cache-serverless` D1). `eZSys::isMultiNode()` is
true when a handler is set. Alternative: an implementation of the interface over today's files for single-server
mode. Rejected: it changes every place's storage on update, which is what "no change without configuration" forbids.

### D1a Database implementation

Table `exp_shared_state` (`name` VARCHAR(190) primary key, `value` MEDIUMTEXT, `expires` INT, `updated` DOUBLE),
created for every supported database by the schema files and `exp:upgrade`. `setIfAbsent` = insert, duplicate key =
false (an expired row is replaced in the same statement where the dialect allows, else delete-then-insert in a
transaction); `increment` = upsert (`ON DUPLICATE KEY UPDATE`, `ON CONFLICT`, `MERGE` for Oracle) that resets the
value when the row has expired; `compareAndDelete` = `DELETE … WHERE name = ? AND value = ?`. A cronjob part
(`infrequent`) deletes expired rows. Reads go to the primary.

### D2 Counters, flags and values (inventory 3, 4, 5, 13, 20, 21, 22, 25, 26, 28)

- Password grant failures, API key limit, classifier thresholds: `increment()` with the window as TTL. APCu stays a
  local shortcut only for "already over the limit" answers within the same window.
- Rate-limit audit dedupe, trigger nonces: `setIfAbsent()`.
- Cron pause flag: `set()` without TTL (no longer in the cache directory, so a cache clear keeps it); the pause log
  goes to the audit log.
- WebDAV lock tokens: `set()` with the lock timeout.
- Storage scan checkpoint, migration checkpoints, bounce reader status: `set()` of the JSON the files hold today.

### D3 Locks as leases (inventory 14, 15)

`expSharedLock::acquire( $name, $ttl )` = `setIfAbsent( "lock:$name", <token>, $ttl )`, `refresh()`,
`release()` = `compareAndDelete()`. Used by the notification run and the upgrade/migration lock. The cron lock of
`add-aws-lambda-deployment` D6 (`expCronLock`) gets an implementation on top of it (`expCronLockShared`), so one
mechanism covers all; `expCronLockDB` there may be replaced by it (noted for that change).

### D4 Shared generations for local caches (inventory 1, 2, 6, 7, 8, 27, 31, 32, 33)

Local caches keep their files and APCu entries; what must reach every server is the information "invalid since".

- **GraphQL response cache:** `expired` → generation `graphql:responses`, `credentials-forgotten` → generation
  `graphql:credentials`; the early path (before the kernel) reads both through a minimal client of the configured
  backend. Credentials generation is read on every request, without APCu (rights).
- **HTTP cache:** with a shared handler, the state of `SharedStateDir` (generation time and tag purge times) lives in
  the shared state as one value updated under `expSharedLock`; the existing APCu copy with its documented TTL stays.
  `forgetUser()` additionally sets `httpcache:user:<id>` to the current time; `loadRecord()` rejects a record older
  than that stamp (one read per request of a signed-in user, no APCu).
- **SQL query cache, `Mode=shared`:** table write times as values `qc:table:<name>`; the existing "started before the
  write" rule unchanged.
- **Velocity response cache marker:** generation `velocity:responses`.
- **Migration recording list, image alias keys, help ids, SSL zones:** generation per area; a local cache file is
  valid only for the generation it was written under.

### D5 File-like data through the cluster file handler (inventory 11 exports, 12, 23, 24)

Upload bytes and records, URL import session files, persisted queries, content job exports and logs are written with
`eZClusterFileHandler` below `<Var>/shared/<area>/…` (not below the cache directory, so the dispatching handler of
`add-valkey-cache-serverless` D4 sends them to the storage handler, S3). Readers that need a path fetch a local copy.
Expiry as today (sweep by age), through `getFileList()`.

### D6 Journals, queues and run records in tables (inventory 9, 10, 11, 14 history, 16, 17, 18, 29)

- `exp_graphql_event` (`id` auto-increment, `created`, `type`, `payload`): the position of an event is its id; the
  `<generation>.<offset>` format stays readable for clients that resume across the update (mapped to the first id
  after the update).
- Webhooks: outbox and failed deliveries in `exp_webhook_delivery`, cursor as a shared value, secret rotations next
  to the endpoints in `exp_webhook_endpoint`.
- `exp_run` for admin-started runs (cronjob "run now", migration job, preload, notification history) and content
  jobs: `kind`, `id`, `host`, `pid`, `state`, `progress`, `heartbeat`, `result`. Status pages read the table; "stop"
  sets a flag the run reads between steps (a pid is only valid on its own host); a run whose heartbeat is older than
  its TTL counts as dead. Output logs via D5.
- Image alias backlog: in multi-node mode entries go only to the job queue (`expImageAliasJob::queueMiss()`, an
  `expqueue` job with an idempotency key, stored in the database); without `expqueue` the local backlog stays and
  the check (D11) reports it as per server.

### D7 Secrets the installation generates for itself (inventory 19, 20)

A configured secret (`shop.ini [OrderReceiptSettings] Secret`) wins as today. The request classifier salt has no
setting outside tests (`[ClassifierSettings] salt` is a test option); it is the random value of `salt.txt` plus
`site.ini [HTMLForms] Secret`, and only the random part moves. Without a configured secret, multi-node mode generates
it once with `setIfAbsent( "secret:<name>", random )` and reads it from there; the local file is not used. The check
(D11) recommends configuring the order receipt secret.

### D8 Placeholder images (inventory 30)

The size placeholder SVG is served by a route that renders it (deterministic, cacheable), not from a file the
browser may request from another server.

### D9 Static cache (inventory 34)

Not made multi-node: the web server serves its files without PHP, so they would have to live on shared storage. In
multi-node mode, enabling it is refused by the check unless `StaticStorageDir` is marked shared
(`[SharedStateSettings] StaticCacheShared=enabled`, the operator's statement that the directory is a shared mount);
the documentation recommends the HTTP cache instead.

### D10 Configuration written by admin pages (inventory 36–40)

`eZSys::isReadOnlyMode()` (`add-readonly-runtime` D4) is also true in multi-node mode for the writers listed there
(classic menu settings, active extensions, INI editor and `eZINI::save()` callers, extension wizard, package
conversion in place). They show the read-only message, which names the deploy. `[SharedStateSettings]
ConfigThroughDeploy=enabled` (default) can be disabled by an operator whose settings directory is a shared mount.

### D11 Check and guard

- `exp:multinode:check`: handler and table present, a write/read/increment round trip, `SharedStateDir` settings that
  would be bypassed, static cache, sessions in files, secrets not configured, APCu-only places in their
  single-server path; exits non-zero on an error.
- Guard test `tests/tests/kernel/multinode/LocalStateInventoryTest.php` with `local-state-inventory.php` (path =>
  category, from `inventory.md`): it scans `kernel/`, `lib/` and `extension/` with the patterns of the inventory and
  fails on a file not listed, and on a listed file that no longer matches. Extensions can reuse the test class with
  their own list.

## Risks / Trade-offs

- [Database load per request] → generations read once per request; counters only on the requests they limit; Valkey
  recommended for large installations; measured in task 7.
- [Rights generation read without APCu on every request] → one primary key read; accepted for correctness.
- [Several tables and many touched classes] → grouped by mechanism, each group with tests and its own commit; the
  single-server path stays as it is and is covered by the existing tests.
- [Extensions keep local state] → guard test pattern and a checklist in the documentation.

## Migration Plan

1. Update; `exp:upgrade` (database stage) creates the tables.
2. Set `[SharedStateSettings] Handler`; run `exp:multinode:check`.
3. Configure the generated secrets explicitly (recommended).
4. Rollback: unset the handler; local state starts empty (pauses, running jobs and upload sessions of the shared
   backend are not carried back).
