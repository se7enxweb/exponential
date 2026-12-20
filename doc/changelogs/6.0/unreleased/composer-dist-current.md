## 2026-12-20: composer.json.dist is a current reference manifest of the Exponential legacy stack

### Updated

- Updated: `composer.json.dist` no longer describes the 4.x stack of another vendor (PHP `>=5.3.3`, the ezsystems
  `-ls` extensions at `~5.3`, `ezsystems/ezpublish-legacy-installer`, PHPUnit `3.7.*`). It carries the name,
  description, homepage, license and authors of `composer.json`, the same PHP range, PHP extensions and
  `se7enxweb/exponential-php-floor` ranges, and every package `composer.json` requires, each 7x package at its
  newest release. The ezsystems extensions are required under their 7x names (`ezautosave`, `ezdemo`, `ezflow`,
  `ezgmaplocation`, `ezie`, `ezmbpaex`, `ezmultiupload`, `ezodf`, `ezsi`, `ezstarrating`, `eztags`,
  `se7enxweb/exponential-legacy-installer`); where the 7x fork is deprecated its successor is required instead
  (`ezprestapi` for `ezprestapiprovider`, `expwt` for `ezwt`, `expqueue` for `ezscriptmonitor`). `require-dev`
  holds the PHPUnit range of `composer.json`.
- Updated: the English and German pages on getting the code describe `composer.json.dist` as the reference manifest
  of the whole legacy stack.
