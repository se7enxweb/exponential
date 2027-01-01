## 2026-12-31: The setup names a failed connection to PostgreSQL

### Fixed

- Fixed: When the connection to PostgreSQL failed without an exception, for example because PHP does not have the
  extension `pgsql`, the setup said that the function `digest` was missing in the database. It now checks the
  connection first and says that it could not connect.
