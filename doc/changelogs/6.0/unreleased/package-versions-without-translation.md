## 2026-12-28: Packages limited to some languages

- Fixed: The import of a package leaves out the versions of an object that have none of the languages of the package. Each
  of them became an empty version, with the PHP warning "Undefined array key 0".
