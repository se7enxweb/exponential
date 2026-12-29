## 28 December 2026: Addresses and object states in several languages on MongoDB, as on the other databases

### Fixed

- Fixed: On MongoDB the former address of a renamed page redirects to the new one. It showed the page itself, so that the
  page had two addresses. A former address stored before is corrected when its page is published the next time.
- Fixed: On MongoDB two languages can have one address: a second one with the same name no longer takes the address from the
  first, and a new name in one of them leaves the address to the other.
- Fixed: On MongoDB a custom alias shows the page when that was chosen; it always redirected. An alias can take the place of
  a former address or of a folder, as on the other databases.
- Fixed: On MongoDB an address in a language the site does not have is not found, and an address changed within a request is
  not read from memory again.
- Fixed: On MongoDB an object state and a state group with several translations are listed once, in the first language of the
  site they have.
- Fixed: On MongoDB `SELECT DISTINCT` gives each combination of the columns once, and its limit counts those; it gave every
  row. The import from the comparison of a package counted a language once per attribute.
- Fixed: On MongoDB a `UNION` within `IN ( ... )` gives its values. It gave none, so that `NOT IN` matched every row.
- Fixed: On a MongoDB server without transactions an insert or update the server refused leaves its message, as the other
  calls of the driver do.
