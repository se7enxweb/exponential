# Twig templates: versions, upgrades and compatibility

This page is for operators and site builders who install, upgrade or move an installation that uses `.twig`
templates. It says which Twig 3 version runs on which PHP version, what Composer installs, what happens when Twig is
missing, what to watch when Twig or PHP is upgraded, and what is special under Exponential Velocity. Everything was
checked on 22 December 2026 against Packagist's package data and Composer 2.11.4 (earlier checks of 29 October 2026
against a development installation are marked); where something was not run, the page says so.

## Which Twig for which PHP

Composer installs Twig 3 with the rest of the installation, through the metapackage
`se7enxweb/exponential-php-floor` that the kernel's `composer.json` requires (`~1.0.9 || ~1.1.16 || ~1.2.16 ||
~1.3.17`). Composer picks the floor release that matches the PHP version it runs with, and that release requires the
Twig package for that PHP line:

| PHP | Exponential | Floor release | Twig package | Installed on 22 December 2026 |
|---|---|---|---|---|
| 8.4 and later | supported | 1.3.20 | `twig/twig` `^2.16.6 \|\| ^3.31.1 \|\| ~3.19.2` | `twig/twig` 3.32.1 |
| 8.1 to 8.3 | supported | 1.2.18 | `twig/twig` `^2.16.6 \|\| ^3.31.1 \|\| ~3.19.2` | `twig/twig` 3.32.1 |
| 8.0 | supported | 1.1.19 | `se7enxweb/twig` `~2.16.7 \|\| ~3.19.4` | `se7enxweb/twig` 3.19.4 |
| 7.4 | usable without support | 1.0.12 | `se7enxweb/twig` `~2.16.7 \|\| ~3.11.7` | `se7enxweb/twig` 3.11.7 |

Every version in the last column carries the fixes of Twig 3.32.1 for the four advisories published on 21 December
2026 (CVE-2026-156285 to CVE-2026-156288: the `autoescape` strategy of embedded blocks and of macros, and two sandbox
fixes). Composer's security blocking stays on (the default, which the project keeps on for every PHP version): the
kernel's `composer.json` records the four advisories with the 7x fork releases that fix them
(`config.policy.advisories.ignore-id`, `config.audit.ignore`), and Composer refuses every earlier Twig. Checked on 22
December 2026 with Composer 2.11.4 and the kernel's own `composer.json`, resolved under each PHP from 7.4 to 8.6: the
versions above, and Smarty 5.9.5 on every one. A floor release older than x.y.3 installs no Twig; `composer update`
moves to the current one.

**Why `twig/twig` is not in the kernel's own `composer.json`.** Each upstream Twig line states the PHP it needs
(Packagist's data for `twig/twig`, read 22 December 2026):

| Twig line | Needs PHP | Newest release of the line |
|---|---|---|
| 3.0 to 3.11 | 7.2.5 or later | 3.11.3 (7 November 2024) |
| 3.12 to 3.19 | 8.0.2 or later | 3.19.0 (29 January 2025) |
| 3.20 to 3.32 | 8.1 or later | 3.32.1 (21 December 2026) |

Upstream `twig/twig` before 3.32.1 is affected by security advisories, and every release that fixes them needs PHP
8.1. With security
blocking on, a single `twig/twig` requirement therefore finds nothing to install on PHP 8.0 and 7.4. Composer said so
on PHP 8.0.30 for `twig/twig` `^3` (29 October 2026, when 3.30.0 was the newest release):

```
Problem 1
  - Root composer.json requires twig/twig ^3 -> satisfiable by twig/twig[v3.27.0, ..., v3.30.0].
  - twig/twig[v3.27.0, ..., v3.30.0] require php >=8.1.0 -> your php version (8.0.30) does not satisfy that requirement.
```

The project's fork `se7enxweb/twig` carries three lines, each with the fixes of Twig 3.32.1 (CVE-2026-156285 to
CVE-2026-156288) backported together with the upstream regression tests, and the same `Twig\` classes:

| Fork line | For | Newest release |
|---|---|---|
| 3.19 | PHP 8.0 and later | 3.19.4 (21 December 2026) |
| 3.11 | PHP 7.2.5 to 7.4 | 3.11.7 (21 December 2026) |
| 2.16 | the Twig 2 line of the Exponential Platform 2.5 generation | 2.16.7 (21 December 2026) |

It declares that it replaces `twig/twig`, so the floor requires it on PHP 7.4 and 8.0 only; on PHP 8.1 and later the
floor installs upstream `twig/twig`.

**Do not add `twig/twig` to an installation that runs on PHP 7.4 or 8.0.** Required next to the fork, `twig/twig`
makes Composer apply the `twig/twig` advisories to `se7enxweb/twig`, and the installation no longer resolves:

```
Problem 1
  - Root composer.json requires se7enxweb/twig ~3.19.4, found se7enxweb/twig[v3.19.4] but these were not loaded, because they are affected by security advisories (...)
```

On PHP 8.1 and later, a `twig/twig` requirement of your own is harmless as long as it allows `^3.32.1`.

**Platforms that keep the fork on PHP 8.1 and later.** Exponential Platform Legacy 3.x requires `se7enxweb/twig`
`~3.19.4` on every PHP version (since 3.3.44.22), and 4.6.x allows it (`~3.11.7 || ~3.19.4`, since 4.6.23.15); the 2.5
generation takes `se7enxweb/twig` `^2.16.7`. The history of the floor and these platforms: Floor 1.2.3, 1.2.4, 1.3.3 and 1.3.4
required `twig/twig` `^3.27` only, which the fork cannot meet, so Composer fell back to the kernel release v6.0.14 for
3.x on PHP 8.1 to 8.3 and found no installable set for 3.x or 4.6.x on PHP 8.4 and later. Floor 1.2.5 and 1.3.5
require `twig/twig` `^3.27 || ~3.19.1`: the fork, which replaces `twig/twig` 3.19.1, meets the second half; upstream
`twig/twig` 3.19 never does, as its security advisories block it. Without such a platform Composer still installs
`twig/twig` 3.27 or later. Checked with Composer 2.10.3, security blocking on, on 31 October 2026: the kernel alone on
PHP 8.1 to 8.6 installed `twig/twig` 3.30.0, and 3.x on PHP 8.1 the kernel's current code with `se7enxweb/twig` 3.19.1.
Floor 1.2.13 and 1.3.13 and later require `^2.16.6 || ^3.31.1 || ~3.19.2`; since the advisories of 21 December 2026
that resolves to `twig/twig` 3.32.1 or a fixed fork release.

The bridge compiles templates in Twig's `use_yield` mode and marks its nodes as yield-ready, which Twig offers from
3.9 on, so it needs Twig 3.9 or later; every Twig the floor installs is later than that.

What was run for this page: rendering `.twig` on PHP 8.5 with Twig 3.30.0 (every example of these guides, 29 October
2026); `php -l` of every file of the Twig bridge (`lib/twig/classes/`, `lib/templatebridge/classes/`) on PHP 7.4.33 and
8.0.30, which passed; installing the fork on both, alone and next to `twig/twig` (the second fails as shown); on 22
December 2026, the kernel's `composer.json` resolved with Composer 2.11.4 under PHP 7.4, 8.0, 8.1, 8.2, 8.3, 8.4, 8.5
and 8.6 (the table above). `./console exp:template:engines` reports Twig 3.32.1 on PHP 8.5.

## Installing Twig in its own directory

When the installation's Composer set-up has no Twig (or to try another Twig version), install it in a directory of its
own and tell the bridge where it is:

```bash
mkdir -p var/lib/twig-vendor && cd var/lib/twig-vendor
composer require twig/twig:^3.32.1          # PHP 8.1 and later
# composer require se7enxweb/twig:~3.19.4   # PHP 8.0 (the fork alone, without twig/twig)
# composer require se7enxweb/twig:~3.11.7   # PHP 7.4
```

```ini
# settings/override/twig.ini.append.php
[TwigSettings]
LibraryPath=var/lib/twig-vendor
```

`LibraryPath` may name a Composer directory (with `vendor/autoload.php`) or the `twig/twig` package itself (with
`src/Environment.php`). It is read only when the installation's own Composer autoload has no Twig. The tests read the
environment variable `TWIG_LIBRARY_PATH` the same way.

Check the result:

```bash
./console exp:template:engines
```

```
AVAILABLE    tpl (Exponential templates) Exponential 6.0.15stable
AVAILABLE    stpl (Smarty templates) Smarty 5.9.5
AVAILABLE    twig (Twig templates)  Twig 3.32.1
             endings .html.twig .twig; settings settings/twig.ini [TwigSettings]; security policy on; compiled var/site/cache/twig/compile-secure
PASS 3 engines available
```

## When Twig is not installed

Nothing breaks that does not use Twig:

- `.tpl` and `.stpl` templates render as before; the template system does not load Twig until a `.twig` is rendered.
- A `.twig` that a page reaches prints nothing in its place, and the error `Twig 3 not found: install twig/twig with
  Composer or set [TwigSettings] LibraryPath in twig.ini` is written to the debug output and `var/log/error.log`; with
  the debug output on, the page carries `<!-- twig: the Twig library is not available (...) -->` where the template
  would have been.
- `./console exp:template:engines` lists `twig` as `UNAVAILABLE ... library not found`, prints `FAIL an engine is not
  available` and exits with 3.
- `./console exp:template:check` reports `UNAVAILABLE twig` and every `.twig` as `SKIP`, never as a pass, and exits
  with 3 unless `--allow-missing-engine` is given.
- Operators and template functions written for the template system have no Twig dependency: an extension's operator
  works in `.tpl` with or without Twig.

So a design can ship `.twig` templates and an installation can switch Twig off by removing it: the `.twig` parts go
blank and say why in the log. Keep `.tpl` versions of anything that must never go blank (the converter writes them:
`exp:template:convert:twig-to-tpl`).

## Upgrading Twig

Twig 3 keeps backward compatibility within the major version, and deprecations are announced before removal. When
Composer moves to a newer Twig 3:

1. Clear the compiled templates: `./console exp:ezcache --clear-id=twig` (also part of `--clear-tag=template`). The
   compiled class names include Twig's version, so stale classes are never loaded, but they stay on disk until
   cleared.
2. Check every design for deprecations the new version reports:
   `./console exp:template:check --design-dir=<dir> --engine=twig --deprecations`
   (rule `TWIG-DEPRECATION-001`).
3. Under Velocity, restart the workers (`./console exp:velocity restart`), which keep the old Twig classes loaded.

Upgrading PHP works the same way: the compiled class names include the PHP major and minor version, so a template is
compiled again for the new PHP on its first request.

## Upgrading Exponential

The Twig bridge is part of the kernel library (`lib/twig/`, `lib/templatebridge/`, `settings/twig.ini`); it is
upgraded with the kernel. After an upgrade:

- clear the template caches (`./console exp:ezcache --clear-tag=template`): the compiled stubs, the generated
  template-function files in `<cache directory>/twig/functions/` and the compiled `.twig` classes;
- keep your settings in `twig.ini.append.php` files; never edit `settings/twig.ini`;
- read the 6.0.x changelog for changed defaults of `[TwigSettings]`, in particular the sandbox lists.

## Velocity

Exponential Velocity runs PHP in persistent workers; Twig benefits from that and needs to know three things about it.

- **One environment per worker.** The Twig environment is built once per worker and per design chain, and under
  Velocity every operator and template function is registered as a Twig filter or function when it is built. Under
  PHP-FPM, which starts every request afresh, only the names a template uses are resolved.
- **Compiled templates stay in memory.** A compiled `.twig` is a PHP class. The class name holds the file's
  modification time, the siteaccess and the locale (constant translations are compiled into the class), the Twig
  version and the PHP version. A changed file gets a new class on the next request, in every worker, without a
  restart. Old classes stay loaded until the worker ends; that is a little memory, not a correctness issue.
- **Cache permissions.** Velocity's workers usually run as root, PHP-FPM as the site's user. Compiled templates are
  written with the umask the installation uses for its other cache files (`eZFile::creationUmask()`, from
  `[FileSettings] StorageDirPermissions` and `StorageFilePermissions`), so a directory a Velocity worker creates in
  `<cache directory>/twig/` stays writable for PHP-FPM. Before this was so (it is part of 6.0.15), a template compiled
  first by a root worker could leave a directory PHP-FPM could not write, and the next template compiled into it
  failed with `Unable to write in the cache directory` (the page printed nothing in its place). If you see that
  message after an upgrade, clear the compiled templates once: `./console exp:ezcache --clear-id=twig`.

After changing `twig.ini` (the sandbox lists, `Autoescape`, `Security`), restart Velocity: the workers built their
environment with the old settings. A deploy with `./console exp:velocity deploy` does that.

## Compatibility of templates

- **`.twig` and `.html.twig`** are both rendered (`[TwigSettings] TemplateSuffixList[]`); `.html.twig` exists for
  templates shared with Symfony-style projects. The longer ending is matched first, so `a.html.twig` is always a Twig
  template named `a.html.twig`.
- **Templates from Symfony or Platform projects** use Twig functions those frameworks add (`path()`, `asset()`,
  the platforms' field-rendering functions, `form_*`); Exponential does not have them. Replace them with the template system's
  operators and functions (`ezurl`, `ezdesign`, `attribute_view_gui`); see the
  [side-by-side page](../help/template-language/tpl-twig-smarty-side-by-side.md).
- **The sandbox** refuses some of Twig's own tags and filters by default ([Security](twig-templates-security.md));
  templates from elsewhere often use `filter`, `map` or `spaceless`.
- **Converted templates** are written for `Autoescape=disabled` and the sandbox on, the defaults.

## Related

- [Twig templates](../features/6.0/twig-templates.md) (settings and installing)
- [twig.ini [TwigSettings]](../examples/ini-settings/twig/TwigSettings.md): every setting with its default, and [the stub operator exp_twig_render](../examples/template-operators/exp_twig_render.md)
- [Debugging Twig templates](twig-templates-debugging.md)
- [Velocity engines](../bc/6.0/velocity-engines.md)
- [Why Exponential supports PHP 7.4](../help/why-exponential-supports-php-7-4.md)
- [PHP 8.0 support](../bc/6.0/php-8.0-support.md)
