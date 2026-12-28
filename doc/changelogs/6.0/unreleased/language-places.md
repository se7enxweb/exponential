## 2026-12-28: A new content language no longer takes over what a removed one left behind

### Fixed

- Fixed: A content language can be removed while drafts, old versions, names, URL aliases, states or tags still have it.
  The next language added got the freed place (the bit in the language masks), and with it that content: a draft written
  in German was listed as French. `eZContentLanguage::addLanguage()` now gives a language the lowest place that no row in
  the database uses. Without leftovers it is the same place as before. When a language can be removed has not changed.
- Fixed: Two administrators who add a language at the same moment never get the same place, on any database. The one who
  comes second gets the next place, or the message to try again.
- Fixed: Removing a version never removes the whole object because the database did not answer the question how many
  versions are left.

### Added

- Added: `./console exp:language:purge-leftovers` lists what removed content languages left behind, by table; with
  `--apply` it makes a backup and removes it. When only places with leftovers are free, no language is added, and Setup > Languages, the
  translation service and the migrations say why, with the tables, the number of rows and this command. The command ends
  at the first read or write that fails and says what was done until then.
- Added: `eZContentLanguage::addLanguageError()`, the reason why the last `addLanguage()` returned false.
