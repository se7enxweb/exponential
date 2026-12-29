## 2026-12-29: Removing a translation removes its files

### Fixed

- Fixed: Removing a translation of an item removes the image, file and media files that only this translation named, with
  their rows in `ezimagefile`, `ezbinaryfile` and `ezmedia`. They stayed behind before. A file that another version,
  another translation or another item names stays. The files go last, but inside the transaction: a transaction around
  it that is rolled back brings the rows back, not the files, as with the removal of a version.

### Added

- Added: `eZDataType::deleteStoredTranslation( $objectAttribute )`, called for every version of a translation that is
  removed. It does nothing by default; a datatype that stores files of its own removes them there. An account, its roles
  and related items belong to the item and are not touched.
