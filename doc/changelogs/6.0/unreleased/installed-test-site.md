## 2026-12-29: Tests run on an installation made for them again, and a job fails when more tests are skipped than before

### Fixed

- Fixed: A test run can hand over the database file of an installation made for tests (SQLite, and eZDFS on SQLite) with
  `EXP_TEST_DB_FILE` and `EXP_TEST_DFS_FILE`. Since the test run opens only databases it was given, the tests that work
  on the content of an installed site were skipped there. The file itself needs a test name; a file of a site without
  one stays refused, also when it is handed over.
- Fixed: The SQL Server tests run on LocalDB (Windows). All 129 were skipped there, because LocalDB takes no encrypted
  connection.

### Added

- Added: The PHPUnit, database and Windows jobs count their skipped tests by reason and fail when there are more than
  the known number in `.github/skipped-tests/`. Fewer print a hint.
