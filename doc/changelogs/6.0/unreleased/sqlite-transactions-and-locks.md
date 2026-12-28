## 2026-12-28: SQLite: a failed commit is reported, one lock file for one database

### Fixed

- Fixed: On SQLite a `COMMIT` the database refused (a full disk, a deferred foreign key) was reported as done, and the
  connection kept its transaction and the write lock. It is rolled back, gives the lock back and is reported as a failed
  transaction. On every driver `eZDB::commit()` returns `false` when the database refused the `COMMIT`.
- Fixed: With `[DatabaseSettings] SQLiteLockDirectory`, the name of the writer lock file depended on how the path of the
  database was written, so two installations sharing a file could queue on two lock files. The name is made from the
  resolved path, on Windows without regard to the kind of slash and to capital letters.
- Fixed: A forked process that closed its copy of a SQLite connection released the writer lock of its parent.
- Fixed: A site on SQLite with its cluster tables in the same file (`exp:cluster:enable`) waited for itself when a file
  was stored inside a transaction, and the store failed. The cluster backend runs its statements in the site's
  transaction then (`expDFSSQLiteSiteConnection`).
- Fixed: A SQLite transaction waited its whole time for a lock file that cannot be locked, and for a `SELECT` of its own
  connection that was still being read. The first uses SQLite's own wait, the second fails at once and says why.
