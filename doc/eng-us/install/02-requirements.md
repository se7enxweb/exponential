# 2. Requirements

This chapter lists what a machine needs before Exponential can be installed on it, and why each item is needed: the
PHP version (7.4 to 8.6; 8.0 for Velocity and Layouts), every PHP extension with the place in the code that asks for
it, the `php.ini` settings the setup wizard checks, the database servers and their minimum versions, Composer, a web
server, and notes for Red Hat Enterprise Linux 9 and its rebuilds, Debian and Ubuntu, and Plesk. It ends with what
the documentation says about memory and disk. Everything here is taken from `composer.json`, `settings/setup.ini`,
`settings/site.ini` and `kernel/setup/`; where a document and the code disagree, the code wins and the chapter says
so. Check a machine against this chapter before you download anything: a missing extension found now costs a
package install, found half-way through an install it costs a restart of the install.

> **Warning**
> **`.htaccess` slows down every request.** When `.htaccess` files are enabled (`AllowOverride` anything but `None`), let alone
> used, Apache looks for them and reads and evaluates them on every request, in every directory of the path, and
> page loading times go up drastically ([measured](../guides/setup-files-from-the-console.md#measured-htaccess-against-rules-in-the-virtual-host)). The only real fix is to switch the feature off for
> the virtual host: `AllowOverride None` in the HTTPS virtual host, and the rules in the virtual host's own
> configuration as mod_rewrite rules. That is far faster in production speed tests and well worth the time it takes
> to optimize a production configuration. Switch over right away: copy the rules of the
> [example HTTPS virtual host](../examples/web-servers/apache-virtual-host.md) into your virtual host (with the static cache, also
> [`staticcache_offload.conf`](../examples/staticcache_offload.conf)), set `AllowOverride None`, run `apachectl configtest`, reload Apache and
> test the site. The same rules for other servers: [nginx](../examples/web-servers/nginx.md), [LiteSpeed](../examples/web-servers/litespeed.md),
> [Caddy](../examples/web-servers/caddy.md), [IIS](../examples/web-servers/iis.md), [Velocity](../examples/web-servers/velocity.md) (built in); where virtual host rules go in a control
> panel: [Plesk](../help/hosting/panels/plesk.md), [cPanel](../help/hosting/panels/cpanel.md), [DirectAdmin](../help/hosting/panels/directadmin.md), [ISPConfig](../help/hosting/panels/ispconfig.md).
> **On LiteSpeed or OpenLiteSpeed,** the server's own page cache can also answer anonymous visitors and crawlers without PHP: [Page caching with LiteSpeed and OpenLiteSpeed](../guides/litespeed-page-cache.md).

[Contents](README.md) · Previous: [1. Introduction](01-introduction.md) · Next: [3. Getting the code](03-getting-the-code.md)

## 2.1 The checklist

| Need | Minimum | Recommended | Checked by |
|---|---|---|---|
| PHP | 8.0 supported; 7.4 usable without support | the newest 8.x your system offers (8.6 is supported) | Composer (`composer.json`, `require.php`, and the metapackage `se7enxweb/exponential-php-floor`); the setup wizard (`settings/setup.ini`, `[phpversion] MinimumVersion=7.4.0`) |
| PHP for Exponential Layouts and the media site | 8.0 | as above | Composer (the `explayouts`, `expsite` and `sevenx-themes-media` packages; the metapackage installs them from PHP 8.0 on, with exponential-php-floor 1.1.4 and later) |
| PHP for Exponential Velocity | 8.0, with `sockets` (from release 0.0.4.54; until then 8.1) | as above, with `pcntl` and `openssl` | Composer (`se7enxweb/exponential-velocity`: `"php": ">=8.0"`, `"ext-sockets": "*"`) |
| PHP extensions | see [2.3](#23-php-extensions) | plus the recommended ones | Composer (`ext-*`), the setup wizard's system check |
| `php.ini` | `memory_limit` 64M, `max_execution_time` 30, `date.timezone` set, `file_uploads` on, `allow_url_fopen` on | | the setup wizard's system check |
| Database | SQLite 3 (no server) | in the official order: SQLite 3, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL ([2.6](#26-databases)) | the setup wizard's database step |
| Composer | 2.x | the current 2.x | you |
| Web server | none (Velocity or PHP's built-in server) | Velocity, or Apache/nginx with PHP-FPM | you |
| Image conversion | GD (`imagegd2`) or ImageMagick's `convert` | both | the setup wizard's system check |

The fastest way to check a machine is to let the setup wizard do it: its **System check** page runs every critical
test and prints, for each failure, the cause and the fix (for permissions the exact `chmod` and `chown` commands).
The tests are described in [2.4](#24-the-setup-wizards-system-check). The kickstarter and `exp:install` run the same
tests in their `SystemCheck` step and stop there with the same messages, so a command-line install is an equally
good check (for the command line PHP).

## 2.2 PHP

### Versions

> **Supported: PHP 8.0 to 8.6. Usable without support: PHP 7.4 (Exponential 6.0.15 and later).**
> "Without support" means: the software is designed to be usable on PHP 7.4, but the project gives no bug-fix or security commitment specific to PHP 7.4, you use it at your own risk, and the features that need PHP 8 are not available there.

| PHP | Status |
|---|---|
| 7.4 | Usable without support from 6.0.15, for sites that cannot move to PHP 8 yet (no bug-fix or security commitment). The kernel and the bundled extensions run on it; Velocity, Exponential Layouts and a few extensions that need PHP 8 are not installed (see [Why Exponential supports PHP 7.4](../help/why-exponential-supports-php-7-4.md) for the full table). |
| 8.0 | Supported. The kernel and the shipped extensions run on it under Apache with mod_php or PHP-FPM. It is the stock PHP of Red Hat Enterprise Linux 9, AlmaLinux 9 and Rocky Linux 9. Velocity runs on it from its release 0.0.4.54 (see [2.9](#php-80-and-red-hat-enterprise-linux) for what differs); Exponential Layouts needs 8.1. |
| 8.1 to 8.5 | Supported, Velocity and Layouts included (as on 8.0). |
| 8.6 | Supported; the newest version tested. |
| 7.3 and older | Not supported. A site that must stay on PHP 7.3 or older stays on 6.0.7 or earlier. |

`composer.json` declares:

```json
"php": "^7.4 || ^8.0 || ^8.1 || ^8.2 || ^8.3 || ^8.4 || ^8.5 || ^8.6 || ^8.7 || ^8.8"
```

so Composer refuses to install on anything older than 7.4. The versions after 8.6 are accepted by the constraint
but have not been released or tested. Use the newest PHP your system offers: each version brings speed, and the
older ones lose security support first (see PHP's [supported versions](https://www.php.net/supported-versions.php)).
PHP 7.4 itself has had no security support from the PHP project since November 2022; run it only where your
distribution or host still patches it, and plan the move to PHP 8.

**One metapackage per PHP range.** The kernel also requires `se7enxweb/exponential-php-floor` (`~1.0.9 || ~1.1.16 || ~1.2.16 || ~1.3.17`). Each of its
versions belongs to one PHP range and requires the extension releases and the Twig 3 release that run there: 1.0.12 for PHP 7.4 (usable without support,
`se7enxweb/twig` 3.11.7), 1.1.19 for 8.0 (`se7enxweb/twig` 3.19.4, with Exponential Layouts, expsite and the media site theme), 1.2.18 for 8.1 to 8.3 and 1.3.20 for 8.4 and later (`twig/twig` 3.32.1); each Twig carries the fixes of Twig 3.32.1.
The earlier versions (1.0.0 to 1.0.2, 1.1.0 to 1.1.2, 1.2.0 to 1.2.2, 1.3.0 to 1.3.2) allowed older extension releases or install no Twig and are
left out. The kernel does not require `twig/twig` itself: upstream Twig before 3.32.1 is blocked by security advisories and the releases that fix them need PHP 8.1. Composer installs the version that matches the PHP it runs with,
so the same `composer require se7enxweb/exponential` gives a complete installation on every supported PHP, with
Composer's security checks left on. Run Composer with the PHP the site will use (see
[Command line and web PHP](#command-line-and-web-php)).

**The GraphQL library is optional.** The GraphQL API runs on `webonyx/graphql-php` 15 (`^15.32.3`), which
`composer.json` suggests and lists under `require-dev`, but does not require, and which the metapackage does not
install: Exponential Platform Legacy 3.x (`ibexa/graphql-php` 0.13) and 4.6.x on PHP 7.4 (`se7enxweb/graphql-php` 14)
bring another version for their own GraphQL bundle, and a requirement made them fail to install. The kernel on its own
(`composer create-project`, or `composer install` in a checkout) installs it; with `--no-dev`, add it with
`composer require webonyx/graphql-php:^15.32.3`. Without it, or with another version, only the GraphQL API is
unavailable and says why ([The library](../features/6.0/graphql.md#the-library)).

In 6.0.15 PHP 8.0 is supported again, and PHP 7.4 is usable again, without support. The published releases `v6.0.8` to `v6.0.14`
require PHP 8.1 in their `composer.json`, and `v6.0.7` requires 7.4 or 8.1, so on PHP 7.4 or 8.0 install the 6.0.15
line (`dev-main` until its tag is published; [chapter 3](03-getting-the-code.md#31-versions-tags-and-branches)).

On PHP 7.4 and 8.0, `autoload.php` loads `lib/phpcompat.php`, which defines the few functions these versions lack
(`array_is_list()` among them), and Composer installs `symfony/polyfill-php80` and `symfony/polyfill-php81` for the
rest (`str_contains()` and the like); on 8.1 and later these files do nothing. The details are in
[PHP 8.0 support](../bc/6.0/php-8.0-support.md) and [Why Exponential supports PHP 7.4](../help/why-exponential-supports-php-7-4.md). The
history of the PHP 8 work since 6.0.0 is in [PHP 8 support](../bc/6.0/php8.md).

**How to check.** The first line of `php -v` names the version:

```text
PHP 8.5.11 (cli) (built: Sep 22 2026 13:32:06) (NTS gcc x86_64)
```

**The setup wizard's PHP check.** The critical test `phpversion` compares the running PHP with
`settings/setup.ini`, `[phpversion] MinimumVersion=7.4.0` (the same lower bound as `composer.json`) and refuses the
versions listed in `UnstableVersions` (`6`, the PHP version that was never released). Since Composer already
enforces 7.4, this test fails in practice only when the web server's PHP is older than the command line PHP that ran
Composer, which is exactly the case it is there to catch.

**64-bit PHP.** `composer.json` suggests `php-64bit`: "For support of more than 30 languages, a 64bit php
installation on all involved prod/dev machines is required". The reason is that the languages of an object are kept
as bits of one integer. The PHP packages of the current Linux distributions are 64-bit builds; on PHP 8.5,
`php -i | grep "Integer Size"` prints `PHP Integer Size => 64 bits` on such a build.

### Exponential 6 inside a platform distribution

When the Exponential 6 kernel runs inside a Symfony platform distribution, the distribution's own PHP range applies,
because both kernels share one PHP. As of the releases of 18 December 2026:

| Distribution and line | PHP | Exponential 6 kernel through |
|---|---|---|
| Exponential Platform Nexus 1.3.0.x (1.3.0.12) | 8.4 to 8.6 | Legacy Bridge 5 and the v5 database translator ([Nexus dual kernel](../help/dxp-developers/nexus-dual-kernel/README.md)) |
| Exponential Platform Nexus 1.0.0.x to 1.2.0.x, Exponential Platform Legacy | by line | the legacy bridge of the line ([Distributions](../DISTRIBUTIONS.md)) |
| Exponential Platform DXP 4.6 with the Legacy Bridge | 8.0 to 8.6 | Legacy Bridge 4.x (v4.0.0.8, with a session handler for PHP 8.6) |

The full table per line is in [The Exponential Platform line](../help/ecosystem/products/the-platform-line.md#php-ranges-per-line).

### Command line and web PHP

Exponential uses PHP twice: the web server's PHP (PHP-FPM, mod_php or Velocity's workers) serves pages, and the
command line PHP (`php`) runs Composer, the installers, the console, the cronjobs and Velocity itself. Both must be
of a supported version and have the same extensions. On machines with several PHP versions (Plesk, Remi) the `php`
on the `PATH` is often not the one the web server uses; call the right binary by its path, for example
`/opt/plesk/php/8.5/bin/php bin/php/console ...`.

What goes wrong when they differ: Composer, run with a newer command line PHP, picks package versions the web PHP
cannot run, or the command line install succeeds and the browser then shows a white page because the web PHP lacks
an extension. Compare `php -v` and `php -m` with the PHP information page of the web server before you install.

## 2.3 PHP extensions

Three sources decide which extensions are needed: `composer.json` (`require` and `suggest`), and the setup wizard's
tests, listed in `settings/site.ini`, `[SetupSettings] CriticalTests` (must pass) and `OptionalTests` (reported
only), with their parameters in `settings/setup.ini`.

### Required

| Extension | Required by | Why |
|---|---|---|
| `dom` | `composer.json`; critical test `dom_extension` | XML: the rich text field is stored as XML and parsed with DOM; packages and settings tools read XML too |
| `libxml` | `composer.json` | the XML library under `dom`, `simplexml` and `xsl` |
| `simplexml` | `composer.json` | reading XML files, for example extension metadata (`kernel/private/classes/ezpextension.php`) and image attributes |
| `xsl` | critical test `xsl_extension` | the setup wizard does not continue without it |
| `mbstring` | `composer.json`; critical test `mbstring_extension` | multi-byte strings in every language; the test also lists the character sets mbstring can convert (`eZMBStringMapper`) |
| `iconv` | `composer.json`; critical test `iconv_extension` | character set conversion ("Without it Exponential will not work.") |
| `intl` | critical test `intl_extension` | the setup wizard does not continue without it; the kernel also uses it for international host names (`idn_to_ascii()`) |
| `pcre` | `composer.json` | regular expressions everywhere (part of PHP) |
| `json` | `composer.json` | JSON in the admin, the REST API and the console (part of PHP since 8.0) |
| `reflection`, `spl` | `composer.json` | used by the kernel and the Exponential Components (part of PHP) |
| `session` | `composer.json`; critical test `php_session` | user sessions |
| `zlib` | critical test `zlib_extension` | gzip: package archives, the gzip file handlers in `lib/ezfile/`, compressed audit files |
| one database extension | critical test `database_extensions` | `sqlite3`, `mysqli`, `pgsql`, `mongodb` or `oci8`; at least one (`Require=one`) |
| `gd` or ImageMagick | critical test `image_conversion` | image variations; either `imagegd2()` from GD, or the `convert` program (`Require=one`) |

The wizard's messages for a missing extension read, for example, "Missing DOM extension", "Missing xsl extension",
"Missing intl extension" or "Missing database handler" ("No supported database handlers were found. Exponential
requires a database to store it's data, without one the system will fail."). They come from
`design/standard/templates/setup/tests/`.

**For Velocity** the engine package adds its own: it requires `sockets` (TCP options on client connections) and
suggests `pcntl` (graceful shutdown and the worker pool) and `openssl` (HTTPS). In practice all three are needed for
a production Velocity.

### Database extensions

| Database | PHP extension | Notes |
|---|---|---|
| 1. SQLite 3 | `sqlite3` | The default; nothing else needed. |
| 2. PostgreSQL | `pgsql` | |
| 3. MongoDB | `mongodb` (PECL) | The driver (`lib/ezdb/classes/expmongodb.php`) also needs the PHP library `mongodb/mongodb` (`MongoDB\Client`), which `composer.json` suggests but does not require: add it with `composer require mongodb/mongodb`. The [MongoDB page](../features/6.0/mongodb-database-support.md) names PHP 8.2 or newer as the prerequisite. |
| 4. MariaDB | `mysqli` | The same driver as MySQL. |
| 5. Oracle | `oci8` | Through the `ezoracle` extension, which `composer.json` requires; `oci8` itself comes from your vendor, EPEL or Remi. |
| 6. MySQL | `mysqli` | `composer.json` suggests `ext-mysqli` (its description still calls mysqli the default handler, from before SQLite became the default). |

The optional test `database_all_extensions` reports which of `sqlite3`, `mysqli`, `pgsql` and `mongodb` are
missing; it is only information. Install only the extension of the database you use.

### Recommended

| Extension | Source | Why |
|---|---|---|
| `curl` | `composer.json` suggest; optional test `curl_extension` | "better support for interacting with other servers, like downloading packages over SSL" |
| `gd` | `composer.json` suggest; optional test `imagegd_extension` | image manipulation unless ImageMagick is installed |
| `openssl` | `composer.json` suggest | "cryptographically secure random bytes"; HTTPS in Velocity |
| `pcntl` | `composer.json` suggest | asynchronous publishing (`bin/php/ezasynchronouspublisher.php` forks with `pcntl_fork()`); Velocity's worker pool |
| `opcache` | (performance) | PHP's compiled code cache; always compiled in from PHP 8.5. See [Velocity opcode cache](../features/6.0/velocity-opcode-cache-and-profile.md) |
| `redis` | `composer.json` suggest (`se7enxweb/sevenx_valkey`, `sevenx_valkey_cache`) | only for the Valkey/Redis cache extensions |

The optional test `texttoimage_functions` checks `imagettftext()` and `imagettfbbox()` (GD with FreeType), which the
text-to-image template operator needs. `imagemagick_program` looks for `convert` in `/bin`, `/sbin`, `/usr/bin`,
`/usr/sbin`, `/usr/local/bin` and `/usr/local/sbin`.

### Finding what is missing

```bash
php -m
```

lists the extensions the command line PHP has. With Velocity installed, the console also compares the machine with
the extension set of the Velocity package:

```bash
php bin/php/console exp:velocity ext check
```

prints one line per extension, marked `ok` or missing, with what each is for, for example:

```text
PHP 8.5 on linux-x86_64: provides the 'lite' set; checked against 'standard'
  ok  sockets          server       TCP options (no-delay, keep-alive) on client connections
  ok  dom              required     XML documents: rich text, packages, feeds, WebDAV
  ok  intl             required     Locale-aware formatting, collation and transliteration
```

and `exp:velocity ext install-hint <extension> ...` prints the package install command for your system, for example
`php bin/php/console exp:velocity ext install-hint intl xsl`. (`exp:velocity ext list|check|plan|install-hint|build`
hands over to the engine's `qbixctl ext:<action>`, so it needs the Velocity package, see
[chapter 3](03-getting-the-code.md#34-the-velocity-package); as `root` add `--allow-root-user`.)

## 2.4 The setup wizard's system check

The wizard runs the tests in `[SetupSettings] CriticalTests` on its **System check** page and those in
`OptionalTests` on **System finetuning**. A critical failure stops the wizard until it is fixed (or the test is
ignored with its checkbox, which is not recommended: an ignored test usually fails again later as a broken page).

### Critical tests

| Test | Checks | Setting in `settings/setup.ini` | Fix |
|---|---|---|---|
| `directory_permissions` | The web server can write the directories in `CheckList` | `[directory_permissions] CheckList`: `design`, `extension`, `settings`, `settings/override`, `settings/siteaccess`, `settings/siteaccess/admin`, `var`, `var/cache` and its subdirectories, `var/log`, `var/storage` and its subdirectories, `var/autoload` | the `chmod`/`chown` commands the page prints |
| `phpversion` | PHP at least `MinimumVersion`, not one of `UnstableVersions` | `[phpversion] MinimumVersion=7.4.0` | a newer PHP |
| `database_extensions` | at least one database extension | `[database_extensions] Extensions=sqlite3;mysqli;pgsql;mongodb;oci8;sqlsrv;pdo_sqlsrv;pdo_firebird;pdo_ibm;ibm_db2;ffi;pdo_odbc;odbc;curl`, `Require=one` | install one |
| `image_conversion` | GD's `imagegd2()` or ImageMagick's `convert` | `[image_conversion] TestList`, `Require=one` | install `gd` or ImageMagick |
| `safe_mode` | `safe_mode` off | | (removed from PHP; always passes) |
| `memory_limit` | `memory_limit` at least `MinMemoryLimit`; `-1` (unlimited) passes | `[memory_limit] MinMemoryLimit=64M` | raise it in `php.ini` |
| `execution_time` | `max_execution_time` at least `MinExecutionTime`; `0` (unlimited) passes | `[execution_time] MinExecutionTime=30` | raise it in `php.ini` |
| `magic_quotes_runtime` | magic quotes off | | (removed from PHP; always passes) |
| `allow_url_fopen` | `allow_url_fopen` on | | turn it on in `php.ini` |
| `php_session` | the `session` extension | `[php_session]` | install it |
| `file_upload` | `file_uploads` on, and the upload directory exists and is writable | `[file_upload]` | see [2.5](#25-phpini-settings) |
| `zlib_extension`, `dom_extension`, `iconv_extension`, `mbstring_extension`, `intl_extension`, `xsl_extension` | the extension is loaded | one block each | install it |
| `timezone` | a time zone was chosen | | set `date.timezone` |
| `ezcversion` | the kernel's libraries (the Exponential Components, earlier the Zeta Components) are there: class `ezcBaseFile` with method `walkrecursive` | `[ezcversion]` | `composer install` |

The directory test runs as the user that runs the check: in the browser the web server's user, on the command line
whoever starts the kickstarter. A command-line install by another user can pass the test and still leave files the
web server cannot write; [chapter 3](03-getting-the-code.md#37-permissions-after-getting-the-code) shows how to hand
them over.

### Optional tests

`variables_order` (must contain `E`, so PHP registers environment variables), `php_magicquotes`, `curl_extension`,
`imagegd_extension`, `imagemagick_program`, `database_all_extensions`, `php_register_globals`, `texttoimage_functions`
and `open_basedir`. The last one warns when `open_basedir` is set: "open_basedir is in use and can give problems
running Exponential due to bugs in some PHP versions."

All test functions are in `kernel/setup/ezsetuptests.php`; the messages are in
`design/standard/templates/setup/tests/<test>_error.tpl`.

## 2.5 php.ini settings

| Setting | Value | Why |
|---|---|---|
| `memory_limit` | at least `64M` | critical test `memory_limit` ("Insufficient memory allocated to install Exponential"). It is a floor: package installs, imports and image work need more, so give PHP what the machine can spare. |
| `max_execution_time` | at least `30` | critical test `execution_time` ("Insufficient execution time allowed to install Exponential"). The command line PHP has no limit by default. |
| `date.timezone` | your time zone, for example `Europe/Berlin` | critical test `timezone` |
| `file_uploads` | `On` | critical test `file_upload` |
| `upload_tmp_dir` | a writable directory, or empty | when empty the test assumes `TMPDIR` or `/tmp` and checks that a file can be created there |
| `allow_url_fopen` | `On` | critical test `allow_url_fopen` ("allow_url_fopen ini setting is disabled") |
| `variables_order` | contains `E`, for example `EGPCS` | optional test `variables_order` ("PHP does not register environment variables") |
| `open_basedir` | empty | optional test `open_basedir` |
| `upload_max_filesize`, `post_max_size` | as large as the files editors upload | not tested; PHP refuses larger uploads |

A minimal set for a production `php.ini` (or a PHP-FPM pool's `php_admin_value` lines):

```ini
memory_limit = 256M
max_execution_time = 60
date.timezone = Europe/Berlin
file_uploads = On
upload_max_filesize = 64M
post_max_size = 64M
allow_url_fopen = On
variables_order = "EGPCS"
```

The values above the minimums are suggestions, not requirements: size them for the largest file your editors upload
and the longest import you run through the browser.

**The time zone in detail.** `index.php` sets UTC when `php.ini` has no `date.timezone`. The test fails only in that
case: a `php.ini` that sets `date.timezone`, even to UTC, is a decision and passes (`eZSetupTestTimeZone()`). The site
can also set its own time zone in `settings/site.ini`, `[TimeZoneSettings] TimeZone` (applied by the kernel on every
request), and `config.php` can call `date_default_timezone_set()`; the commented example is in
`config.php-RECOMMENDED`. The valid names are listed in the PHP manual's
[List of Supported Timezones](https://www.php.net/manual/en/timezones.php).

After editing `php.ini`, restart or reload what runs PHP: PHP-FPM, Apache with mod_php, or Velocity
(`php bin/php/console exp:velocity restart`). `php --ini` shows which files the command line PHP reads; the web PHP may
read others (PHP-FPM pools have their own `php_admin_value` lines). A change that "does not work" is most often a
change to the file the other PHP reads.

## 2.6 Databases

> **Supported databases (Exponential 6.0.x), in order of preference:** 1. SQLite 3 (the default) · 2. PostgreSQL ·
> 3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL · 7. Microsoft SQL Server and Azure SQL (more databases from 6.0.15:
> [Choosing a database](../help/choosing-a-database.md)). Details: [Database support](../help/database-support.md).

| Database | `DatabaseImplementation` and aliases (`settings/site.ini`, `[DatabaseSettings] ImplementationAlias[]`) | Minimum server version the wizard checks | Practical minimum |
|---|---|---|---|
| 1. SQLite 3 | `sqlite3` | 3.0.1 | 3.33 (`UPDATE ... FROM`) |
| 2. PostgreSQL | `pgsql`, `postgresql`, `ezpostgresql` | 8.0 | 13 (`pgcrypto` as a trusted extension); 13 to 19 tested |
| 3. MongoDB | `mongodb` | 4.0 | 6.0, with PHP 8.2 |
| 4. MariaDB | `mysqli`, `mysql`, `ezmysqli`, `ezmysql` | 4.1.1 | a release your vendor supports |
| 5. Oracle | `oracle`, `ezoracle` (from `extension/ezoracle/settings/site.ini.append.php`) | 19 | 19c |
| 6. MySQL | `mysqli`, `mysql`, `ezmysqli`, `ezmysql` | 4.1.1 | a release your vendor supports |

The minimum versions the wizard checks are those of `eZSetupDatabaseMap()` in `kernel/setup/ezsetupcommon.php`. They
are floors, not recommendations: run a version your vendor still supports. The practical minimums come from the
drivers; [Database support](../help/database-support.md#versions-checked-against-the-code) explains each one and lists
the versions seen working on the development server and in CI.

- **SQLite** is the default (`settings/setup.ini`, `[DatabaseSettings] DefaultType=sqlite3`) and needs no server: the
  database is one file under `var/storage/sqlite3/`. It is a full production database; see the
  [SQLite feature page](../features/6.0/sqlite-database.md).
- **PostgreSQL** needs the `pgcrypto` extension in the database (its `digest` function). The wizard tries to create
  it; when it cannot, it says so and asks for `CREATE EXTENSION pgcrypto;` by the database owner or a superuser.
- **MongoDB** and **Oracle**: see their pages, [MongoDB](../features/6.0/mongodb-database-support.md) and
  [SQLite and Oracle drivers](../specifications/6.0/database-drivers-sqlite-oracle.md).
- **MariaDB or MySQL**: the database must use UTF-8. When the database's character set differs from the one the
  wizard wants, the wizard stops with "The database [...] cannot be used, the setup wizard wants to create the site in
  [...] but the database has been created using character set [...]". Create the database with
  `CHARACTER SET utf8mb4` and this cannot happen.
- **Microsoft SQL Server and Azure SQL** (from 6.0.15): `sqlsrv` or `pdo_sqlsrv` from Microsoft, or `pdo_odbc` with
  Microsoft's ODBC Driver 17 or 18, or `pdo_dblib`; the database must exist, with a UTF-8 collation and
  `READ_COMMITTED_SNAPSHOT ON` ([SQL Server driver](../features/6.0/sqlserver-database-driver.md)).
- **Firebird 4 or 5** (from 6.0.15): `pdo_firebird` of **PHP 8.4 or later** and Firebird's client library; the database
  must exist, with `PAGE_SIZE 16384` and UTF8 ([Firebird driver](../features/6.0/firebird-database-driver.md)).
- **DuckDB** (from 6.0.15): PHP's `ffi` extension with `ffi.enable=true` in the web PHP, and DuckDB's C library
  `libduckdb` 1.5 or 2.0 ([DuckDB driver](../features/6.0/duckdb-database-driver.md)).
- **TiDB, Vitess and PlanetScale, SingleStore, Xpand, Aurora MySQL**: `mysqli`, as MySQL. **CockroachDB, YugabyteDB,
  Neon, Supabase, Aurora PostgreSQL**: `pgsql`, as PostgreSQL. Xpand, Aurora, Neon and Supabase are untested
  ([Choosing a database](../help/choosing-a-database.md)).
- **ODBC and MS Access** (data tables and imports, not a site): `pdo_odbc` or `odbc` and the database's ODBC driver;
  for Access files on Linux the MDBTools programs, on Windows the Access Database Engine x64
  ([ODBC](../features/6.0/odbc-database-driver.md), [MS Access](../features/6.0/ms-access-support.md)).

For a database server, create the database and a user that may create tables in it before you install; the
installers do not create databases or users. Choosing and tuning a database is the subject of
[chapter 9](09-databases.md).

## 2.7 Composer

Exponential installs with [Composer](https://getcomposer.org/) 2. Composer downloads the kernel's libraries (the
[Exponential Components](../features/6.0/expcomponents.md), since 6.0.15 Exponential's fork of the Zeta Components), the
extensions `composer.json` requires and, when you ask for it, Velocity. Without Composer, or without running it,
`vendor/` is missing and the site cannot start.

- Install it as described on [getcomposer.org/download](https://getcomposer.org/download/) and check with
  `composer --version`, which prints the Composer version and the PHP it runs with, for example
  `Composer version 2.8.12 2025-09-19 13:41:59` and `PHP version 8.5.11 (/usr/bin/php)`.
- `composer.json` lists the installer plugin `se7enxweb/exponential-legacy-installer` under `config.allow-plugins`.
  That setting exists since Composer 2.2; an older Composer 2 ignores it. Use a current Composer 2.
- Composer runs with the command line PHP. Its version and extensions are the ones Composer checks the `ext-*` and
  `php` requirements against.
- The development requirements are chosen to fit every supported PHP. `composer.json` has `require-dev`
  `"phpunit/phpunit": "^9.6 || ^10.5 || ^11.5 || ^12.0 || ^13.4"`, and Composer picks the PHPUnit that fits the PHP
  in use (9.6 on 8.0, 10.5 on 8.1, 11.5 on 8.2, 12 on 8.3, 13.4 on 8.4 and 8.5). This matters because the
  repository ships no `composer.lock`, and without a lock file Composer resolves `require-dev` even with `--no-dev`.
  The test suite itself needs PHPUnit 10 or later, so it runs on PHP 8.1 and later. The release tags `v6.0.13` and
  `v6.0.14` still ask for PHPUnit 13.0.0, which needs PHP 8.4.1; installing those tags on an older PHP is shown in
  [chapter 3](03-getting-the-code.md#33-installing-on-php-80-to-83).

`composer install` runs the script `legacy-scripts` afterwards (`post-install-cmd` and `post-update-cmd` in
`composer.json`), which is `php bin/php/ezpgenerateautoloads.php`: the class maps are generated for you.

## 2.8 Web server

| Option | PHP | When |
|---|---|---|
| **Exponential Velocity** (`qbix` engine) | 8.0+ | Recommended for every stage. Serves HTTP and HTTPS itself; no other web server needed. |
| Apache with `mod_rewrite` and PHP-FPM (or mod_php) | 8.0+ | The classic setup; shared hosting. The rewrite rules ship in `.htaccess_root`. |
| nginx, LiteSpeed, Caddy and others with PHP-FPM | 8.0+ | Any server that can rewrite a URL to `index.php`; listed in [Introducing Exponential](../INTRODUCING.md#the-traditional-options). |
| FrankenPHP (through `exp:velocity`) | the binary's own | Production-ready alternative engine. |
| PHP's built-in server (`exp:velocity start --engine=php`) | 8.0+ | Development only. |

None is needed during a kickstarter or console install; the setup wizard needs one, because it runs in the browser.
Setting each one up is the subject of [chapter 8](08-serving-the-site.md) and the
[Deploying guide](../guides/deploying.md).

## 2.9 Operating system notes

Exponential runs wherever PHP runs; the installation is plain files. The notes below cover the systems the
documentation and the code name. The package names are the ones Velocity's extension manifest
(`vendor/se7enxweb/exponential-velocity/build/extensions.json`) gives, which is what `exp:velocity ext install-hint`
prints.

### Red Hat Enterprise Linux 9, AlmaLinux 9, Rocky Linux 9

- The stock PHP of the AppStream repository is **8.0**, which runs Exponential under Apache, PHP-FPM or Velocity. The command
  from [PHP 8.0 support](../bc/6.0/php-8.0-support.md):

  ```bash
  dnf install php php-fpm php-mysqlnd php-gd php-intl php-mbstring php-xml php-pdo php-opcache
  ```

  `php-xml` brings `dom`, `simplexml`, `xsl` and `libxml`; `php-pdo` brings `sqlite3`; `php-common` (a dependency)
  brings `iconv`, `zlib`, `session` and `openssl`; `php-process` brings `pcntl`; `php-pgsql` adds PostgreSQL.
- Velocity needs no newer stream: it runs on the stock 8.0 from its release 0.0.4.54 (see
  [PHP 8.0 and Red Hat Enterprise Linux](#php-80-and-red-hat-enterprise-linux) below). For a newer PHP, switch to
  another AppStream module stream: `dnf module list php`, then `dnf module reset php`, `dnf module enable php:8.3`
  and `dnf distro-sync`. The streams `php:8.1`, `php:8.2` and `php:8.3` run both Exponential and Velocity.
- The Remi repository (`php:remi-8.x` module streams, or the parallel `php<XY>` packages under `/opt/remi`) provides
  every version from 8.0 to 8.6. PECL extensions (`php-pecl-redis`, `php-pecl-apcu`, `php-pecl-mongodb`) and `oci8`
  come from EPEL, Remi or the vendor.
- The service of the stock PHP-FPM is `php-fpm`; a Remi parallel install is `php<XY>-php-fpm`.

### PHP 8.0 and Red Hat Enterprise Linux

From release 0.0.4.54 (20 October 2026) Exponential Velocity runs on PHP 8.0 to 8.6: the engine's `composer.json`
requires `"php": ">=8.0"` (it was `>=8.1`), and nothing extra is needed on 8.0, no polyfill package and no
extension. Exponential's `composer.json` requires the engine at `~0.0.4.57`, so `composer install` on PHP 8.0
installs it too.

- **RHEL 9 and its rebuilds**: the default AppStream PHP 8.0 runs Velocity. The el9 rpm
  (`exponential-velocity-<release>-1.el9.noarch.rpm`) depends on `php-cli >= 8.0` and installs without enabling a
  module stream; a newer stream still works. Composer works the same way.
- **RHEL 8**: the default PHP there is 7.2. Enable the 8.0 stream (`dnf module enable php:8.0`) and use the phar or
  Composer; there is no el8 rpm.

What differs on PHP 8.0, and only this: AVIF image output needs PHP 8.1 (the image negotiation stops at WebP); the
dashboard's per-request memory peak needs PHP 8.2 (the column is empty); `$_FILES` has no `full_path`, as in PHP 8.0
itself; and a class declared with `eval()` that has static properties makes its worker get replaced after that
request (correct, and it costs one fork). The engine handles the rest itself, and its zygote runs on 8.0.
Extensions, systemd, SELinux and how to verify the installation: the engine's
[PHP 8.0 and Red Hat Enterprise Linux](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/rhel.md) page
and its [requirements](https://github.com/se7enxweb/exponential-velocity/blob/main/docs/requirements.md).

### Debian and Ubuntu

- The packages are named after the PHP version: `php<version>-<extension>`, for example `php8.3-intl`. The extensions
  Exponential needs are in `php8.3-xml` (`dom`, `simplexml`, `xsl`, `libxml`), `php8.3-mbstring`, `php8.3-intl`,
  `php8.3-common` (`iconv` and the other common extensions), `php8.3-sqlite3`, `php8.3-mysql` (`mysqli`),
  `php8.3-pgsql`, `php8.3-gd`, `php8.3-curl` and `php8.3-opcache`; `pcntl` is in `php8.3-cli`.
- Replace `8.3` with the version your release ships.
- The PHP-FPM service is `php<version>-fpm`, with its pools in `/etc/php/<version>/fpm/pool.d/`.
- The Velocity package is also published as a `.deb`; see
  [Velocity packages and binaries](../features/6.0/velocity-packages-and-binaries.md).

### Plesk

- Plesk installs each PHP version under `/opt/plesk/php/<version>/` (for example `/opt/plesk/php/8.5/bin/php`) next
  to the system's PHP. A domain uses the version chosen in its hosting settings; the command line `php` is the
  system's. Run Composer and the console with the domain's PHP.
- The bundled extensions ship with Plesk's PHP and are switched on under **Tools & Settings > PHP Settings**; PECL
  extensions are installed with `/opt/plesk/php/<version>/bin/pecl install <extension>`.
- Each domain has its own PHP-FPM pool in `/opt/plesk/php/<version>/etc/php-fpm.d/<domain>.conf`, run by the service
  `plesk-php<XY>-fpm` (for example `plesk-php85-fpm`), not by `php-fpm`. After a PHP change, reload that one.
  `exp:velocity deploy` finds it by itself (`settings/velocity.ini`, `[DeploySettings] PhpFpmService=auto` looks in
  `/opt/plesk/php/*/etc/php-fpm.d`, `/etc/php-fpm.d`, `/etc/php/*/fpm/pool.d` and `/etc/opt/remi/php*/php-fpm.d`).

### Other systems

The Velocity manifest also knows Alpine (`apk`), FreeBSD (`pkg`), macOS (Homebrew) and Windows. The kernel's setup
tests have Windows paths for ImageMagick (`convertim.exe`, `convert.exe`), but this book is written for Linux.

Exponential runs on almost any operating system with PHP 8.0 or later (PHP 7.4 usable without support) and a web server. [Operating system
support](../help/os-support.md) sorts them into tiers (tested here, known to work, expected to work, not possible
today), from the Linux distributions, the BSDs, macOS and Windows to IBM i, Haiku and the 8-bit machines, and lists
the web servers and PHP SAPIs.

## 2.10 Memory, CPU and disk

The documentation gives few hard numbers, and this book does not invent others. What it does state:

| Item | Value | Source |
|---|---|---|
| PHP `memory_limit` | at least 64M | `settings/setup.ini`, `[memory_limit] MinMemoryLimit` |
| One Velocity worker | about 10 MB of private memory (measured) | [Velocity web server](../features/6.0/velocity-web-server.md) |
| Velocity pool | `Workers=4` shipped (`settings/velocity.ini`); the engine's own default is what fits in RAM, at most 8 per core and 64, never fewer than 4 | `settings/velocity.ini`, [Velocity web server](../features/6.0/velocity-web-server.md) |
| A MongoDB installation | RAM 512 MB minimum, 2 GB recommended; disk 2 GB minimum, 10 GB recommended | [MongoDB kernel support](../bc/6.0/MONGODB_KERNEL_SUPPORT_EXPANSION.md), section 24.1 |

Disk use grows with `var/storage` (uploaded files and image variations), `var/cache` and `var/log`; the database
grows with the content. Measure a running site rather than guessing: the [benchmark](../features/6.0/benchmark.md)
command times pages, and Velocity's [control panel](../features/6.0/velocity-control-panel.md) shows memory use.
Read Velocity's memory as the control panel shows it, the proportional set size (PSS) of the parent and its workers:
the resident set size of each forked worker counts the memory they share again and again, and adds up to far more
than the machine really uses.

**Environment variables.** Exponential reads a few environment variables, listed in [Environment variables](../guides/environment-variables.md). One of them, `EXP_DEMO_MODE=1`, marks an installation as a public demo ([Demo mode](../bc/6.0/demo-mode.md)); a production server must not set it for any process of a real site.

## References

In this repository:

- [Installation overview](../INSTALL.md), section 2.
- [Database support](../help/database-support.md) and [Operating system support](../help/os-support.md).
- [PHP 8.0 support](../bc/6.0/php-8.0-support.md) and [PHP 8 support](../bc/6.0/php8.md).
- [SQLite database support](../features/6.0/sqlite-database.md),
  [SQLite 3 driver](../specifications/6.0/sqlite3-database-driver.md),
  [MongoDB](../features/6.0/mongodb-database-support.md),
  [SQLite and Oracle drivers](../specifications/6.0/database-drivers-sqlite-oracle.md),
  [Database drivers, September 2026](../specifications/6.0/database-drivers-2026-09.md).
- [Velocity engines](../bc/6.0/velocity-engines.md), [Velocity web server](../features/6.0/velocity-web-server.md),
  [Velocity packages and binaries](../features/6.0/velocity-packages-and-binaries.md).
- [Deploying](../guides/deploying.md).
- [Quality checks](../features/6.0/quality-checks.md) and [Continuous integration](../specifications/6.0/continuous-integration.md):
  how PHP 8.0 is tested.
- Code: `composer.json`, `settings/setup.ini`, `settings/site.ini` (`[SetupSettings]`), `kernel/setup/ezsetuptests.php`,
  `kernel/setup/ezsetupcommon.php`, `design/standard/templates/setup/tests/`,
  `vendor/se7enxweb/exponential-velocity/composer.json`.

External:

- PHP: [supported versions](https://www.php.net/supported-versions.php),
  [installation and configuration](https://www.php.net/manual/en/install.php),
  [php.ini directives](https://www.php.net/manual/en/ini.list.php),
  [file uploads](https://www.php.net/manual/en/ini.core.php#ini.file-uploads),
  [List of Supported Timezones](https://www.php.net/manual/en/timezones.php),
  [PHP 8.0 migration](https://www.php.net/manual/en/migration80.php).
- PHP extensions: [DOM](https://www.php.net/manual/en/book.dom.php), [XSL](https://www.php.net/manual/en/book.xsl.php),
  [intl](https://www.php.net/manual/en/book.intl.php), [mbstring](https://www.php.net/manual/en/book.mbstring.php),
  [SQLite3](https://www.php.net/manual/en/book.sqlite3.php), [mysqli](https://www.php.net/manual/en/book.mysqli.php),
  [PostgreSQL](https://www.php.net/manual/en/book.pgsql.php), [GD](https://www.php.net/manual/en/book.image.php),
  [MongoDB](https://www.php.net/manual/en/book.mongodb.php), [OCI8](https://www.php.net/manual/en/book.oci8.php),
  [Sockets](https://www.php.net/manual/en/book.sockets.php), [PCNTL](https://www.php.net/manual/en/book.pcntl.php).
- Composer: [download](https://getcomposer.org/download/),
  [allow-plugins](https://getcomposer.org/doc/06-config.md#allow-plugins).
- PHPUnit: [supported versions](https://phpunit.de/supported-versions.html).
- Velocity on Packagist: [se7enxweb/exponential-velocity](https://packagist.org/packages/se7enxweb/exponential-velocity).
- Remi repository: [rpms.remirepo.net](https://rpms.remirepo.net/).

[Contents](README.md) · Previous: [1. Introduction](01-introduction.md) · Next: [3. Getting the code](03-getting-the-code.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../help/partners/partners-start-here.md) and [How to apply](../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
