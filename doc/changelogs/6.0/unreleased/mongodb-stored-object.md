## 2027-01-01: A stored object is written once on MongoDB

### Fixed

- Fixed: on MongoDB an object still counted as changed after it was stored, and the next `sync()` wrote it again. It is
  written once now, as on the other databases. In a database shared with a system that links keywords to single versions, a new version
  or a copied translation keeps the keywords of the version it is made from.
