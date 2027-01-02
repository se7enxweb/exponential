## 2027-01-01: The first cache clear of a new Platform project is quiet

### Fixed

- Fixed: the first `cache:clear` of a new Platform project no longer prints a message about a missing database. As long as
  there is no installation, the clear is noted without asking for the signed-in user. Every other event names the user as
  before.
