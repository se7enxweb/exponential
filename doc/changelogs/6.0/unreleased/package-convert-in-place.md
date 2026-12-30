## 2026-12-29: A package keeps its place when it is converted, and is exported with its own folders

### Fixed

- Fixed: Converting a stored package to the JSON format works when the cache directory and the packages are on two file
  systems. Before, it stopped with an error on PHP 8.4 and later and left the package under the name
  `<package>.converting-<id>`; on older versions the package stayed as it was, and the converted files lay loose in the
  packages directory. The converted copy is now complete next to the package before the package is touched, and
  whatever goes wrong after that, the package gets its own name back (`expPackageJson::convertInPlace()`).
  A package left behind that way is usable again when its folder is renamed back.
- Fixed: A package with a folder of its own at the top, besides those of its install items, can be exported again
  (`eZPackage::exportToArchive()`).
- Fixed: A PDF with keywords or a table of contents is written without the notice "Only variables should be passed by
  reference".

### Updated

- Updated: The Windows jobs with PHP 8.1 keep their PHPUnit event logs without the passed assertions, as PHPUnit 11 and
  newer write them: a few MB in place of 566 MB for each run.
