## 2026-12-28: Every object of a package gets its references resolved

### Fixed

- Fixed: The package handler for content objects called `postUnserialize()` for no object when the first file of the
  package was not named `object-<remote id>.xml`, and left out each other object whose file has another name. Embedded
  objects and links in rich text then kept the remote id of their target instead of its id, 22 texts in the multisite
  demo content. The handler now goes through the objects it installed, by the remote ids they carry. An installation
  that stops at an object to ask what to do, and goes on, covers the objects of all its steps.
- Fixed: When an object of a package exists already, the installation asks again what to do with it: replace, skip,
  keep and create a new one, or update. The question had been replaced by the general message "Failed to install content
  object", without actions, so the installation could not go on.
