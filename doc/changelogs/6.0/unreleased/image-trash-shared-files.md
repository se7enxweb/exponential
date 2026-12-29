## 2026-12-29: An image keeps its file through the trash, in every version and translation

### Fixed

- Fixed: The versions and translations of an item name one image file. When the item went to the trash, came back or was
  published in another place, the file moved, and only one version learned its new address; the others, often the current
  one, had no image any more. Every version and translation that names the file now gets the new address, and its row in
  `ezimagefile`, in the same transaction. The addresses are written first and the files moved then: a statement that
  fails moves no file, and a file that cannot be moved keeps its address. No file is overwritten, and a file another item
  names is linked, not moved. This also holds for a file cluster (eZDFS).
- Fixed: An item trashed by an earlier release finds its image in the trash when it is restored, unless the file belongs
  to another item only.
- Fixed: Removing a version leaves a copy of its image for another version that names the same picture (upload name, type,
  size in pixels) and has no file.

A statement that fails later in the same request, or a transaction around it that is rolled back (the removal of a
subtree), undoes the addresses, not the moves. After a trash undone so,
trashing and restoring the item again finds the files; after a restore undone so, they stay at their ordinary
address and are not found by themselves.

### Updated

- Updated: `exp:content-check --missing-files --fix=restore` takes an image's file from the version with the same picture,
  before the published and the newest one. Without `--items` it takes it only when there is exactly one such file, and
  lists the others as `no_exact_source`. It is a dry run unless `--apply`. See
  [Missing files](../../../eng-us/guides/missing-files.md#images-that-lost-their-file-in-the-trash): run it before old
  versions of such items are removed.
