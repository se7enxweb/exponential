## 2026-12-31: MongoDB says when it could not read

### Fixed

- Fixed: On MongoDB, a SELECT with a join or GROUP BY over a table with more rows than `MongoSQLFallbackMaxRows` (200,000) came back as an empty list, which reads as "there are none". `arrayQuery()` gives false now, as on the other databases, and `errorMessage()` says why.
- Fixed: The content checks offered uploaded files and media that are in use as orphan files when the database could not read the fields. A scan now lists no orphan files then and says that it is incomplete, the quarantine refuses every file, and the list of unreferenced objects stays closed.
- Fixed: Code that removes or moves something because nothing else uses it took a failed read for "nothing uses it". An image, a file or a media file now stays when the database cannot say whether another field names it, the cleanups of baskets, product collections and keywords remove nothing, and a VAT type, a class with user accounts and the last administrator account are not removed.
- Fixed: Assigning a section only to the part of a subtree with the old section stops when the other branches cannot be read, instead of changing them too.
- Fixed: The section, content edit and VAT type pages say that the database could not be read instead of ending in an error page; nothing is changed then. The API answers 503.
- Fixed: Signing in through LDAP or a text file no longer takes an account out of its user groups when the groups cannot be read. A new account is not made then, because its group is not known; the next sign-in makes it.
- Fixed: Signing in through LDAP or a text file finds the user groups on MongoDB installations of any size. The look-up joined two tables, which is refused above `MongoSQLFallbackMaxRows` (200,000) rows.

### Updated

- Updated: `exp:content-check --storage` ends with exit code 2 when the scan could not read every reference.
- Updated: Removing an object, publishing from the queue, the best seller list and the objects of a subtree go on when such a read fails, as they did with the empty list.
