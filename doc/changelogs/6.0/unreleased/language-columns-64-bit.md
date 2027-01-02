## 2027-01-01: PostgreSQL: more than 30 content languages on a database made from the older SQL files

### Added

- Added: The upgrade step `6.0.15-language-columns-64-bit` makes the language columns of a PostgreSQL database 64 bits wide.
  The SQL files of 6.0.0 to 6.0.14 made them 32 bits wide, which has room for 30 content languages; a database made by the
  installer has the wide columns. It runs only when it is named: `./console exp:upgrade --only=6.0.15-language-columns-64-bit`
  lists the tables, their rows and the lock, and with `--apply` changes them. Each table is locked while it is written.

### Fixed

- Fixed: The 31st content language on such a database is refused with a message that names this command. Before, the message
  said that another language had been added at the same time. The database check names the command next to these columns.
- Fixed: `exp:migration:status --fail-on-pending` and the dashboard no longer count an optional upgrade step that nobody
  has to run. `exp:upgrade:status --fail-on-pending` never counted it.
