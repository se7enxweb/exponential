## 2026-12-31: A content class that could not be read from the database is not taken for a missing one

### Fixed

- Fixed: When the database does not answer, `eZContentClass::fetch()`, `fetchByRemoteID()`, `fetchByIdentifier()` and
  `exists()` stop with an `eZDBException` that says so. Before, they ended with "count(): Argument #1 ($value) must be
  of type Countable|array, null given". A class that is not there is answered as before.
