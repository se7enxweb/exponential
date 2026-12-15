# Signed-in users on the read replica (6.0.15)

Read this page if your site uses a read replica ([Read replicas](postgresql-read-replica.md)) and you want the pages
of signed-in users (editors, members) to read from it too, not only those of anonymous visitors.

## In short

| | |
|---|---|
| What changed | New `[DatabaseSettings]` settings `SignedInReadsReplica` and `SignedInPrimaryStickySeconds`: with them a signed-in user's `GET` and `HEAD` requests read the replica, safely. MySQL and MariaDB also learn to check the status of named replication connections (`SlaveServerConnectionName`, `SHOW ALL REPLICAS STATUS`). |
| Who is affected | Nobody until `SignedInReadsReplica=enabled` is set. The default is `disabled`: signed-in users read the primary, as before. MariaDB replicas that replicate only through named connections were seen as "not a replica" by the status check before; they are now checked like any other replica. |
| What to do | Set the settings in `settings/override/site.ini.append.php`, clear the INI cache (`--clear-tag=ini`) and restart the PHP processes (PHP-FPM, Velocity). |

## The settings

```ini
[DatabaseSettings]
UseSlaveServer=enabled
SlaveServerCatchUp=enabled
SignedInReadsReplica=enabled
SignedInPrimaryStickySeconds=10
```

| Setting | Default | Meaning |
|---|---|---|
| `SignedInReadsReplica` | `disabled` | `enabled`: a signed-in user's `GET` and `HEAD` requests may read the replica (MySQL, MariaDB, PostgreSQL). |
| `SignedInPrimaryStickySeconds` | `10` | After a session wrote to the database, its requests read the primary for this many seconds. `0`: no sticky window, only the catch-up. |
| `SlaveServerConnectionName` | empty | MySQL and MariaDB: the replication connection (MariaDB `Connection_name`, MySQL `Channel_Name`) whose status decides. Empty: the default connection, or every named connection. |

## When a signed-in request reads the replica

All of these must hold; anything else reads the primary.

1. `SignedInReadsReplica=enabled` and `UseSlaveServer=enabled`.
2. `SlaveServerCatchUp` is on, and the primary has a position to wait for: a GTID position on MySQL and MariaDB
   (`@@gtid_binlog_pos`, `@@gtid_executed`), a WAL position on PostgreSQL. Every request waits until the replica has
   applied what the primary had committed when the request started (up to `SlaveServerCatchUpWait` ms on MariaDB and
   PostgreSQL), else it reads the primary. Without a position (no binary log, `gtid_mode` off) a signed-in request
   always reads the primary.
3. It is a `GET` or `HEAD` web request. Never a `POST` or any other method, never a cronjob or a script.
4. The rules of every replica read still hold: a plain `SELECT`, no open transaction, nothing written earlier in the
   request, no code that asks for the primary (`eZDBInterface::SERVER_MASTER`), the replica current by its status.
5. The session is loaded and has not written within the last `SignedInPrimaryStickySeconds` seconds. The statements
   that run before the session is loaded (the session read itself) go to the primary, and the request decides at its
   first read after that.

## Read your own writes

Two things keep an editor from seeing a page older than their own edit:

- **The catch-up**, on every request: the replica must have applied the primary's position of the start of the
  request. A publish is committed before the redirect that follows it, so the next page sees it, on any node.
- **The sticky window**: a request of a signed-in session that writes (an `INSERT`, `UPDATE`, `DELETE`, `REPLACE`,
  `TRUNCATE` or a schema change) stores a time stamp in the session (key `expReplicaPrimaryUntil`; no cookie). Until
  then, the session's requests read the primary. The writes every page view makes do not count: the session
  (`ezsession`), the last visit (`ezuservisit`), the notification and audit queues (`eznotificationevent`,
  `expaudit_event`) and temporary search tables, so a session that only browses keeps reading the replica.

## MariaDB named replication connections

A MariaDB replica set up with `CHANGE MASTER 'name' TO ...` (multi-source replication) has no default connection, so
`SHOW REPLICA STATUS` answers nothing. The status check then reads `SHOW ALL REPLICAS STATUS` (`SHOW ALL SLAVES STATUS`
before 10.5.1):

- With `SlaveServerConnectionName=name`, that connection decides: both threads running, `Seconds_Behind_Master` known
  and at most `SlaveServerMaxLag`. A name that is not there means the replica is not read; the debug output lists the
  names found.
- Without a name, every connection must be readable.
- Without the `REPLICA MONITOR` privilege (MariaDB 10.5.9 and later; `REPLICATION CLIENT` before, and on MySQL) the
  status cannot be read: the request reads the primary and the debug output names the missing privilege. Nothing
  breaks. Grant it, or set `SlaveServerStatusCheck=disabled` to trust the replica (the catch-up still runs).

```sql
GRANT REPLICA MONITOR ON *.* TO 'site_ro'@'127.0.0.1';
```

## How to check

- The replica's `Com_select` (`SHOW GLOBAL STATUS LIKE 'Com_select'` on the replica) rises while a signed-in user
  browses.
- Publish an object and open it at once: the new version shows (the sticky window and the catch-up).
- With `[DebugSettings] DebugOutput=enabled` the warnings name why a replica was not read.

## Related pages

- [Read replicas: PostgreSQL, MySQL and MariaDB, Oracle](postgresql-read-replica.md)
- [Clustering in Exponential 6.0](../../features/6.0/clustering-overview.md)
