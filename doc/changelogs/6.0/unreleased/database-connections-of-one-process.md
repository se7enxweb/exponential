## 2026-12-29: A new database connection has nothing of a closed one

### Fixed

- Fixed: On SQL Server with connection pooling switched on (ODBC on Linux and Unix, or the driver's own pool on
  Windows), every request starts with a clean connection. A transaction left open is rolled back, and the language, the
  database, the row limit and the lock settings are the ones of the installation. Before, saved data could be lost
  although saving had reported success.
- Fixed: Processes started from one parent, such as the workers of Exponential Velocity, no longer share one connection
  to SQL Server. This also holds for the cluster file handler on SQL Server.
- Fixed: The warm-up of Exponential Velocity opens no persistent connection to MySQL, PostgreSQL or Oracle, because all
  workers would then use the same one. The workers themselves use persistent connections as set.

### Updated

- Updated: On SQL Server the program name of a connection now ends with the process number, for example
  `Exponential 4711` in place of `Exponential`. Monitoring that compares the name exactly has to look for names that
  begin with `Exponential`.
