## 2026-12-29: The combined cluster file handler closes its connections before a process forks

### Fixed

- Fixed: `expDispatchClusterFileHandler` has a `disconnect()`, which closes the connections of both of its handlers. The
  Velocity warm-up and the asynchronous publisher passed over it, so all forked processes shared one connection to
  the cluster database, and once it was closed, uncached pages failed until a restart.
- Fixed: `eZClusterFileHandler::preFork()` disconnects every handler with a `disconnect()`, not only the database based
  ones.
- Fixed: The warm-up also closes Redis and Valkey connections kept in an array, and connections to a Valkey cluster.

### Added

- Added: `eZClusterFileHandler::openConnections()` names the configured handlers that still hold a connection. The
  warm-up writes each of them to the server's log, together with a handler that failed to disconnect.
