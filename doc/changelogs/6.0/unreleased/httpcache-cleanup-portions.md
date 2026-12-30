## HTTP cache: the cleanup works in portions (2026-12-30)

- Updated: The cleanup of the role-aware HTTP cache (cronjob part `cache_cleanup`) looks at the file date first and removes entries older than any lifetime without opening them, so a cache of millions of files is cleaned with far fewer reads.
- Added: `httpcache.ini` `[HttpCacheCleanupSettings]` `MaxFilesPerRun`, `MaxRunTime` (1800 seconds) and `MaxLoad`: a run that reaches a limit stops between two entries and the next run continues there; the cronjob prints how many files it looked at and whether it is complete.
- Updated: The cleanup also removes temporary files left at the top of the cache directory and refresh marks of pages that are gone.
