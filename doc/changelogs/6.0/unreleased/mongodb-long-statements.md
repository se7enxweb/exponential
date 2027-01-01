## 2026-12-31: MongoDB writes long statements whole

### Fixed

- Fixed: On MongoDB, an SQL INSERT of more than about 200 kB, in many rows or in one long text, and an UPDATE of more than about 900 kB were not carried out: `eZDB::query()` returned false, and only the log named the statement. Both are written whole now, whatever their length.
- Fixed: On MongoDB, an SQL UPDATE whose text holds the word "where" ("The place where we work") was refused and changed nothing.

### Updated

- Updated: When the MongoDB driver cannot carry out an SQL statement, `errorMessage()` says why; it was empty before.
