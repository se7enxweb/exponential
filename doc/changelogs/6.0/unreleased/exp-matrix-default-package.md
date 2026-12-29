## 2026-12-29: A new installation brings Exponential Matrix

### Added

- Added: `composer.json` requires `se7enxweb/exp_matrix` (Exponential Matrix), a datatype and a file manager for files in
  S3 compatible storage. The extension is installed but not activated: a site that wants it adds
  `ActiveExtensions[]=exp_matrix` and the settings of its own bucket. An installation that does not activate it works as
  before.
