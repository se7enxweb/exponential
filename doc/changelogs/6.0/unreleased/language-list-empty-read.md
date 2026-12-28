## 2026-12-28: An empty language list is not cached

### Fixed

- Fixed: A request that could not read the content languages (the database not ready yet, or a short failure) stored
  an empty list in the language cache file. From then on pages answered "not available" for content that is not
  always available, until the cache was cleared. An empty list is not stored any more, and one stored earlier is
  read again from the database.
