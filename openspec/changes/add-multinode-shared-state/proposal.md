# Proposal: Shared state on several servers

Redmine: #16917 (https://pm.team.in-mv.com/issues/16917), child of #16915. Meant for **upstream** (se7enxweb).
Written for any Exponential installation. Completes the series `add-dfs-s3-backend`, `add-valkey-cache-serverless`,
`add-readonly-runtime`, `add-aws-lambda-deployment` for installations that run on more than one web server.

## Why

The series moves stored files to an object store and every cache that goes through the cluster file handler to
Valkey. A review of the kernel (2026-12-10, 85 places, `inventory.md`) found state that bypasses the cluster file
handler: files written directly below the var directory, and APCu entries. On one server that is correct. On several
servers behind a load balancer each server keeps its own copy, and the next request lands elsewhere:

- **Security:** the OAuth password grant counts failed logins per server (three servers, three times the attempts);
  the API key rate limit counts per server and is not enforced at all without APCu; a revoked API key, a changed
  role or user right is still honoured by the GraphQL response cache of the other servers, and the HTTP cache of the
  other servers keeps a user's old role context after a role change; replay protection of the signed migration
  trigger is per server.
- **Stale content:** GraphQL answers, HTTP cache purges (without a shared state directory), the SQL query cache in
  shared mode, the static cache and several small caches are invalidated on the server that handled the change only.
- **Broken features:** resumable API media uploads, the URL import wizard, WebDAV locks, content jobs and their
  exports, admin-started runs (cronjob "run now", migrations, preload) and their status pages, persisted GraphQL
  queries, the GraphQL event journal behind webhooks and subscriptions, order receipt links when no secret is
  configured.
- **Duplicate or unguarded work:** the cronjob pause flag stops cron on one server only; the notification run lock
  and the upgrade/migration lock are local `flock()`s.
- **Configuration in the code tree:** admin pages that save menu settings, active extensions or INI files change one
  server only and are lost with the next deploy.

## What Changes

- A small kernel interface for shared state (`expSharedState`): values with expiry, atomic counters per window,
  set-if-absent with lease, compare-and-delete, and generation numbers. Default implementation keeps today's
  behaviour (local files, APCu); a database implementation ships with the kernel; a Valkey implementation ships
  with `sevenx_valkey_cache`. Selected by one setting.
- Every place of category C (shared cache) and D (shared state) in `inventory.md` moves to the shared state, to the
  cluster file handler (file-like data) or to a database table (journals, queues, job records).
- Local caches that only need to learn about a clear keep their files and APCu entries but key them by a shared
  generation.
- In multi-node mode, admin functions that write into the code tree refuse with a message (the read-only mode of
  `add-readonly-runtime` reused); the static cache is documented as unsupported unless its directory is shared.
- The per-server places (category A) and the build steps (category B) are documented; `exp:build` runs the build
  steps.
- A guard test lists every direct writer below the var directory and every APCu use with its category; a new one
  without a category fails the test.

## Capabilities

### New Capabilities

- `multinode-shared-state`: what an installation on several servers guarantees about limits, invalidation, jobs,
  uploads and configuration, and how new code is kept within it.

### Modified Capabilities

None.

## Out of scope

- Stored files and caches through the cluster file handler: `add-dfs-s3-backend`, `add-valkey-cache-serverless`.
- Cronjob locks for `runcronjobs.php`: `add-aws-lambda-deployment` D6; this change reuses that lock for the other
  local locks.
- Sessions: `add-aws-lambda-deployment` D5 (database by default).
- A log viewer across servers; per-server logs go to stderr (`add-readonly-runtime`).
- Extensions outside the kernel repository: they get the interface, the guard test pattern and a documented
  checklist; their own places are their maintainers' work.

## Impact

- Kernel: new interface and two implementations, one new table (`exp_shared_state`), journal and job tables for
  GraphQL events, webhooks and content jobs, changes in about 40 classes listed in `inventory.md`.
- `sevenx_valkey_cache`: a Valkey implementation of the interface.
- Settings: `site.ini [SharedStateSettings]`, default single-server behaviour; no change without configuration.
- Database: tables created by `exp:upgrade` (database stage).
