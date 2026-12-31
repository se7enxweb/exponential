## 2026-12-31: Columns can be changed in tables that have rows and indexes, on PostgreSQL and DuckDB

### Fixed

- Fixed: On PostgreSQL the schema handler changes a `NOT NULL` column of a table that has rows. It set `NOT NULL` before
  the rows had their values, so the server refused with "column ... contains null values". Rows without a value get the
  default.
