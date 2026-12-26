## 2026-12-26: a failed CREATE TABLE on MonetDB no longer blocks the retry with its sequence

### Fixed

- Fixed: on MonetDB, a `CREATE TABLE` that fails no longer leaves the sequence of its serial column behind. The schema
  handler makes that sequence just before the table, and a MonetDB sequence is an object of its own: when the table
  failed (a reserved column name, for example), the sequence stayed, and the next attempt (`exp:migration:resume`, the
  setup run again) failed with "name already in use". The driver now drops the sequences a failed `CREATE TABLE`
  would have read, and a `CREATE SEQUENCE` replaces a leftover of the same name. Both only touch a sequence that
  nothing reads and that never handed out a value; a sequence in use is never dropped. The other databases with
  sequences were checked: PostgreSQL and DuckDB create theirs with `IF NOT EXISTS`, and Oracle, Db2, Firebird and
  SAP HANA create theirs after the table. See [Columnar databases](../../eng-us/features/6.0/columnar-databases.md).
