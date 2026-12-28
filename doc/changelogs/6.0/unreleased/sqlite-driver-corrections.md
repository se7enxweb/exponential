## 2026-12-28: SQLite: whole backups before an upgrade, and reads that fail part way are failures

### Fixed

- Fixed: The backup before an upgrade reported a SQLite copy as good when `VACUUM INTO` had failed and left a part of the
  file, and its fallback copied the file without the transactions still in `-wal`. The fallback uses SQLite's backup
  function and checks the copy; if that fails too, the backup fails and says why.
- Fixed: A `SELECT` on SQLite that failed after its first rows returned those rows as the whole result, which the query
  cache could keep. It is a failed query now.
- Fixed: An encrypted SQLite database that another process had locked was reported as opened with a wrong key. The driver
  waits as for any statement, then says that the database is busy.
- Fixed: `eZSQLite3DB::removeDatabase()` left `PRAGMA foreign_keys` switched on. It leaves the setting as it was.
- Fixed: `SQLitePragmas[]=journal_mode=...` took the database out of WAL mode and back at every connection. The driver
  always works in WAL mode, so the entry is skipped.
