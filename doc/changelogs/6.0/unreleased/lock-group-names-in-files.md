## 2027-01-01: Request rules and migrations find the lock group under either of its names

### Fixed

- Fixed: a request rule or a migration written for the lock group `ez_lock` also works in a database where the group is
  called `ibexa_lock`, and the other way round. A role limit of a migration gets the name the group has in the database.
  A migration made from a saved state no longer removes and adds the lock group when only its name differs. A migration
  never makes a second lock group.
