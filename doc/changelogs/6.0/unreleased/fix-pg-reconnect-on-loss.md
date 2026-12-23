## 2026-12-23: PostgreSQL opens a lost connection again, so a server's idle_session_timeout is safe

### Fixed

- Fixed: eZPostgreSQLDB had no way back from a connection the server ended (PostgreSQL's `idle_session_timeout`, a
  restart, `pg_terminate_backend()`): the failed statement and every later one failed, and a persistent Velocity
  worker kept the dead connection until it was restarted. A statement that fails because the connection is lost
  is now sent once more on a new connection, outside a transaction only (inside one it fails as before, nothing is
  repeated in part), with a notice in the debug output. New setting `[DatabaseSettings] ReconnectOnLoss`
  (default `enabled`).
- Fixed: a persistent worker checks its database connection at the start of every request (new reset hook
  `dbconnection`, `eZDBInterface::checkConnectionRequest()`): libpq's status and whether the server wrote to the idle
  socket, neither of which sends anything; only then `pg_ping()`, and a new connection when that fails. A healthy
  connection costs no round trip.
- Updated: the reconnect logic of expPostgreSQLWireDB is now eZPostgreSQLDB's (`reconnect()`, `sendAgain()`,
  `connectionAlive()`, one list of lost-connection errors in `eZPostgreSQLDB::isConnectionLost()`, which
  `expPostgreSQLWireProfile::isConnectionLost()` uses); the list gains `57P05` (idle-session timeout).
