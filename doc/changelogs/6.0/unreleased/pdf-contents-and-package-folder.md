## 2026-12-29: A converted package leaves nothing behind outside the installation, and the contents of a PDF have their dots

### Fixed

- Fixed: Converting a stored package to the JSON format removes the old package folder also when the storage directory
  lies outside the installation. It stayed next to the package as `<package>.converting-<id>`. A folder that is still
  there from an earlier conversion can be deleted, the package itself is complete. A link inside the old folder is
  removed without touching what it points to. An old folder that cannot be removed is named in the report (`left`) and
  in the debug output; the converted package is in use all the same.
- Fixed: The table of contents of a PDF is written with its dots when the document has no page numbers (it stopped with
  an error on PHP 8), and in font sizes below 10, where the size and the page number were taken for one number.
- Fixed: Calling `eZPDFTable::ezText()` more than once for a document writes each text once. Every call wrote the texts
  and the contents entries of the earlier calls again.
