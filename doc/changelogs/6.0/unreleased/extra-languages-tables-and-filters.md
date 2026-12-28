## 2026-12-28: More than 62 content languages

Nothing changes on a site until `./console exp:language:extra enable` switches these languages on.

### Added

- Added: `./console exp:language:extra`, or Setup > Languages, switches content languages beyond the 62nd on and off. It shows what stands against
  it (missing tables, an extension eztags or a Platform on the same database that is too old) and which files of
  extensions and settings read the language masks themselves. While they are on, `exp:upgrade:rollback` does not go back
  to code that does not know them, unless the database goes back too.
- Added: The tables `exp_language`, `exp_content_translation`, `exp_class_translation`, `exp_state_translation` and
  `exp_urlalias`, for content languages without a bit in the language masks. In the schema of every engine, the 6.0.0 to
  6.0.15 update files and the upgrade step `6.0.15-extra-language-tables`.
- Added: `expExtraLanguage`, a language of `exp_language`; `eZContentLanguage::mask()` and `isExtra()`, also as the
  attributes `mask` and `is_extra`. Code that makes a language mask uses `mask()` and not the id.
- Added: `expContentLanguageSet`, a set of content languages of both kinds.
- Added: `expContentTranslation`, the languages of `exp_language` a version of an object has. Drafts, publishing, copies,
  the removal of translations, versions and objects, and policies limited to languages know them.
- Added: `expClassTranslation`, the names of classes in these languages, for lists the database sorts by name.
- Added: `expStateTranslation`, the names and descriptions of object states and their groups in these languages. The main
  language of a state is always one with a bit. The comparison of `exp:migration:generate` covers them.
- Added: `expExtraLanguageURLAlias`, the addresses in these languages. An address of a node in one of them has the element
  id of its other addresses, so that pages below it are found in every mix of languages; former addresses redirect, and
  custom aliases can be in these languages. Finding an address, making it unique, moving and removing it know them, and so
  do the lists of aliases, which show these after the others.
- Added: `expWorkflowEventLanguages`: the approval and multiplexer events can be limited to these languages, and to those
  from bit 31 on, which their column could not hold. A draft in a language without a bit counts as one in that language
  and not as one in the main language of its object. The languages are stored by their code in `data_text5`.
- Added: The languages page shows these languages, counts what uses them, says when only drafts, old versions, states,
  addresses or tags keep one, and can add one without one of the 62 places where they are switched on.
- Added: Packages carry content and classes in these languages. A language the other site lacks is added there, without a
  place when none is free; the import from the comparison of a package keeps and repairs these translations too.
- Updated: The translation status and coverage of the services and the API count these languages, and the column
  "translations" of the sub items list shows them.
- Updated: The import of an address map, its undo and its suggestions know the URL aliases in these languages: it never
  replaces the address of a page in one of them, and an alias it replaces comes back with the undo.
- Updated: The script that copies MySQL to MongoDB keeps each row of `exp_urlalias`, where an id is there once for each
  language.
- Updated: The language badges, the translation status of the API and the trash list on MongoDB know these languages. A
  version made for one of them does not make the other translations look older than the main language.
- Added: The two language filters know the keywords of the extension eztags: one in a language without a bit has its
  `locale` and `language_id` 0 and counts when it is published. A language that a tag has is in use and is not removed.
- Added: `eZContentObject::languageSet()` and `eZContentObjectVersion::languageSet()`. Code that asks which languages
  content has uses them and not `language_mask`.

### Changed

- Changed: `eZContentLanguage::languagesSQLFilter()` and `sqlFilter()` take what the table holds as a new last parameter.
  A query that gives its table an alias names it (`expExtraLanguageFilter::NAME`, `ATTRIBUTE`, `OBJECT`, `VERSION`).
  The SQL is the same as before unless the siteaccess has a language of `exp_language`.
- Changed: Content is always created in a language with a bit: `eZContentObject::create()` and
  `eZContentObjectVersion::create()` throw an `InvalidArgumentException` for one of `exp_language`, which content can only
  be translated into.
- Changed: `eZContentClassName::sqlFilter()` returns the new entry `selectField`, the name as a column of the result.
  Queries that select `nameField` and sort by it use `selectField` and `orderBy`.

### Fixed

- Fixed: The standard design's forms of the approval and multiplexer events sent the languages under a name nobody read, so
  that a choice there was lost.
- Fixed: A copy of a PostgreSQL database made with `ezsqldumpschema.php` and `ezsqlinsertschema.php` failed at the first
  `bigint` column: its default was read as `'0'` with the quotes and written as `DEFAULT ''0''`.
