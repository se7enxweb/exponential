## 2027-01-01: The database check lists only real differences on MySQL and PostgreSQL

### Fixed

- Fixed: On MySQL, MariaDB and PostgreSQL the database check (Setup, Upgrade check) listed tables that are as they should
  be: 13 long text columns whose missing default is written in two ways, on MySQL 8 the `bigint` columns, because it no
  longer reports their width, and the full-text index of the audit log, which Exponential makes itself. They are no
  longer listed. Every other difference in the same columns still is: another default, NULL or NOT NULL, another type,
  another full-text index.

Guide: `doc/eng-us/guides/upgrade-check.md`. Tests: `eZDbSchemaGenerationTest`, `expUpgradeCheckReportsTest`.
