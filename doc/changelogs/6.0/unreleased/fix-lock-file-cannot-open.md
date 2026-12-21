## 2026-12-17: exp:upgrade names a lock file it cannot open instead of reporting another upgrade

### Fixed

- Fixed: `expMigrationLock::acquire()` returned false both when another process held the installation lock and when
  the lock file could not be opened, so a `var/<site>/upgrade.lock` left by a run as root (mode 0644) made the site
  user's `./console exp:upgrade` report "another upgrade is running" although nothing held it. The lock records why
  it could not open the file ("cannot open the lock file ... for writing, owned by ... with mode ... (this run is
  ...)"), and `exp:upgrade` and the upgrade rollback report that text. Test: `expMigrationLockOpenProblemTest`.
