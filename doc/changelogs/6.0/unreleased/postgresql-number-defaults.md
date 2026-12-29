## 28 December 2026: A PostgreSQL database can be copied with the schema commands again

### Fixed

- Fixed: A copy of a PostgreSQL database made with `ezsqldumpschema.php` and `ezsqlinsertschema.php` failed at the first
  `bigint` column: its default was read as `'0'` with the quotes and written as `DEFAULT ''0''`.
- Fixed: Reading a PostgreSQL column without a default no longer gives a PHP deprecation message.
