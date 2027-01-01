## 2026-12-31: The pages with keywords work on large MongoDB sites

### Fixed

- Fixed: On MongoDB, the list and the number of keywords (content/keyword, content/keyword_count) and the nodes with a value in an attribute (content/same_classattribute_node) were empty once a table had more rows than MongoSQLFallbackMaxRows (200,000). Only the rows and columns they need are read now, and the limit counts those rows.

### Added

- Added: The parameter "rows" of arrayQuery() tells the MongoDB driver which rows a statement with a join needs. The other databases do not use it.
