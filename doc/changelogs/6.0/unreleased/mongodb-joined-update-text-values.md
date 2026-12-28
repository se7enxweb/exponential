## 2026-12-28: The joined UPDATE on MongoDB leaves text values alone

### Fixed

- Fixed: The MongoDB driver's `UPDATE ... INNER JOIN` took a comma in a text value of `SET` as the next assignment and
  refused the statement, and removed `<alias>.` from text values of its `WHERE`.
