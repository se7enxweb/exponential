## 2026-12-30: A content class added by another installation is found without clearing a cache

### Fixed

- Fixed: When another installation on the same database added a content class or a class attribute, a new object of that class had no name until the caches were cleared. An unknown class or attribute is now looked up in the database once more, at most once per request for each of the two lists. If that fails, the list known before stays in use. A renamed attribute still needs `php bin/php/ezcache.php --clear-id=classid`.
