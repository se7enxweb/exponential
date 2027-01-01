## 2026-12-31: Removed versions take their files with them on MongoDB

### Fixed

- Fixed: On MongoDB, removing a version left its images, files and media files, and its rows for keywords and web addresses, behind. They go with the version now, as on the other databases. What another version or object uses stays.
- Fixed: Removing a version keeps an account, a keyword, a web address, an image and an unfinished draft of a relation list when the database cannot say whether something else uses them. This holds on every database.
- Fixed: On MongoDB, a version whose fields cannot be read is not removed, so that its files are not left behind. It can be removed later.
