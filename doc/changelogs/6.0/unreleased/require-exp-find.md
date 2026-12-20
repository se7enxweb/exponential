## 2026-12-20: Exponential Find is part of every installation, inactive until a site enables it

### Updated

- Updated: `composer.json` requires `se7enxweb/exp_find` `^3.0.21` (Exponential Find, the Solr search extension,
  with its Solr integration tests on PHP 7.4 and 8.0 to 8.6) instead of suggesting `se7enxweb/ezfind`; the
  suggestion is removed. `composer.json.dist` requires `se7enxweb/exp_find` `^3.0.21` in place of
  `ezsystems/ezfind-ls`. The extension is installed with every site and stays inactive until it is enabled:
  `solr.ini` keeps `Enabled=false`, and the built-in search stays the default.
- Updated: 34 help and installation pages (English and German) describe Exponential Find as installed and inactive
  until enabled, among them the search guide for CMS developers, the hosting page on search backends, getting the
  code, migrating from 4.x and from 5.x Legacy, Composer on servers, dependency management with Composer, the
  library catalog search and the store search pages.
