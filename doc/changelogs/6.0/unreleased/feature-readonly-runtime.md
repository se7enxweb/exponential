## 2026-12-16: Exponential runs from a read-only code directory

### Added

- Added: `site.ini [FileSettings] WritableDir` (environment `EXP_WRITABLE_DIR`) and `expWritableDir`: the one writable
  directory of a read-only installation; `var/` leads into it, the caches prepared by the build are copied in once,
  and a directory that cannot be made stops the request with its path. `VarDir` keeps its meaning. Off by default.
- Added: `exp:build`: autoloads, compiled INI files, templates, translations and packed assets for every siteaccess,
  optional image aliases, the seed `var-seed/` and the link of `var/` (`--writable-dir`).
- Added: `exp:readonly:check`: every path setting that would write outside the writable directory.
- Added: read-only mode in the Setup, settings and package views that write code or settings files.
- Added: `doc/eng-us/features/6.0/readonly-runtime.md`.
