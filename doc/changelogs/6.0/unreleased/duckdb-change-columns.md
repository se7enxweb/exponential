## 2026-12-31: Columns can be changed in tables that have rows and indexes, on PostgreSQL and DuckDB

### Fixed

- Fixed: On PostgreSQL the schema handler changes a `NOT NULL` column of a table that has rows. It set `NOT NULL` before
  the rows had their values, so the server refused with "column ... contains null values". Rows without a value get the
  default.
- Fixed: On DuckDB a table with an index can be changed: a `NOT NULL` column added, a column changed, a column dropped.
  DuckDB refused each of them ("Cannot alter entry ... because there are entries that depend on it"), so an upgrade or a
  migration stopped. The driver now drops the indexes of the table, runs the statement and makes the indexes again. It
  writes them down first, in the table `exp_duckdb_indexes`: after an error they are made again at once, after a killed
  process by the next upgrade step, migration step or change of a table. An index whose column or table was dropped is
  left out and named in `warning.log`. Not possible inside a transaction, which DuckDB refuses.
- Fixed: On DuckDB 1.5 the database file could not be opened any more ("Failure while replaying WAL file") when the
  process was killed right after a table with a serial id had been changed. The driver now brings the write-ahead log
  into the file and opens it, with the change and all rows. DuckDB 2.0 does not have the fault.
- Fixed: On DuckDB the schema handler changes the type of a column in place, so the column keeps its position.
