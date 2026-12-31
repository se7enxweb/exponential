## 2026-12-31: The cluster file handler on MySQL, SQL Server and Oracle opens a lost database connection again

### Fixed

- Fixed: The DFS cluster backends for MySQL and MariaDB, SQL Server and Oracle open a connection the server ended again
  and run the statement once more, as the PostgreSQL backend does since 6.0.15. Before, every later statement of the
  process failed. A transaction that already changed something is never continued on the new connection: it fails, and
  the next one works. When the server cannot be reached, the next attempt is made after 30 seconds, now also on
  PostgreSQL, which made only one per handler.
- Fixed: On MySQL and MariaDB, a statement that fails with an exception inside a transaction of the cluster backend ends
  the transaction. It stayed open, and later transactions counted as a part of it.

### Added

- Added: Tests with connections the server ends (MySQL, SQL Server, Oracle), and a test with Exponential Velocity and a
  PostgreSQL server that is stopped and started: no connection is shared between the workers, and each one answers again.
