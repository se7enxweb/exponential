## 2027-01-01: The SQL of the database check keeps keys and indexes

### Fixed

- Fixed: On PostgreSQL the database check (Setup, Upgrade check) proposed to replace a changed column by a new one and to
  drop the old one. Together with the old column PostgreSQL dropped its primary key and its indexes. A changed column is
  now changed in place (`ALTER COLUMN ... TYPE`), and only what differs is written. A text that is too long for the
  new length ends in an error instead of being cut. Where another column is computed from it, PostgreSQL does not
  change the type: the check then writes a sentence instead of a statement.
- Fixed: The database check no longer proposes to drop or replace a column or an index the schema files cannot describe:
  computed columns, full-text, spatial and GIN indexes, indexes on an expression or on a part of the rows. On MySQL and
  MariaDB it proposed to drop the full-text index of the audit log. Such a difference is still listed, with a sentence.
- Fixed: On MySQL and MariaDB the statement for a changed column names the column's own collation and comment. They
  were lost before, and a unique index could then refuse two values that differ only in upper and lower case.
- Fixed: On PostgreSQL, MySQL and MariaDB the check replaces an index in one statement. Before, the old index was
  dropped first, and it was gone when the new one could not be made, for example because two users have the same login.
- Fixed: The downloaded SQL and the block with all statements say to make a backup first.

Guide: `doc/eng-us/guides/upgrade-check.md`. Tests: `eZDbSchemaGenerationTest`, `expUpgradeCheckReportsTest`,
`eZPostgreSQLDBChangeColumnLiveTest`.
