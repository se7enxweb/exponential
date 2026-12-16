# Tasks

Abbreviations (`$WT_ROOT` = the local worktree root on the external disk): **WT** = worktree `$WT_ROOT/exponential-readonly`. **ROSMOKE** = the image
from `docker/` with the code mounted read-only (`-v $WT:/var/www/html:ro`), `EXP_WRITABLE_DIR=/tmp/exp`, a throwaway
database, after `exp:build`.

## 1. Writable root

- [ ] 1.1 Tests first for path resolution, then `WritableDir` / `EXP_WRITABLE_DIR` in `eZSys` and every derived directory (D1); verify unit tests for cache, log, storage copies, expiry, INI cache, template compilation and mutex paths (Scenario: Writable root missing; Scenario: Existing installation).
- [ ] 1.2 `exp:readonly:check` sharing the path list with 1.1 (D6); verify it reports an absolute `LogDir` outside the root (Scenario: Log directory outside).

## 2. Seeds and build

- [ ] 2.1 Seed lookup in `eZINI` (D2); verify unit tests with a valid seed, an outdated seed and `EZP_INI_FILEMTIME_CHECK` false.
- [ ] 2.2 Seed lookup in `hasCompiledTemplate()` (D2); verify unit tests and that a template cache clear stops seed use (Scenario: Template cache cleared after the build).
- [ ] 2.3 `exp:build` (D3); verify on the demo installation with three siteaccesses and with a broken template (Scenario: Build for all siteaccesses; Scenario: Template with a syntax error).

## 3. Read-only mode in the admin

- [ ] 3.1 `eZSys::isReadOnlyMode()` and the message in the Setup modules that write settings or code (D4); verify each module with read-only mode on and off (Scenario: Extension activation in Setup).

## 4. Logs

- [ ] 4.1 `expLogStream` with text and JSON lines, escaping, request id (D5); verify unit tests (Scenario: Error in a request; Scenario: JSON format; Scenario: Request behind a load balancer).
- [ ] 4.2 `LogOutput=file|stderr|both` in `eZLog` and `eZDebug` (D5); verify that `stderr` alone creates no log file (Scenario: Stream only).
- [ ] 4.3 Masking of configured secrets in both outputs (D5); verify a failed database connection with the password in the message (Scenario: Database error with the connection string).

## 5. Integration and documentation

- [ ] 5.1 ROSMOKE: front page, content page, admin login, image upload; assert the code directory is unchanged and no template or INI file was compiled on the first request (Scenario: Read-only container; Scenario: Cold start).
- [ ] 5.2 Feature page `doc/eng-us/features/6.0/readonly-runtime.md` and comments in `site.ini`; AGENTS.md kernel-table rows; verify the commands on the page run as written and `openspec/bin/ref --check` reports 0 errors.

## 6. Owner decisions 2026-12-15

- [ ] 6.1 `WritableDir` / `EXP_WRITABLE_DIR` (the new name); verify `VarDir` URLs and storage keys are unchanged with it set.
- [ ] 6.2 `exp:build` translations step and `--image-aliases`; verify on the demo installation.
- [ ] 6.3 stderr JSON for every eZLog file, access and audit log; verify one line per entry with the log name.
- [ ] 6.4 Throwaway copy of a real installation with the code tree read-only, S3 on MinIO and caches in Valkey.

## Workflow follow-up

- PR to `se7enxweb/exponential` naming #16915.
- Archive the change after review.
