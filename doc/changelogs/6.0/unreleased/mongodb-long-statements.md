## 2026-12-31: MongoDB writes long statements whole

### Fixed

- Fixed: On MongoDB, an SQL INSERT of more than about 200 kB, in many rows or in one long text, and an UPDATE of more than about 900 kB were not carried out: `eZDB::query()` returned false, and only the log named the statement. Both are written whole now, whatever their length.
- Fixed: On MongoDB, an SQL UPDATE whose text holds the word "where" ("The place where we work") was refused and changed nothing.
- Fixed: On MongoDB, a SELECT of more than about 225 kB, such as one with some 25,000 ids in a list, came back as an empty list when its table has more rows than `MongoSQLFallbackMaxRows` (200,000). It is read from MongoDB itself now.

### Updated

- Updated: When the MongoDB driver cannot carry out an SQL statement, `errorMessage()` says why; it was empty before. This includes a SELECT with a join over a table with more rows than `MongoSQLFallbackMaxRows`.
- Updated: `arrayQuery()` returns false when the MongoDB server fails to read a single table; it gave an empty list or only some of the rows.
