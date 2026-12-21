## 2026-12-15: CI is green again on main after the search address change, CrateDB's LIMIT and Windows shell quoting

### Updated

- Updated: The Db2/Informix and ODBC install checks open `content/search/(text)/...`, the address
  `content/search?SearchText=...` has redirected to (303) since 14 December 2026.
- Updated: The PHP 8.6 job installs without `--ignore-platform-req=php` now that tron 0.0.0.19 allows PHP 8.6; the PHP
  8.6 upgrade note and the update guide drop that workaround.

### Fixed

- Fixed: On CrateDB (PostgreSQL wire engines) a query with an offset and no limit sent
  `LIMIT 9223372036854775807`, which CrateDB refuses because its LIMIT is an integer. The wire profiles have a new key
  `limit_max` (2147483647 for CrateDB) that such a query uses instead.
- Fixed: `expImageBorderFilterTest` expected POSIX single quotes and failed on Windows; it now expects the quoting of
  `escapeshellarg()` on the platform it runs on.
