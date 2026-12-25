## 2026-12-24: The PostgreSQL cluster backend opens a lost connection again

### Fixed

- Fixed: `eZDFSFileHandlerPostgresqlBackend` (the DFS cluster's PostgreSQL metadata backend) had no way back from a
  connection the server or a pooler in front of it ended (an overloaded or restarted server, a failover,
  `pg_terminate_backend()`). Every later statement on it failed with "no connection to the server"; in a persistent
  Exponential Velocity worker that was every request the worker served until it was restarted. A statement that fails
  because the connection is lost (SQLSTATE 08xxx, 57P01/02/03, or libpq's "no connection to the server" and "server
  closed the connection unexpectedly") is now sent once more on a new connection, outside a transaction only, with a
  warning; a `BEGIN` on a lost connection opens it again first. Inside a transaction a statement fails as before, and
  `_protect()` runs the transaction again. When the connection cannot be opened again, every further statement of
  that handler fails at once instead of waiting for its own connect timeout.
- Added: `eZDFSFileHandlerPostgresqlBackend::isConnectionLost()`.
