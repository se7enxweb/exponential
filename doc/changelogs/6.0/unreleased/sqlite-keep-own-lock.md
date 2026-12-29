## 2026-12-28: An installation on SQLite no longer reports a malformed database after the migrations

### Fixed

- Fixed: The setup looked at the first bytes of the SQLite files while it was connected to one of them. On Linux, macOS and
  the BSDs that ends the locks of the whole process on the file. The migrations, which run in a process of their own, then
  deleted the write-ahead log the setup still used, and the setup's next queries failed with "database disk image is
  malformed". The database itself was not damaged. A file that is in use is now recognized without opening it
  (`eZSQLite3DB::isDatabaseFile()`), in the list of databases, in the setup's check of the file name and in the comparison
  with a saved database (`exp:migration:diff`).
