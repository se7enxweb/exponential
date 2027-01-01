## 2026-12-31: A second DuckDB library no longer crashes PHP 8.5

### Fixed

- Fixed: PHP 8.5 and later crashed on Linux when a process loaded two different DuckDB libraries, for example 1.5.6 for the
  site and 2.0.1 for a data connection. The driver now looks at the loaded libraries first. It uses the loaded one for the
  same file, a link to it or an identical copy, and refuses another one with a message that names both.
  If you see this message, name one library in `[DuckDBSettings] Library`, in the data connections and in
  `DUCKDB_LIBRARY`, and restart PHP.
