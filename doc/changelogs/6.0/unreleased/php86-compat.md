## 2026-12-14: Exponential runs on PHP 8.6 from the same code as on PHP 7.4 to 8.5

### Added

- Added: `expPhpCompat` (`lib/ezutils/classes/expphpcompat.php`), the one place for calls of PHP functions that a
  newer PHP deprecates while the kernel still needs their result: `strcoll()` and `metaphone()` (both template
  operators). Before PHP 8.6 each method is the built-in function; on 8.6 it gives the same result without the
  deprecation.
- Added: PHP 8.6 in CI: the DB-less PHPUnit suites (deprecations fail them) and a syntax, install and boot job with
  every deprecation shown; both allowed to fail until they are green.
- Added: `doc/eng-us/bc/6.0/php-8.6-support.md`.

### Updated

- Updated: the template operators `strcoll`, `metaphone` and `is_integer`, the country datatype, the information
  collection, the MySQLi DFS backend and the API's migration status no longer call `strcoll()`, `metaphone()`,
  `is_integer()` or `spl_object_hash()`, which PHP 8.6 deprecates; `ezpLanguageSwitcher`'s constructor no longer
  returns a value. Clear the template cache once so compiled templates that use `is_integer` call `is_int()`.
- Updated: `ezpSessionHandlerAdapter` has `create_sid()` and `validateId()`, which PHP 8.6 asks a
  `SessionHandlerInterface` class for; they keep the behaviour of before (every ID accepted, an ID made as PHP makes
  one) on every PHP version, also with `session.use_strict_mode`, on by default since PHP 8.6.
- Updated: `ReflectionProperty::setAccessible()` (deprecated since PHP 8.5) is called only on PHP older than 8.1 in
  the Velocity warm-up command, the test toolkit and the tests.

### Fixed

- Fixed: on PHP 8.6 the audit archiver dropped every day archived in the bzip2 format: PHP 8.6.0's `fclose()` returns
  `false` for a `compress.bzip2://` stream it wrote completely. A close reported as failed now counts only when the
  archive does not read back to the size of its source.
