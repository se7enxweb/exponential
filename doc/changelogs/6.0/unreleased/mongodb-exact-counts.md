## 2027-01-01: MongoDB: decisions are made on real counts

### Fixed

- Fixed: on MongoDB, `exp:cluster:enable` counts the documents of the cluster collections. It asked the server's
  statistics before, which can be wrong, for example after a crash: documents that are not from a switch of its own could
  be overlooked. They always stop it now.
- Fixed: on MongoDB, the limit `MongoSQLFallbackMaxRows` is compared with a real count, not with the statistics.
