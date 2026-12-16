## 2026-12-16: Cronjob parts run as single invocations for a scheduler, or through expqueue

### Added

- Added: `runcronjobs.php <part> --time-budget=<seconds>`: a lock of the part shared by every instance
  (`exp_cron_lock`, `expCronLock`, `expCronLockDB`), a time budget the queue scripts `indexcontent.php` and
  `workflow.php` stop at, a cursor for resumable scripts, and exit codes 0 done, 3 work remains, 4 already running,
  1 failed. Without the option a crontab run is unchanged.
- Added: `cronjob.ini [CronjobSettings] LockHandler=mutex|database` and `Runner=single|expqueue`; the expqueue job
  type `cronjob_part` (`expCronPartQueueHandler`).
- Added: `doc/eng-us/features/6.0/cronjob-single-run.md`.
