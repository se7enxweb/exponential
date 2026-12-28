## 2026-12-28: Text values and writes on libSQL, rqlite and D1 stay as they were sent

### Fixed

- Fixed: On libSQL, Turso, rqlite and Cloudflare D1, `MOD( a, b )`, `BIT_OR( x )` and `BIT_AND( x )` were rewritten inside
  text values too. An article with "Use MOD(a, b) here" was stored as "Use ((a) % (b)) here". Text values, quoted names
  and comments stay as they are now. Texts that were changed when they were stored are not corrected.
- Fixed: On libSQL and Turso, a write outside a transaction whose answer was lost (a timeout, HTTP 502 or 504) was sent a
  second time, although the server could have carried it out. It fails now with that reason. Statements that only read
  are still sent again, and so is a write that cannot have reached the server.
- Fixed: On libSQL and Turso, bytes that are not UTF-8 were replaced without a message. A text value with such bytes is
  sent as a blob literal and comes back unchanged. rqlite and D1 refuse the statement with the reason.
- Fixed: The SQLite driver's rewrite of `UPDATE ... INNER JOIN` changed text values that contain the alias of the table
  after a comma, and failed on some that contain brackets or SQL words.
- Fixed: The SQL fallback of the MongoDB driver rewrote text values in conditions ("IF (", "binary ..."), so that rows with
  such a text were not found.
