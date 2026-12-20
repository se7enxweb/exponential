## 2026-12-20: exp_find, the Solr search, in the documentation

### Added

- Added: The extension page "exp_find: the Apache Solr search engine" (English and German): exp_find is new in
  Exponential 6.0.15, included in every default installation and not activated by default; the new package name
  `se7enxweb/exp_find`, which replaces `se7enxweb/ezfind`, `se7enxweb/ezfind-ls` and `ezsystems/ezfind-ls`; what
  release 3.0.21 brings (PHP 7.4 and 8.0 to 8.6, the eztags fields `ezf_df_tags` and `ezf_df_tag_ids`, the Solr
  integration test in CI, PHP 8.5 and 8.6 without deprecation notices); the switch
  `composer remove se7enxweb/ezfind && composer require se7enxweb/exp_find:^3.0.22`; the schema, restart and reindex
  step; enabling it on a site and the bundled Solr 4.10.1.

### Updated

- Updated: The help, guides and feature pages (English and German) call the Solr search exp_find and link the new
  page; the search backends, search for CMS developers, search with ezfind and Solr and server control pages state
  that it is part of every 6.0.15 installation and not activated by default, with the versions of release 3.0.21;
  the list of extensions of a new installation has a row for it.

## 2026-12-20: The Exponential Platform DXP lines on 7x packages in the documentation

### Added

- Added: The help page "The Exponential Platform DXP lines on 7x packages" (English and German): every line of
  `se7enxweb/exponential-platform-dxp` as released on 19 and 20 December 2026, with the version to require, the
  7x Synergy line, PHP, the skeleton and the platform core: v6.0.0.2 (DXP v3.0), v0.0.0.8 (5.x, 7x packages only),
  v4.6.33.1 (4.6, skeleton v1.0.0.6), v3.3.44.1, v2.5.32.1, and the Legacy Bridge lines v1.2.0.0 (4.6.x-LB) and
  v1.5.0.0 (6.x-LB) that Exponential Platform Legacy 4.6 and 6 are built on.

### Updated

- Updated: Distributions, the Exponential Platform line, the DXP start page and Reading the metapackage (English and
  German) name these releases and link the new page.

## 2026-12-20: Exponential Platform Nexus 6 and the Nexus lines in the documentation

### Added

- Added: The help page "Exponential Platform Nexus 6" (English and German): v6.0.0.0 on Exponential Platform DXP v3.0,
  Symfony 8 through 7x Synergy 8.2, Exponential Platform Layouts 2.0 and the Exponential 6 kernel through Legacy
  Bridge 6 on one database; what is new compared with 1.3.0.x, installing and testing; and every Nexus line as
  released on 19 and 20 December 2026 (1.3.0.15, v1.2.0.9, v1.1.0.15, 1.0.0.13, v2.5.0.11), the demo data as
  `se7enxweb/media-site-data` and the starter's branches.

### Updated

- Updated: Distributions and the Exponential Platform line (English and German): the Nexus table with the newest tag,
  framework and tested PHP of every line and a row for Nexus 6, the `master` branch, the install example and the
  starter.

## 2026-12-20: Exponential Platform Legacy 6 and the Legacy Bridge lines in the documentation

### Added

- Added: The help page "Exponential Platform Legacy 6" (English and German): v6.0.0.0 on Exponential Platform DXP
  v1.5.0.0 (DXP v3.0 with Legacy Bridge), Legacy Bridge 6.0.1 with the database translator 1.0.2, 7x Synergy 8.2 and
  Exponential Platform Layouts by default; what is new compared with 5.x, installing and testing; every Platform
  Legacy line (6.0, 5.0.3.11, 4.6.23.13, 3.3.44.17, 2.5.0.11) and every Legacy Bridge line (6.0.1, 5.0.15, 4.0.0.9,
  3.0.0.39, ibexa-legacy-bridge 4.0.1, the site legacy bundle lines).

### Updated

- Updated: Distributions and the legacy bridge page (English and German): the Platform Legacy table with the newest
  tag and tested PHP of every line and a row for 6.0, Exponential Platform Layouts on 6.0, the install command of 6.0;
  the bridge lines 3.0.0.39 and 4.0.0.9 and the 6.x line with its command names.

## 2026-12-20: Exponential Platform Layouts 2.0 and the 6.x integration in the documentation

### Updated

- Updated: The page on the layouts-core fork (English and German) names `se7enxweb/layouts-core` 2.0.0, the first
  release of the 2.0 line under the 7x name, and 1.4.15, and the packages the 6.x stack uses with it: the Ibexa
  integration, its Site API, relation list and Tags query types, and Content Browser for Ibexa, each 3.0.0.

## 2026-12-20: The platform fork releases of December 2026 in the documentation

### Added

- Added: The help page "The platform fork releases of 15 to 20 December 2026" (English and German): every release of
  the se7enxweb platform package forks and library forks of that week (230 releases), by platform generation: the
  Exponential 6 line (DXP v3.0, Nexus 6), the Ibexa 4.x and 5.x fork lines, the eZ Platform 2.5 and 3.x generations
  and the library forks.

### Updated

- Updated: The platform package map (English and German) gives the newest release of every listed package that had
  one in that week, and links the new page.

## 2026-12-20: The extension releases of December 2026 in the documentation

### Added

- Added: The page "Extension releases of 15 to 20 December 2026" (English and German): every release of an
  Exponential extension that week (30 releases) with a link to its release notes.

### Updated

- Updated: The pages of expai, explayouts_ui, explayouts_ui_api and sevenx_valkey_cache (English and German) list
  their releases of that week, and the extension index links the new page.

## 2026-12-20: exp_find 3.0.22 and the pinned install command in the documentation

### Updated

- Updated: The exp_find page (English and German) describes release 3.0.22: the spell check, facet dates,
  highlight parameters and distributed search fixes, `MaxBooleanClauses` 10240, and the upgrade note on highlights
  that Solr now escapes (drop a template's own `|wash`). Every install command of exp_find in the documentation names
  the version, `composer require se7enxweb/exp_find:^3.0.22`, because Packagist lists an old upstream tag of the
  package as its highest version.

## 2026-12-20: The platform pages name the final releases of 20 December 2026

### Updated

- Updated: The DXP, Nexus, Platform Legacy and legacy bridge pages (English and German) name the releases of 20
  December 2026: Exponential Platform DXP v2.5.32.2 (PHP 7.4 to 8.5 with no ignored platform requirement), v3.3.44.2
  and v1.4.0.0, the first release of the 5.x line with Legacy Bridge; skeleton v2.0.0.10; Nexus 1.3.0.16, v1.2.0.11,
  v1.1.0.16 (on DXP 3.3), 1.0.0.15, v2.5.0.13 and v6.0.0.1; Platform Legacy v5.0.3.12 (on DXP 1.4.0.0), v4.6.23.14,
  v3.3.44.19 and v2.5.0.13; Legacy Bridge 3.0.0.40.
