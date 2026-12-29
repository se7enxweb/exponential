## 2026-12-28: More than 62 content languages are switched on in two steps

### Changed

- Updated: `./console exp:language:extra enable`, or Setup > Languages, now takes two steps at least 6 minutes apart, by
  the clock of the database. A Platform on the same database can keep the old answer that long and would save without
  these languages. The second step says how long is left when it comes too early. This applies without a Platform too,
  because one that joined a database made by Exponential cannot be told there.
