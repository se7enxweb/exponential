## 2026-12-28: The base for more than 62 content languages

Nothing changes on a site: the new tables are empty, and there is no way yet to switch these languages on.

### Added

- Added: The tables `exp_language`, `exp_content_translation`, `exp_class_translation`, `exp_state_translation` and
  `exp_urlalias`, for content languages without a bit in the language masks. In the schema of every engine, the 6.0.0 to
  6.0.15 update files and the upgrade step `6.0.15-extra-language-tables`.
- Added: `expExtraLanguage`, a language of `exp_language`; `eZContentLanguage::mask()` and `isExtra()`, also as the
  attributes `mask` and `is_extra`. Code that makes a language mask uses `mask()` and not the id.
- Added: `expContentLanguageSet`, a set of content languages of both kinds.

### Changed

- Changed: `eZContentLanguage::languagesSQLFilter()` and `sqlFilter()` take what the table holds as a new last parameter.
  A query that gives its table an alias names it (`expExtraLanguageFilter::NAME`, `ATTRIBUTE`, `OBJECT`, `VERSION`).
  The SQL is the same as before unless the siteaccess has a language of `exp_language`.
