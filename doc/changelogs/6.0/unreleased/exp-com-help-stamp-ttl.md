## 2026-12-17: Help pages keep the stamp of the help subtree for a short time in a web process

### Added

- Added: `exphelp.ini [ContentSettings] StampCacheSeconds` (default 30): a web process keeps the stamp of the help
  subtree that long, so a persistent worker of Exponential Velocity reads it at most once in that time and a change to
  the help shows after 30 seconds at the latest. 0 reads it on every request. Commands always read it, an unreadable
  stamp is never kept, and `resetInstance()` forgets the kept stamps. The key is the node and path of the help root
  plus the database server and name.

### Updated

- Updated: `expHelpContentRepository::stamp()` ran two aggregates over every help object (locations with their
  objects, and their states) on every help page. On one production site crawlers walking the help called it about
  30,000 times a day: some 406,000 times per query in two weeks, about 3,700 s of database time. Test:
  `expHelpContentStampCacheTest` (DB-less).
