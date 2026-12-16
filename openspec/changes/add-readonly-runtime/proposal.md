# Proposal: Run Exponential from a read-only code directory

Redmine: #16915 (https://pm.team.in-mv.com/issues/16915). Meant for **upstream** (se7enxweb). Written for any
Exponential installation. Part of the AWS Lambda series: `add-dfs-s3-backend`, `add-valkey-cache-serverless`,
`add-readonly-runtime`, `add-aws-lambda-deployment`.

## Owner decisions (2026-12-15)

These decisions override the text below where they differ.

- **A new setting `WritableDir`** names the writable root (environment variable `EXP_WRITABLE_DIR`). `VarDir`
  keeps its meaning (relative to the installation, used for public URLs and storage keys). The name `WritableDir`
  of D1 is replaced by `WritableDir` throughout.
- **`exp:build` builds:** autoloads, the INI cache of every siteaccess, compiled templates of every design,
  packed JavaScript and CSS to the file storage (DFS, bucket or CDN), translations (the translation cache), and,
  optionally (`--image-aliases`), pre-generated image aliases.
- **Read-only mode** covers every Setup function that writes files (extension activation, INI editing, package
  import, system upgrade, RAD/code generation, cache tools that write to the code tree, translation import).
- **Log output on standard error as JSON** covers errors and warnings, every eZLog file (storage, cluster,
  cronjob, mail, workflow ...), the access and audit logs, and debug output when debug output is enabled.
- Ships in 6.0.15, off by default; built after the S3 and Valkey changes.


Exponential writes below its installation directory at runtime: `var/` for caches, local copies, logs and locks,
`var/cache/ini` for compiled INI files, the template compilation directory, and the logs. `site.ini` says an
absolute `VarDir` is not supported. Function platforms (AWS Lambda), hardened containers and immutable images
mount the code read-only and give one writable directory (on Lambda `/tmp`). Today Exponential cannot run there
without symlink tricks, and every new instance compiles all templates and INI files again.

## What Changes

- One setting (or environment variable) names the writable root. Every runtime write of the kernel goes below it;
  the code directory is never written to.
- A build command prepares an installation for read-only use: autoloads, compiled INI files and compiled templates
  for every siteaccess into a seed directory inside the code, and packed JavaScript and CSS to the file storage.
- At runtime, compiled templates and INI files are taken from the seed directory while they are valid, and are
  compiled into the writable root otherwise.
- Logs can be written to standard error, one line per entry, as text or JSON, instead of or in addition to files.
- A check reports every place where the installation would write outside the writable root.

## Capabilities

### New Capabilities

- `readonly-runtime`: the writable root, the seed directory, the build command and the check.
- `log-stream-output`: log entries on standard error, their format, and the selection per installation.

### Modified Capabilities

None.

## Out of scope

- Files and caches on shared storage: `add-dfs-s3-backend`, `add-valkey-cache-serverless`.
- Admin functions that change code or settings files at runtime (extension activation in Setup, INI editing,
  package import): they report that they are unavailable in read-only mode; making them write elsewhere is a
  follow-up.
- Runtime and deployment on AWS Lambda: `add-aws-lambda-deployment`.

## Impact

- Kernel: `eZSys` (writable root), `eZINI` (seed lookup), `eZTemplateCompiler`/`eZPHPCreator` (seed lookup),
  `eZLog` and `eZDebug` (stream output), Setup modules that write files (read-only message). Each a surgical change
  with a comment and a row in the kernel table of AGENTS.md.
- New CLI commands `exp:build` and `exp:readonly:check`; settings in `site.ini`.
- Tests: unit tests, and a smoke test that runs the front page and the admin login in a container with the code
  mounted read-only.
- No database change. Without the new settings behaviour is unchanged.
