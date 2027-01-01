## 2026-12-31: MongoDB says when it could not read

### Fixed

- Fixed: On MongoDB, a SELECT with a join or GROUP BY over a table with more rows than `MongoSQLFallbackMaxRows` (200,000) came back as an empty list, which reads as "there are none". `arrayQuery()` gives false now, as on the other databases, and `errorMessage()` says why.
- Fixed: The content checks offered uploaded files and media that are in use as orphan files when the database could not read the fields. A scan now lists no orphan files then and says that it is incomplete, the quarantine refuses every file, and the list of unreferenced objects stays closed.

### Updated

- Updated: Removing an object, publishing from the queue, the best seller list, the objects of a subtree and the sign-in through LDAP or a text file go on when such a read fails, as they did with the empty list.
