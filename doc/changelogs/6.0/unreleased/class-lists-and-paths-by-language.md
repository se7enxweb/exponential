## 28 December 2026: Class lists and paths follow the languages of the site

### Fixed

- Fixed: The list of classes a user may create lists a class with names in several languages once. For a user who may
  create every class it came back once for each of its names.
- Fixed: A path that was already read in a request is read again when the languages of the site change within it. The
  address in the languages of before was used until the request ended.
