## 2027-01-01: The default value of a text line takes up to 255 characters

### Fixed

- Fixed: The default value of a text line takes up to 255 characters. The column
  `ezcontentclass_attribute.data_text1` had 50, and a longer value ended in a database error, in an Exponential
  Platform on the same database as well. New databases have 255 on every database system. The update files for MySQL,
  MariaDB and PostgreSQL (`dbupdate-6.0.0-6.0.15.sql`) widen existing ones and keep every value; the statement can be run
  again. On SQL Server: `ALTER TABLE ezcontentclass_attribute ALTER COLUMN data_text1 NVARCHAR(255) NULL`.
  The default name of an option and of a range option is in the same column: their forms offered 60 characters, and
  51 to 60 ended in the same error. Test: `expClassAttributeTextLengthTest`.
- Fixed: On SQLite the database check no longer lists a text column whose declared length is another one. SQLite does
  not enforce the length, a longer text is stored in full, and it cannot change the type of an existing column, so the
  line named no fault and had no cure. Only the length is left out: another type, NOT NULL or default is still
  reported. The other databases are compared as before. Test: `expSQLiteSchemaReaderTest` (SR-04).
