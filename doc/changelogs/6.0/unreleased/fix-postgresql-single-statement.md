## 2026-12-23: the PostgreSQL driver runs one statement per query

### Fixed

- Fixed: `eZPostgreSQLDB::query()` and `arrayQuery()` (and so `expPostgreSQLWireDB` and every engine of the
  PostgreSQL wire protocol) send a statement through the extended query protocol (`pg_query_params()` without
  parameters). The server parses the text as one statement and refuses a text of several (SQLSTATE 42601), so one
  call can no longer run a second statement. The second attempt after a lost connection, the read replica and
  `lastSerialID()` do the same. Transactions, `LOCK`, `SET`, DDL and dollar-quoted function bodies are single
  statements and run as before. A text without `;` that holds a placeholder such as `$1` (a `PREPARE`) still goes
  through the simple protocol.

### Added

- Added: `eZPostgreSQLDB::queryScript()` runs a script of several statements, for SQL the code itself carries (an
  upgrade or schema script). Code that sent several statements in one `query()` call on PostgreSQL must use it.
