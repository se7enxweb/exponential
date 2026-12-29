## 2026-12-29: The file with a user's rights is always read in its current state

### Fixed

- Fixed: `eZUser` reads the file with a user's groups, roles and policies in its current state when another process has
  written it, also when OPcache checks files rarely (`opcache.revalidate_freq`) or never
  (`opcache.validate_timestamps=0`). Files written by earlier versions are generated once more on their first use. Where
  `opcache.restrict_api` keeps Exponential from telling OPcache about a new file, PHP compiles this file on each use
  until the web server is reloaded; it is not built again.
