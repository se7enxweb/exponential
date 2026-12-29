## 2026-12-28: More than 62 content languages are switched on in two steps

### Changed

- Updated: `./console exp:language:extra enable`, or Setup > Languages, now takes two steps at least 6 minutes apart, by
  the clock of the database. A Platform on the same database can keep the old answer that long and would save without
  these languages. The second step says how long is left when it comes too early. This applies without a Platform too,
  because one that joined a database made by Exponential cannot be told there. The second step also needs a confirmation, `--confirm-other-software` or a box on the
  page: no other software writes to the database, or it is a version that knows languages beyond the 62nd or refuses to
  save, and its cache has been cleared. Without it the state stays `pending`.
- Updated: The form of an approval or multiplexer event leaves out a content language that was removed while the form was
  open. If none of the chosen ones is left, nothing is saved and the form names it: an event without languages applies to
  all of them.
