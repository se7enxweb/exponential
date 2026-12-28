## 2026-12-28: MongoDB: publishing is stored as a whole or not at all

### Added

- Added: On a MongoDB replica set (one of a single member is enough) or a sharded cluster, MongoDB 4.4 or later, `begin()`,
  `commit()` and `rollback()` are real transactions. They did nothing before, so an interrupted publication left half saved
  content. A standalone server keeps storing every change at once; the setup, Setup > System information and
  `./console exp:system:info` say so. `[MongoWireSettings] Transactions` in `site.ini` switches them off. FerretDB, Amazon
  DocumentDB and Azure Cosmos DB do not use them.
- Added: Two editors who publish at the same time do not stop each other: a transaction that the server ends because of
  another one is made again while the documents it changes are unchanged.

### Updated

- Updated: Inside such a transaction, a write that MongoDB refuses (a duplicate key) rolls everything back and ends the
  request, as on MySQL. It only returned `false` before.
- Updated: Migration steps and the command for unique logins store an open transaction before they make an index or a
  collection on MongoDB, as MySQL does.

### Fixed

- Fixed: `expMongoDB::close()` did not release the client of a connection with URI options.
