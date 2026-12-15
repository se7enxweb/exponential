# Exponential Components on PHP 8.6

This page explains why the Exponential Components (`se7enxweb/expcomponents-*`, the kernel's libraries forked from
Zeta Components) run on PHP 8.6: what was checked, what was changed, which PHP 8.6 changes matter for them, and where
problems could still appear. Each package's `README.md` has a section "PHP 8.6 compatibility" with the details for that
package; this page is the overview. What the components are is described in
[Exponential Components](expcomponents.md).

## Contents

1. [In short](#in-short)
2. [What was checked](#what-was-checked)
3. [The packages](#the-packages)
4. [The PHP 8.5 and 8.6 changes that matter for these libraries](#the-php-85-and-86-changes-that-matter-for-these-libraries)
5. [Where problems could still appear](#where-problems-could-still-appear)
6. [How to find a problem in your installation](#how-to-find-a-problem-in-your-installation)
7. [How to report a problem](#how-to-report-a-problem)
8. [Related pages](#related-pages)

## In short

| Question | Answer |
|---|---|
| Do the components run on PHP 8.6? | Yes. Every package's test suite was run on PHP 8.6 with deprecations treated as failures, and every file was linted on the package's oldest supported PHP, on 8.0 and on 8.6 |
| Since which releases? | The releases listed in [The packages](#the-packages) (2026-12-15) |
| Did the oldest supported PHP change? | No. Every fix runs on the oldest PHP each package supported before |
| Does the kernel run on PHP 8.6 with them? | Yes. Exponential `main` was installed with Composer on PHP 8.6 with the new releases; its autoloader, the component classes and the kernel bootstrap load with no warning and no deprecation |
| What does an installation have to do? | Run `composer update "se7enxweb/expcomponents-*"`; the kernel's constraints already accept the new releases |

## What was checked

For each of the 21 packages:

- **The test suite on PHP 8.6**, with `error_reporting=-1` and deprecations turned into failures, so a deprecation
  raised by the package's own code fails the run. The same suite also ran on PHP 8.5 to tell a PHP 8.6 change apart
  from a failure the package already had.
- **Lint** (`php -l`) of every source and test file on the oldest PHP the package supports, on PHP 8.0 and on PHP 8.6,
  so a fix cannot use syntax an older PHP rejects.
- **Static analysis**, where the repository configures it.
- **Continuous integration:** PHP 8.6 was added to every test matrix, so each later change is tested on it.
- **Composer:** every package requires `"php": ">=7.1"` with no upper limit, so no constraint had to change.
- **The kernel:** Exponential `main` installed on PHP 8.6 with the new releases, then a boot check that loads the
  autoloader, one main class of every component, `eZINI`, `eZSys`, `eZTemplate` and `eZContentObject`, composes and
  generates a mail, and treats every warning or deprecation as a failure.

## The packages

Every package was tested on PHP 8.6 and released on 2026-12-15. "Tests on 8.6" counts the tests run with deprecations
as failures. Failures marked *as root* happen only when the suite runs as the root user, which can read and write files
whose permissions a test removes; they happen identically on PHP 8.5 and earlier and pass as an ordinary user.

| Package | Release | Tests on 8.6 | What changed for PHP 8.6 |
|---|---|---|---|
| [expcomponents-base](https://github.com/se7enxweb/expcomponents-base) | 1.9.7 | 123, pass (7 file-permission tests fail as root) | Nothing needed changing |
| [expcomponents-archive](https://github.com/se7enxweb/expcomponents-archive) | 1.5.6 | 366, pass | Nothing needed changing |
| [expcomponents-authentication](https://github.com/se7enxweb/expcomponents-authentication) | 1.4.4 | 252, pass (4 file-permission tests fail as root; LDAP tests skipped without a server) | Nothing needed changing |
| [expcomponents-authentication-database-tiein](https://github.com/se7enxweb/expcomponents-authentication-database-tiein) | 1.2.2 | 35, pass | Optional object parameters declared nullable (implicit nullable is deprecated since 8.4); test properties declared |
| [expcomponents-cache](https://github.com/se7enxweb/expcomponents-cache) | 1.6.6 | 462, pass (3 file-permission tests fail as root; memcache skipped without a server) | No `null` array offset for a null cache ID; no `unserialize()` of an empty meta data file; `setAccessible()` in tests only before 8.1 |
| [expcomponents-configuration](https://github.com/se7enxweb/expcomponents-configuration) | 1.4.2 | 168, pass | Nullable constructor parameter; `#[ReturnTypeWillChange]` on the INI parser's iterator methods |
| [expcomponents-console-tools](https://github.com/se7enxweb/expcomponents-console-tools) | 1.7.7 | 789, pass | Nothing needed changing |
| [expcomponents-database](https://github.com/se7enxweb/expcomponents-database) | 1.5.7 | 339, pass (1 SQLite DSN test fails as root) | Nothing needed changing; `PDO::sqliteCreateFunction()` (deprecated in 8.5) is already called with deprecations masked |
| [expcomponents-debug](https://github.com/se7enxweb/expcomponents-debug) | 1.3.2 | 66, pass | Optional parameter before a required one removed; `#[ReturnTypeWillChange]` on the stack trace iterator |
| [expcomponents-event-log](https://github.com/se7enxweb/expcomponents-event-log) | 1.5.2 | 80, pass (2 file-permission tests fail as root) | `#[ReturnTypeWillChange]` on the writer stack's `getIterator()` |
| [expcomponents-feed](https://github.com/se7enxweb/expcomponents-feed) | 1.4.9 | 848, pass | Nothing needed changing |
| [expcomponents-graph](https://github.com/se7enxweb/expcomponents-graph) | 1.7.4 | 1195, pass | Constructor no longer returns a value (deprecated in 8.6); no `null` array offset; `imagedestroy()` only before 8.0; nullable rotation parameter |
| [expcomponents-image-analysis](https://github.com/se7enxweb/expcomponents-image-analysis) | 1.2.2 | 42, pass (1 unreadable-file test fails as root) | Nothing needed changing |
| [expcomponents-image-conversion](https://github.com/se7enxweb/expcomponents-image-conversion) | 1.5.3 | 252, pass (1 corrupt-JPEG test depends on the ImageMagick version) | Nothing needed changing; PHP 8.5 was handled in 1.5.2 |
| [expcomponents-mail](https://github.com/se7enxweb/expcomponents-mail) | 1.10.7 | 533, pass (2 unreadable-attachment tests fail as root; IMAP and POP3 need live servers) | A test helper used `__autoload()`; the component code needed no change |
| [expcomponents-mvc-tools](https://github.com/se7enxweb/expcomponents-mvc-tools) | 1.2.6 | 186, pass | Nothing needed changing |
| [expcomponents-persistent-object](https://github.com/se7enxweb/expcomponents-persistent-object) | 1.8.4 | 539, pass | `SplObjectStorage::attach()` (deprecated in 8.5) replaced by `offsetSet()` in the identity map |
| [expcomponents-signal-slot](https://github.com/se7enxweb/expcomponents-signal-slot) | 1.2.2 | 52, pass | Nothing needed changing |
| [expcomponents-system-information](https://github.com/se7enxweb/expcomponents-system-information) | 1.1.4 | 13, pass | Nothing needed changing (the CPU type test depends on the CPU of the machine that runs it) |
| [expcomponents-webdav](https://github.com/se7enxweb/expcomponents-webdav) | 1.2.4 | 3318, pass (4 file-backend permission tests fail as root) | No `null` passed to `strlen()` in the memory backend and transport; lock plugin property declared; tests updated |
| [expcomponents-workflow](https://github.com/se7enxweb/expcomponents-workflow) | 1.5.3 | 283, pass | `SplObjectStorage::contains()`/`attach()` (deprecated in 8.5) replaced; optional object parameters declared nullable; no `null` passed to `setAttribute()` |

The kernel's constraints (`~` and `^`) already accept these releases; `composer update "se7enxweb/expcomponents-*"`
installs them.

## The PHP 8.5 and 8.6 changes that matter for these libraries

The components date from the PHP 5 era. The changes in recent PHP versions that touch code of that age are:

- **Non-canonical casts** `(boolean)`, `(integer)`, `(double)` and `(binary)` are deprecated since PHP 8.5; the
  canonical `(bool)`, `(int)`, `(float)` and `(string)` work on every PHP version.
- **The backtick operator** (shell execution with `` `...` ``) is deprecated since PHP 8.5; `shell_exec()` does the same.
- **Functions that became no-ops** and are deprecated since PHP 8.5: `imagedestroy()`, `curl_close()`,
  `xml_parser_free()`, `finfo_close()`, `curl_share_close()`. Their resources are objects freed automatically since
  PHP 8.0, so the call is skipped on PHP 8.0 and later and kept for older versions.
- **`__sleep()` and `__wakeup()`** are soft-deprecated in favour of `__serialize()` and `__unserialize()`.
- **`null` as an array offset** and **`case` followed by a semicolon** are deprecated since PHP 8.5.
- **Driver-specific PDO constants** on the `PDO` class (for example `PDO::MYSQL_ATTR_*`) are deprecated in favour of
  the driver subclasses (`Pdo\Mysql::ATTR_*`, PHP 8.4 and later).
- **Returning a value from a constructor** is deprecated since PHP 8.6.
- **`SplObjectStorage::attach()`, `detach()` and `contains()`** are deprecated since PHP 8.5; the `ArrayAccess`
  methods `offsetSet()`, `offsetUnset()` and `offsetExists()` do the same on every PHP version.
- **Implicitly nullable parameters** (`Type $x = null` without `?`) are deprecated since PHP 8.4.
- **`PDO::sqliteCreateFunction()`** is deprecated since PHP 8.5 in favour of `Pdo\Sqlite::createFunction()`.
- **Dynamic properties** have been deprecated since PHP 8.2; the last cases, in tests and in the WebDAV lock plugin,
  were fixed in these releases.

## Where problems could still appear

The checks above cover what the tests reach. Problems could still appear in these places:

- **Code paths without tests.** Some classes, options and error branches have no test. A deprecation in such a path
  shows up only when an installation uses it.
- **Compatibility branches.** Calls that are deprecated on new PHP are kept behind a version check (`PHP_VERSION_ID`)
  for older PHP. A wrong check would show as a deprecation on new PHP or a missing call on old PHP.
- **Extensions and their libraries.** Behaviour depends on PHP extensions and the system libraries under them:
  `iconv`, `mbstring` and `intl` (character set conversion in Mail and Feed), `gd` and `imagick` or the ImageMagick
  binary (ImageConversion, ImageAnalysis, Graph), `pdo_mysql`, `pdo_pgsql`, `pdo_sqlite` and `oci8` (Database,
  PersistentObject), `memcache` and `apcu` (Cache), `zlib` and `bz2` (Archive), `openssl` (Mail over TLS). The
  tests run with the extensions present on the test host; database tests run on SQLite, so the MySQL, PostgreSQL and
  Oracle paths are covered less.
- **Services the tests cannot reach.** Mail's IMAP and POP3 transports and the memcache backend need live servers;
  tests that need them are skipped where none is available.
- **Platform differences.** SystemInformation reads operating-system data, and file system behaviour (permissions,
  locking, case) differs between Linux, macOS and Windows; the tests run on Linux.
- **Third-party code.** Extensions and custom code that call the components, or that extend their classes, are not
  covered by the packages' tests.

## How to find a problem in your installation

1. Show every deprecation on a test system: `error_reporting = E_ALL` and `display_errors = On` (or `log_errors = On`
   and watch the log), then use the feature in question.
2. Run a package's own tests on your PHP:

   ```bash
   git clone https://github.com/se7enxweb/expcomponents-<name>.git
   cd expcomponents-<name>
   composer install
   php -d error_reporting=-1 vendor/bin/phpunit
   ```

3. Check which release is installed: `composer show "se7enxweb/expcomponents-*"`.

## How to report a problem

Open an issue in the package's repository, `https://github.com/se7enxweb/expcomponents-<name>/issues`, with the
package and its version, the PHP version, the message with its file and line, and the smallest code that shows it.
Not sure whether the kernel or a library is at fault: open it against `se7enxweb/exponential`. Security problems are
reported as the kernel's `SECURITY.md` says, never in a public issue. More in
[Reporting issues and contributing](expcomponents.md#reporting-issues-and-contributing).

## Related pages

- [Exponential Components](expcomponents.md)
- [Upgrade notes: the switch to Exponential Components](../../bc/6.0/expcomponents.md)
- [Contributing to Exponential Components](../../guides/contributing-to-expcomponents.md)
