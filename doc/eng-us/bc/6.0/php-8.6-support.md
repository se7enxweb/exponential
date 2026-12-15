# PHP 8.6 support

PHP 8.6.0 was released in November 2026. Exponential 6 is made to run on it from the same code that runs on PHP 7.4
to 8.5: there is no separate branch or package for PHP 8.6. Read this page if you plan to move a site to PHP 8.6,
if you write kernel or extension code, or if you wonder why a call goes through `expPhpCompat`.

## In short

| | |
|---|---|
| Status | In progress. PHP 8.6 runs in CI (allowed to fail until it is green); the support statement (`expPhpSupport`, "Supported: PHP 8.0 to 8.5") changes once the full test matrix is green on 8.6 and a site has been served on it without new errors. |
| One code base | PHP 7.4 (usable without support), 8.0 to 8.5 (supported) and 8.6 run the same files. No syntax newer than PHP 7.4 is used. |
| Behaviour on 8.5 and older | Unchanged. Every replacement gives the result the old call gave. |
| Deprecations | On PHP 8.6 a deprecation fails the tests (`error_reporting=E_ALL`, `--fail-on-deprecation`), so a function PHP 8.6 deprecates is found before PHP 9 removes it. |
| Composer | `composer.json` already allows `^8.6`. One required package, `se7enxweb/tron` 0.0.0.18, still declares `php <8.6`; until a tron release widens its range, `composer install` on PHP 8.6 needs `--ignore-platform-req=php`. |
| Runtime | Tested with the PHP 8.6.0 build of Plesk (`plesk-php86`, AlmaLinux 9 and 10). |

## What PHP 8.6 changes that matters here

The list was made from PHP 8.6.0's `UPGRADING` notes (backward incompatible changes, deprecations, changed
functions, INI changes) and checked against the code in three ways: PHPCompatibility with `testVersion` 7.4-8.6, a
token scan of every tracked PHP file for each deprecated function, method and construct, and the test suites run on
PHP 8.6.0 with every deprecation shown.

| PHP 8.6 change | Found in | Fix |
|---|---|---|
| `strcoll()` deprecated | the template operator `strcoll`, the country datatype's sort | `expPhpCompat::strcoll()`: `strcoll()` before 8.6; on 8.6 `Collator` (intl) for the same `LC_COLLATE` locale, `strcmp()` in the C locale |
| `metaphone()` deprecated, no replacement in PHP | the template operator `metaphone` | `expPhpCompat::metaphone()`: `metaphone()` before 8.6; on 8.6 the same function with its deprecation silenced |
| `is_integer()`, `is_long()`, `is_double()`, `doubleval()` deprecated | the template operator `is_integer` (mapped to `is_integer()`), the information collection, the MySQLi DFS backend | `is_int()` |
| `spl_object_hash()` deprecated | the migration status of the API | `spl_object_id()` |
| A value returned from `__construct()` deprecated | `ezpLanguageSwitcher` (`return $this`) | `return;` |
| A `SessionHandlerInterface` class without `create_sid()` and `validateId()` warned about; `session_set_save_handler()` with such an object deprecated | `ezpSessionHandlerAdapter` | both methods added; see below |
| `session.use_strict_mode`, `session.cookie_httponly` and `session.cookie_samesite` on by default | the session | nothing to change: the kernel sets the cookie parameters itself (`site.ini [Session] CookieHttponly`, `CookieSameSite`, Lax by default), and the session handler accepts the IDs it accepted before |
| `trim()`, `ltrim()` and `rtrim()` also strip a form feed (`\f`) by default | about 4 400 calls (PHPCompatibility reports each one) | none: a form feed at the edge of a value is never wanted; no test depends on keeping one |
| `fclose()`, `copy()` and `file_put_contents()` return `false` when a flush or close fails; PHP 8.6.0's bz2 wrapper returns `false` for every `compress.bzip2://` stream it wrote, although the file is complete | the audit archiver (bzip2 format: every archived day was dropped); the package export (`copy()` into a `.tar.bz2`, return value not used, not affected) | a close reported as failed counts only when the archive does not read back to the size of its source |
| `ReflectionProperty::setAccessible()` (deprecated since 8.5, no effect since 8.1) | the Velocity warm-up command, the test toolkit, tests | called only on PHP older than 8.1, as the kernel already did |

Not found anywhere in the kernel or the bundled extensions: `define()` with a third argument, `is_a()` /
`is_subclass_of()` with a string and `$allow_string = false`, `return` in a `finally` block, a generator
constructor, functions or classes named `readonly`, `let` or `is`, a class constant named `namespace`, the mbregex
functions (`mb_ereg*()`, `mb_split()`), `mysqli::get_charset()`, `mysqli::stmt_init()`, the CSV methods of
`SplFileObject`, the sorting methods of `ArrayIterator`, `SORT_LOCALE_STRING`, objects passed to
`array_walk()`, `http_build_query()`, `mb_convert_variables()` or the zlib and bzip2 stream filters.

PHPStan with `phpVersion: 80600` (the kernel's configuration otherwise unchanged) reports one theme only: 25
`unset()` calls on declared properties of non-final classes ("might have hooks in a subclass"). That is an error at run
time only if a subclass declares property hooks, which code limited to PHP 7.4 syntax cannot do; nothing to change.

## The session handler

PHP 8.6 warns, as soon as the class is declared, that a class implementing `SessionHandlerInterface` lacks
`create_sid()` and `validateId()` (both become part of the interface in PHP 9), and `session_set_save_handler()`
raises a deprecation for such an object. `ezpSessionHandlerAdapter`, which gives every `ezpSessionHandler` to PHP,
now has both.

PHP calls the two methods on every version once a handler has them, not only on 8.6 (checked on PHP 7.4, 8.5 and
8.6), so they keep the behaviour of before:

- `validateId()` accepts every session ID, as PHP did before for the adapter, unless the handler has a
  `validateId()` of its own. This matters on PHP 8.6, where `session.use_strict_mode` is on by default: without it
  the adapter would refuse IDs that it accepted on 8.5.
- `create_sid()` makes an ID the way PHP's own generator does (`session.sid_length` characters of
  `session.sid_bits_per_character` bits; 32 hexadecimal characters by default), unless the handler has a
  `create_sid()` of its own.

An extension with its own `SessionHandlerInterface` class needs the same two methods.

## How the replacements work

`lib/phpcompat.php` defines functions that an *older* PHP lacks and is read only there. `expPhpCompat`
(`lib/ezutils/classes/expphpcompat.php`) is the other half: the kernel's calls of functions that a *newer* PHP
deprecates while the kernel still needs their result. Its methods run on every version; each one checks
`PHP_VERSION_ID` itself, so no call site does:

```php
// before 8.6: strcoll() itself; from 8.6: the same order without the deprecation
usort( $countries, function ( $a, $b ) { return expPhpCompat::strcoll( $a['Name'], $b['Name'] ); } );
```

Rules for new code:

- Do not call a function PHP 8.6 deprecates. Where its result is still needed (a template operator with its name),
  add a method to `expPhpCompat` and call that.
- No syntax newer than PHP 7.4 (CI checks every file with PHP 7.4 and 8.0).
- A deprecation that PHP 8.6 raises fails the PHP 8.6 tests, from your own code and from the tests alike.

If you have compiled templates from before the change, clear the template cache once
(`php bin/php/ezcache.php --clear-id=template`), so templates that use `is_integer` call `is_int()`.

## How it is tested

| Where | What |
|---|---|
| CI, `phpunit.yml` | the DB-less PHPUnit suites on PHP 8.6 in every run (pull requests too), with `--display-deprecations --fail-on-deprecation`; allowed to fail until green |
| CI, `quality.yml` (`php86`) | every PHP file linted with PHP 8.6, a production `composer install`, the boot smoke test with `error_reporting=E_ALL`; any deprecation or warning fails; allowed to fail until green |
| CI, `quality.yml` (`php74`, `php80`) | unchanged: the same files on PHP 7.4 and 8.0 |
| CI, `phpunit.yml` (Database tests) | MySQL and PostgreSQL 18 on PHP 8.6 next to the PHP 8.3 legs; allowed to fail until green |
| nas, nightly | every minor from 7.4 to 8.6 without a database: PHPUnit on 8.1 to 8.6 (PHPUnit 10 and later need 8.1), syntax, production install and boot smoke test on 7.4 and 8.0 |

PHPUnit itself needs PHP 8.1, so on PHP 7.4 and 8.0 the code is checked by the syntax check, the production install
and the boot smoke test (every class of the kernel and the extensions loaded, a template rendered), not by the
suites.

## Not changed (yet)

- `se7enxweb/tron` declares `php <8.6`. A tron release with PHP 8.6 in its range removes the need for
  `--ignore-platform-req=php`.
- `expPhpCompat::metaphone()` silences PHP 8.6's deprecation. When PHP 9 removes `metaphone()`, it returns an
  empty key until a PHP port of the algorithm replaces it.
