## January 2, 2027: a test finds new database columns that no upgrade step adds

### Added

- Added: The test `expUpgradeSchemaColumnsTest` compares `share/db_schema.dba` with the tables and columns of 6.0.0. It
  fails when a table that existed in 6.0.0 has a new column that no step of `exp:upgrade:database` adds, and names the
  column. Without a step, only new installations would get it. Nothing is missing today. The test needs no database.
