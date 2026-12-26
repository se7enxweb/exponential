## 2026-12-26: MonetDB creates and reads Exponential Tron's tables

### Fixed

- Fixed: an installation on MonetDB creates the tables of Exponential Tron 0.0.0.25 and later. Their column `remote`
  (in `tron_audit` and `tron_journal_session`) is a reserved word in MonetDB; the schema handler now quotes it in
  `CREATE TABLE`, and the MonetDB dialect quotes it in statements on those two tables, as it already did for `day`,
  `records`, `chain`, `snapshot`, `details` and `next`. Before, the install left the tables out and the migration run
  after it failed. See [Columnar databases](../../eng-us/features/6.0/columnar-databases.md).
