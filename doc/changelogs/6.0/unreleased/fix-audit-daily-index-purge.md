## 2026-12-16: The daily audit run removes index rows older than KeepDays, as documented

### Fixed

- Fixed: The audit cronjob part is documented to remove the index rows older than
  `[AuditIndexSettings] KeepDays` once a day, but `daily()` never did: only `./console exp:audit purge` called
  `expAuditIndexer::purgeOld()`, so on a busy site the index table grew without bound.
  `expAuditMaintenance::purgeIndex()` now runs from `daily()` after the pseudonymisation and is reported as
  `indexPurged`. It is skipped without the index classes or tables, and it also runs while indexing is switched off,
  so existing rows still expire. Errors are reported and do not stop the run. The first run on a large table removes
  the old rows with one `DELETE` and may take a while. Test: AR-07 in `expAuditArchiveTest`.
