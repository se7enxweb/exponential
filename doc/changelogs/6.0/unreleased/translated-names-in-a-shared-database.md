## 2 January 2027: Content types on a database shared with Exponential Platform 5 and 6

### Fixed

- Fixed: A content type that is stored or copied keeps its version, and the fields of a copy belong to the copy, where
  the database is shared with Exponential Platform 5 or 6. These lines have other names for some columns
  (`version` is `status`, `contentclass_id` is `content_type_id`), and since 1 January 2027 these were taken for columns
  Exponential does not know: their old values were written back. The connection is asked now which names it translates.
  A database with the names of Exponential was not affected, and columns of other systems are kept as before.
