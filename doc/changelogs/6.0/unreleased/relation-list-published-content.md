## 2026-12-28: A relation list never removes published content

### Fixed

- Fixed: a relation list (datatype `ezobjectrelationlist`) never removes published content. When a relation goes, only
  an unfinished draft that was made in the list goes with it, as before. Whether the related content is such a draft is
  read from the content itself; content that is or was published, with or without a location, and content in the trash
  keep every version. A relation that names no version changes nothing of the related content on store and publish.
  Checked on SQLite, MySQL and PostgreSQL (`tests/tests/kernel/datatypes/ezobjectrelationlist/`).
