# Tasks

Abbreviations: **KWT** = kernel worktree; **DB** = throwaway databases (`ezpDatabaseTestCase`) for MySQL, PostgreSQL
and SQLite; **VALKEY** = a Valkey container; **3FPM** = three PHP-FPM containers behind one proxy with round-robin,
sharing database, storage and Valkey (docker compose file in `tests/`).

## 1. Shared state (KWT, extension)

- [ ] 1.1 Tests first for the interface contract (one abstract test class run against every implementation), then
  `expSharedState`, `[SharedStateSettings]` and `eZSys::isMultiNode()` (D1); verify that without the setting no new
  table is read (Scenario: Existing installation).
- [ ] 1.2 `expSharedStateDB` and table `exp_shared_state` in every schema and in `exp:upgrade` (D1a); verify the
  contract on DB, including concurrent `increment` and `setIfAbsent` from two processes.
- [ ] 1.3 `sevenxValkeySharedState` in `sevenx_valkey_cache` (D1); verify the contract on VALKEY.
- [ ] 1.4 `expSharedLock` and `expCronLockShared` (D3); verify lease, refresh, release by holder only, expiry.

## 2. Limits and secrets

- [ ] 2.1 Password grant failures, API key limit and audit dedupe, classifier thresholds, trigger nonces (D2); verify
  on 3FPM (Scenarios: Password grant on three servers; API key rate limit without APCu; Replayed signed request).
- [ ] 2.2 Order receipt secret and classifier salt (D7); verify on 3FPM (Scenario: Receipt link).

## 3. Rights and invalidation

- [ ] 3.1 GraphQL response cache generations, credentials without APCu (D4); verify on 3FPM (Scenarios: Revoked API
  key; GraphQL answer after publish).
- [ ] 3.2 HTTP cache state in the shared state, user forget stamp (D4); verify on 3FPM (Scenarios: Role change and the
  HTTP cache; HTTP cache purge without a shared directory).
- [ ] 3.3 SQL query cache table write times (D4); verify on 3FPM (Scenario: SQL query cache in shared mode).
- [ ] 3.4 Velocity marker, migration recording list, image alias keys, help ids, SSL zones (D4); placeholder route
  (D8); verify each with a two-process test.

## 4. Flags and locks

- [ ] 4.1 Cron pause flag, notification run lock, upgrade/migration lock (D2, D3); verify on 3FPM (Scenarios: Pause
  during a release; Notification run twice).

## 5. Files and records

- [ ] 5.1 Media uploads, URL import sessions, persisted queries through the cluster handler (D5); verify on 3FPM
  (Scenario: Resumable upload).
- [ ] 5.2 `exp_run` table; cronjob "run now", migration job, preload, notification history, content jobs (D6); verify
  on 3FPM (Scenarios: Content job status; Admin-started run).
- [ ] 5.3 GraphQL event journal table, webhook outbox, cursor and rotations, resume of old positions (D6); verify on
  3FPM (Scenarios: Webhook for a change on another server; Subscription resumes on another server).
- [ ] 5.4 WebDAV lock tokens, storage scan checkpoint, migration checkpoints, bounce reader status (D2); image alias
  backlog to the queue job (D6).

## 6. Configuration, static cache, guard

- [ ] 6.1 Read-only message for the configuration writers in multi-node mode (D10); verify (Scenario: Menu settings
  saved in the admin).
- [ ] 6.2 `exp:multinode:check` including the static cache rule (D9, D11).
- [ ] 6.3 Guard test and `local-state-inventory.php` from `inventory.md` (D11); verify it fails on an added writer
  (Scenario: New writer) and on a stale entry.
- [ ] 6.4 Feature page: multi-node operation (settings, check, what stays per server, build steps from the inventory,
  extension checklist); AGENTS.md kernel table rows.

## 7. Integration

- [ ] 7.1 3FPM end to end: every scenario of `multinode-shared-state` once with `expSharedStateDB` and once with
  `sevenxValkeySharedState`; record requests per second of a page view with and without the shared handler.

## Workflow follow-up

- PRs to `se7enxweb/exponential` and `se7enxweb/sevenx_valkey_cache`, each naming #16917.
- `add-aws-lambda-deployment` D6: decide whether `expCronLockDB` is replaced by `expCronLockShared` (D3).
