## 2026-12-31: The live tests of the PostgreSQL driver run in the PostgreSQL jobs

### Added

- Added: The PostgreSQL jobs run the tests of the driver that need a server: one statement per call, a session the
  server ends, and the list of tables. No job ran them before, because they are in the group `database`.
