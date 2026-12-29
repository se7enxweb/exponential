## 2026-12-29: An encrypted text or image stays when a user who may not see it saves the form

### Fixed

- Fixed: A user without `encryption/decrypt` sees an empty field, and saving it keeps the stored value. This now also
  holds for an XML text (`ezxmltext`), whose empty field is stored as an XML text without content, and for an image, where
  a site lists `ezimage` in `encryption.ini [ContentSettings] StringBackedDatatypes[]`. A value typed in replaces the
  stored one as before.
- Fixed: Showing such an image to a user who may not see it writes nothing.

### Added

- Added: `eZDataType::isEmptyStoredString()`, the empty value of a datatype. See
  [Encryption](../../../eng-us/guides/encryption/README.md#for-developers-a-datatype-or-extension).
