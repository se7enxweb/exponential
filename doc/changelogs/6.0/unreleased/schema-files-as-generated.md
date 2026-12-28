## 28 December 2026: The schema files of ASE, Firebird, SAP HANA and SQL Server have all tables again

### Fixed

- Fixed: `kernel/sql/{ase,firebird,hana,sqlserver}/kernel_schema.sql` lacked the tables `expusernotif`,
  `expusernotif_delivery`, `exp_webhook_endpoint` and `ezcontentobject_lock` of `share/db_schema.dba`. A database made
  from one of these files had no notifications, no webhook endpoints and no content locks.

### Added

- Added: A test compares every generated schema file with `share/db_schema.dba`, so that none falls behind again.
