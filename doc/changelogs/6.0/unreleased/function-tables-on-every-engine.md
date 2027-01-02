## 2027-01-01: Passkeys, API keys and security activity work on SQL Server and DuckDB
### Fixed
- Fixed: Passkeys, API keys, the security activity of accounts, saved bookmark views, the record of transfers and the help in the content find their tables on SQL Server and DuckDB. They were off there, and the upgrade could not create the tables. An engine without a known catalog is asked with a SELECT that returns no rows.
- Fixed: A worker of Exponential Velocity sees such a table as soon as an upgrade has created it.
- Fixed: Removing an account removes its API keys on SQL Server and DuckDB, too.
- Fixed: Searches with an underscore, a percent sign or a backslash (the files of an image, the filter and the search of the audit) find the right rows on every engine.
- Fixed: The translation step of a workflow asks the catalog of the engine for the log of drafts. It sent SHOW TABLES, which only MySQL and MariaDB understand.
### Added
- Added: Setup, Upgrade check names passkeys, API keys and security activity when they are switched on and their table is missing.
