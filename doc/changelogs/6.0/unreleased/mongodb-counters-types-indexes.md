## 2026-12-28: MongoDB: ids, texts that look like numbers, and addresses in a second language

### Fixed

- Fixed: On an imported MongoDB database the counters of keywords and preferences started at 1, so a new keyword or
  preference took an id in use. They start after the highest id, as every other counter. A statement and the native code
  share one counter per table, and data that is loaded later raises it.
- Fixed: The installer stored every text that looks like a number as a number: an object named "2024" or a user with the
  login "12345" was not found, and "007" lost its zeros. The declared type of the column decides now, also when an SQL
  condition compares a text column with such a text. Loading install data into an existing document keeps the fields it
  does not know.
- Fixed: `bin/mongodb/create_indexes.js` made `ezurlalias_ml.id` unique, so an object could not have an address in a
  second language, and it indexed the collection `ezcontentlanguage`, which does not exist, instead of
  `ezcontent_language`. The script corrects the index, leaves existing indexes alone, and also runs through on a database
  that the installer made, where it used to stop at its first index.
- Fixed: `bin/mongodb/mysql2ndjson.py` used the id alone as the document's key. `ezcontentobject_attribute`,
  `ezcontentclass` and other tables that are keyed by id and version lost all but one version in the import, and
  `ezurlalias_ml` all but one language. The whole primary key is used now.
- Fixed: An SQL INSERT without an id into an imported collection stored a document without one.

### Added

- Added: The upgrade step `6.0.15-mongodb-corrections` (MongoDB only) corrects the index, the counters and the texts of
  existing sites. `./console exp:upgrade` shows what it would change.
