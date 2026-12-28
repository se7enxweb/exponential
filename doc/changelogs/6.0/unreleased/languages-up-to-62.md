## 2026-12-28: All 62 content languages work, also the last one

### Fixed

- Fixed: `kernel/sql/postgresql/kernel_schema.sql` had the language ids and masks as 32 bit `integer`, so an installation
  made from that file stopped at 30 languages. They are `bigint` now, as in `share/db_schema.dba` and in the files of all
  other databases. An installation made with the setup wizard or updated by the 5.2 update has `bigint` already. A test
  keeps every 64 bit column of `share/db_schema.dba` a 64 bit column in every file.
- Fixed: On an installation with 62 content languages, a query with a language put in front of the list
  (`eZContentLanguage::sqlFilter()` with `$lang`) counted that language twice. Its rank went beyond the largest number,
  and SQLite and PostgreSQL gave the name in another language, or none.
- Fixed: `eZContentLanguage::decodeLanguageMask()` and the list of URL aliases left out the 62nd language, and decoding
  the mask of content that has the 62nd and other languages gave only the default language.
