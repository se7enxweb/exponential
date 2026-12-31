## 2026-12-31: All sequences are set in a PostgreSQL database made from the SQL files

### Fixed

- Fixed: `kernel/sql/postgresql/setval.sql` sets the sequences of all tables. 14 were missing, five of them of tables
  with rows in the clean data: `ezcobj_state`, `ezcobj_state_group`, `ezisbn_group`, `ezisbn_group_range` and
  `ezisbn_registrant_range`. In a database made from the SQL files, the first new object state failed with a duplicate
  key. If you made your database this way, run the file once more. The setup wizard and the kickstarter set the
  sequences on their own and were not affected.
- Fixed: `kernel/sql/postgresql/sequence.sql.template` names all sequences too.
