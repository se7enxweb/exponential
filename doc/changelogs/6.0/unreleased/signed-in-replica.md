## 2026-12-14: signed-in users may read the replica; MariaDB named replication connections are checked

### Added

- Added: `[DatabaseSettings] SignedInReadsReplica` (default `disabled`) and `SignedInPrimaryStickySeconds` (default
  `10`). With `SignedInReadsReplica=enabled` a signed-in user's `GET` and `HEAD` requests read the read replica on
  MySQL, MariaDB and PostgreSQL, only while the catch-up is on and the primary has a GTID or WAL position to wait for:
  every request waits until the replica has applied what the primary had committed when it started, else it reads
  the primary. A session that wrote to the database (not its session and visit bookkeeping) reads the primary for
  `SignedInPrimaryStickySeconds`, kept in the session (`expReplicaPrimaryUntil`, no cookie); statements before the
  session is loaded run on the primary. Never a `POST`, a transaction or a `SERVER_MASTER` read. Files:
  `lib/ezdb/classes/ezdbinterface.php` (`replicaRoute()`, `isSessionVisibleWrite()`),
  `lib/ezdb/classes/ezmysqlidb.php`, `lib/ezdb/classes/ezpostgresqldb.php`, `settings/site.ini`. Tested in
  `eZDBSignedInReplicaReadTest` (no database). Documented in
  [Signed-in users on the read replica](../../../eng-us/bc/6.0/signed-in-replica-reads.md).

### Updated

- Updated: the MySQL and MariaDB replica status check reads MariaDB's named replication connections
  (`SHOW ALL REPLICAS STATUS`, `SHOW ALL SLAVES STATUS` before 10.5.1) when `SHOW REPLICA STATUS` has no default row;
  `[DatabaseSettings] SlaveServerConnectionName` picks the connection (empty: every connection must be readable). Such
  a replica was taken for "not a replica" before, so it was read without its lag being checked. Without the
  `REPLICA MONITOR` privilege the request reads the primary and the debug output names the privilege. Tested in
  `eZDBSignedInReplicaReadTest` and `eZMySQLiDBReadReplicaTest`.
