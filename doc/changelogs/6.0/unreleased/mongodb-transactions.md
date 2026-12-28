## 2026-12-28: MongoDB: publishing is stored as a whole or not at all

### Added

- Added: **Transactions on MongoDB, only on a replica set (one member is enough) and from MongoDB 4.4.** `begin()`,
  `commit()` and `rollback()` are real there. They did nothing before, so an interrupted publication left half saved
  content. A sharded cluster uses them too, which is not tested. A standalone server keeps storing every change at once; the setup, Setup > System information and
  `./console exp:system:info` say so. `[MongoWireSettings] Transactions` in `site.ini` switches them off. FerretDB, Amazon
  DocumentDB and Azure Cosmos DB do not use them.
- Added: How an administrator changes a standalone server into a replica set of one member: take a backup, set
  `replication.replSetName: rs0` in `mongod.conf` (with `security.authorization` also a `security.keyFile`), restart
  `mongod`, run `rs.initiate()` once in `mongosh`, then restart PHP-FPM or Velocity. The data and the settings of the site
  stay as they are (*MongoDB: limits and operations*, "Transactions").
- Added: Two editors who publish at the same time do not stop each other: a transaction that the server ends because of
  another one is made again while the documents it changes are unchanged.
- Added: `bin/mongodb/export_mysql.sh` reads the port of the MySQL server from `MYSQL_PORT`, `mysql2ndjson.py` from
  `--port` (3306 without).

### Updated

- Updated: **On a replica set or sharded cluster a refused write now ends the request.** When MongoDB refuses a write inside
  a transaction (a duplicate key), everything since `begin()` is rolled back and the error page is shown, as on MySQL.
  Before, and still on a standalone server, the driver returned `false` and the rest was stored. Test your own
  extensions before you upgrade a site on a replica set.
- Updated: A migration that fails on a replica set or sharded cluster is rolled back; the collections it made stay.
- Updated: Migration steps and the command for unique logins store an open transaction before they make an index or a
  collection on MongoDB, as MySQL does.

### Fixed

- Fixed: On MongoDB only one content object could be without a remote id. A unique index on a column that may be NULL holds
  only the rows that have a value now, as in SQL. Existing sites get it with the upgrade step
  `6.0.15-mongodb-corrections` or `bin/mongodb/create_indexes.js`.
- Fixed: `DELETE FROM` a table without a `WHERE` was logged as unhandled SQL and deleted nothing on MongoDB, so emptying the
  search index, the search log or the notification events there did nothing.
- Fixed: The import from MySQL (`bin/mongodb/`) stopped at the first price or currency rate, and stored a text such as the
  package version `1.10` as the number `1`. A text that is exactly `NULL` was left out.
- Fixed: `expMongoDB::close()` did not release the client of a connection with URI options.
