# Design: Run Exponential from a read-only code directory

## Context

See proposal.md - Why. Relevant kernel facts:

- `site.ini [FileSettings] VarDir` is relative to the installation root; an absolute value is marked unsupported.
  `CacheVarDir`, `LogVarDir`, `ExpiryDir` and `CacheDir` exist for moving parts of it.
- Compiled INI files go to `eZINI::CONFIG_CACHE_DIR` (`var/cache/ini/`), overridable through
  `$GLOBALS['eZINI_CONFIG_CACHE_DIR']`; `EZP_INI_FILEMTIME_CHECK` switches the source mtime check off. With
  `sevenx_valkey_cache` active, compiled INI arrays come from Valkey instead.
- Compiled templates are written locally by `eZPHPCreator` into `eZTemplateCompiler::compilationDirectory()`
  (not through the cluster); `hasCompiledTemplate()` uses `eZPHPCreator::canRestore( $timestamp )`, where the
  timestamp includes the global template expiry.
- `eZLog::write()` and `eZDebug` write files below `var/log` or the site's log directory.
- Autoload arrays are generated into `var/autoload` by `bin/php/ezpgenerateautoloads.php`.

## Goals / Non-Goals

Goals: one writable root; seeds for cold starts; logs on stderr; a check. Non-goals: shared storage and caches
(other changes); writable admin functions for settings and packages.

## Architecture rules touched

- **Kernel changes surgical:** each touched kernel file gets a minimal change with a comment (#16915) and a row in the
  kernel table of AGENTS.md; defaults keep today's behaviour.
- **INI precedence:** new keys in `site.ini`; the writable root can also come from the environment (D1), because
  the platform decides it, not the code.
- **CLI scripts:** `exp:build` and `exp:readonly:check` follow the startup sequence and name the siteaccesses they
  processed.
- **Upstream changes name no installation detail.**

## Decisions

### D1 Writable root

New `site.ini [FileSettings] WritableDir` (absolute path; empty = off), overridden by the environment variable
`EXP_WRITABLE_DIR` (owner decision 2026-12-15: a new setting, `VarDir` keeps its semantics). When set, `eZSys::varDirectory()` and every derived directory (cache, log, storage local
copies, expiry, INI cache, template compilation, mutex and lock files) resolve below it, keeping their relative
layout (`<WritableDir>/var/<site>/cache/...`). Public caches are not served from it; they live on the file storage
(`add-valkey-cache-serverless` D4). The directory is created on first use; failure stops the request with the path
in the message (Scenario: Writable root missing). Alternative: allow an absolute `VarDir`. Rejected: `VarDir` is also
used to build public URLs and storage keys; changing its meaning breaks stored paths.

### D2 Seed directory

New `site.ini [FileSettings] SeedDir` (relative to the installation root, default `var/seed`), written only by
`exp:build`. It holds `ini/` (compiled INI files), `template/compiled/` and a `build.php` with the build time.

- **INI:** on a cache miss in the writable INI cache directory, `eZINI` looks for the same file name in
  `SeedDir/ini/` and uses it when the source files are not newer (or without that check when
  `EZP_INI_FILEMTIME_CHECK` is false). With Valkey INI caching the seed is used to fill Valkey on its first miss.
- **Templates:** `hasCompiledTemplate()` tries the writable compilation directory first, then `SeedDir`, with the
  same `canRestore( $timestamp )` rule. A template cache clear after the build raises the timestamp above the seed's
  build time, so seeds stop being used (Scenario: Template cache cleared after the build).

Alternative: copy the seeds into the writable root at start. Rejected: costs cold-start time on every instance.

### D3 Build command

`exp:build` (`bin/php/expbuild.php`, code in `kernel/private/classes/commands/`): `--siteaccess=<list>` (default:
all in `[SiteAccessSettings] AvailableSiteAccessList`), runs autoload generation, compiles INI files for each
siteaccess into `SeedDir/ini`, compiles all templates of the active designs into `SeedDir/template/compiled` (as
`bin/php/eztc.php` does), and packs the JavaScript and CSS of the configured packers to the file storage. Writes a
summary and exits non-zero on the first error with the file name.

### D3a What `exp:build` builds (owner decision 2026-12-15)

Steps, each with PASS/FAIL and its time: autoloads (kernel and extensions), the INI cache of every siteaccess,
compiled templates of every design of every siteaccess, the translation cache, packed JavaScript and CSS written
through the cluster file handler (so they land on the DFS, the bucket, and are served by the CDN through
`applyServerUri()`), and with `--image-aliases[=<list>]` the image aliases of every stored image. `--only=<steps>`
and `--skip=<steps>` select steps.

### D4 Read-only mode for admin functions

`WritableDir` set means read-only mode. Setup modules that write settings or code (extension activation, INI
editor, package import, system upgrade) check `eZSys::isReadOnlyMode()` and show a message instead of the form. The
check uses one new template message, not per-module text.

### D5 Log output

New `site.ini [DebugSettings] LogOutput=file|stderr|both` (default `file`) and `LogFormat=text|json` (default `json`
for stderr). `eZLog::write()` and `eZDebug`'s file writer pass through one new writer `expLogStream`, which builds
one line: line breaks escaped, fields time (ISO 8601 UTC), level, log name, message, siteaccess, request id. The
request id comes from `X-Request-Id`, else `X-Amzn-Trace-Id`, else a random id per request (`eZExecution::requestKey()`
where available). Masking (spec: No configured secrets in log output) replaces the values of known secret settings
(`site.ini [DatabaseSettings] Password`, cluster `DBPassword`, object storage and Valkey passwords) before writing, in
both outputs. Alternative: Monolog. Rejected for the kernel: one more dependency for a line formatter.

### D5a Which logs go to standard error (owner decision 2026-12-15)

Everything the installation logs: `eZDebug` errors, warnings and notices (and debug output when it is enabled),
every `eZLog::write()` file (storage, cluster, cronjob, mail, workflow and the rest by their log name), the access
log of the request, and the audit log (`eZAudit`). Each JSON line names its log in the field `log`.

### D6 Read-only check

`exp:readonly:check` resolves every path setting the kernel writes to (the list is kept next to D1 in one method,
so the check and the resolution cannot drift) for each siteaccess and reports each one outside `WritableDir`.

### D7 Tests

Unit tests for path resolution (D1), seed lookup with valid and outdated seeds (D2), log line format, escaping,
masking and request id (D5). Smoke test: the Docker image from `docker/` with the code mounted read-only and
`EXP_WRITABLE_DIR=/tmp/exp`, after `exp:build`; requests the front page, a content page, the admin login and an
image upload, then asserts that the writable root contains the expected tree and the code directory is unchanged
(`find -newer` on a marker file).

## Risks / Trade-offs

- [A write path missed by D1] → the read-only smoke test fails on it; the check (D6) lists the settings.
- [Extensions that write into their own directory] → not fixable in the kernel; the smoke test runs with the
  extensions of the default installation, others are listed when found.
- [Seeds and code out of sync] → seeds are built in the same image build as the code; the build time in `build.php`
  is logged at the first request of an instance.

## Migration Plan

Opt-in. Set `WritableDir`/`EXP_WRITABLE_DIR`, run `exp:build` in the image build, run `exp:readonly:check`.
Rollback: unset the setting.
