# Class overrides from extensions: kernel, Composer and extension classes

This page is for developers and administrators who need to change how one class behaves without editing the file
that ships it: a kernel class, a class of a library installed by Composer in `vendor/`, or a class of another
extension. It first explains how Exponential finds its classes, then how an override works, which copy wins when
there are several, and how to check the result.

An override needs no declaration. You put a copy of the class, with the same name, in one of your active extensions,
and the autoload scan finds it. No `composer.json` changes, no settings file, no manifest.

## Contents

1. [How Exponential finds a class](#1-how-exponential-finds-a-class)
2. [Make an override](#2-make-an-override)
3. [What counts as an override](#3-what-counts-as-an-override)
4. [Which copy wins](#4-which-copy-wins)
5. [The state file and changed files](#5-the-state-file-and-changed-files)
6. [Check it: the doctor](#6-check-it-the-doctor)
7. [Velocity, the engine archive and OPcache](#7-velocity-the-engine-archive-and-opcache)
8. [Switch it off](#8-switch-it-off)

## 1. How Exponential finds a class

PHP asks the registered autoloaders, in order, for a class it does not know yet. Exponential has these files:

| File | Made by | Holds |
|------|---------|-------|
| `autoload/ezp_kernel.php` | `php bin/php/ezpgenerateautoloads.php -k` | every class of `kernel/` and `lib/` |
| `var/autoload/ezp_extension.php` | `php bin/php/ezpgenerateautoloads.php -e` | the classes of the extensions, except names the kernel already has |
| `var/autoload/ezp_override.php` | `php bin/php/ezpgenerateautoloads.php -o` | the overrides: class name => the file in an extension that replaces it |
| `var/autoload/ezp_override_state.php` | the same `-o` run | what the override scan found (section 5) |
| `vendor/composer/autoload_*.php` | Composer | the classes of the libraries in `vendor/` |

When `index.php`, a script or Velocity starts, `autoload.php` sets up the loaders. The queue then is:

```
1. expOverrideAutoloader::load        the override array; only when there are overrides and they are switched on
2. Composer's ClassLoader             the libraries in vendor/ (class map, PSR-4, PSR-0)
3. expAutoloadRenamedClassViews       old names of renamed classes
4. ezpAutoloader::autoload            the kernel array, the extension array (and the override array again)
5. ezcBase::autoload                  Zeta components, where enabled
```

The first loader that knows the class loads it. Composer registers itself in front of the loaders before it, so
without step 1 a class Composer knows could never be replaced. The override loader goes in front of Composer, and it
answers only for the classes in the override array. For any other class it returns after one array lookup.

An installation without overrides has no step 1: the loader is registered only when
`var/autoload/ezp_override.php` names at least one class.

## 2. Make an override

1. Copy the class into an active extension, under any folder the scan reads (`classes/` is usual), with the same class
   name and namespace. For example, to replace `Smarty\Compiler\Template` of the Smarty library:

   ```
   extension/acme_fixes/classes/overrides/Template.php
   ```

   ```php
   <?php
   namespace Smarty\Compiler;

   class Template
   {
       // the library's code, with your change
   }
   ```

2. Make sure the extension is active (`ActiveExtensions[]` or a siteaccess's `ActiveAccessExtensions[]`).

3. Generate the override array, or deploy, which does it for you:

   ```bash
   php bin/php/ezpgenerateautoloads.php -o
   ./console exp:velocity deploy --allow-root-user
   ```

   The scan reports each override: `Class Smarty\Compiler\Template in file extension/acme_fixes/... will override the
   Composer class file: vendor/smarty/smarty/src/Compiler/Template.php (smarty/smarty v5.x)`.

4. Check it:

   ```bash
   ./console exp:autoload:overrides list
   ./console exp:autoload:overrides explain 'Smarty\Compiler\Template'
   ```

`EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` must be `true` in `config.php` for overrides to load (section 8).

**In the admin:** Setup, RAD tools, Kernel override wizard (`setup/kerneloverride`) writes a complete override
extension. It finds kernel classes and Composer classes: the classes of Composer's class map by part of their name or
path, and any other Composer class by its exact namespaced name (the same PSR-4 and PSR-0 lookup as the scan). A
kernel class goes to `kernel_override/<file>`, a Composer class to `vendor_override/` followed by its path under
`vendor/`, never to the extension's own `vendor/`. The page shows the doctor's report (section 6) for the
installation. Setup, System information shows the number of overrides and skipped copies.

German version: [Klassen-Overrides aus Erweiterungen](../../../ger-de/funktionen/6.0/klassen-overrides-aus-erweiterungen.md).

## 3. What counts as an override

The scan reads the **active extensions only**: the global `ActiveExtensions` (with the required extensions and the
global `ActiveAccessExtensions`), and the `ActiveAccessExtensions` of every siteaccess. A copy of a class left in an
extension nobody uses never replaces anything. If the active extensions cannot be read from the settings, the scan
writes no override at all and says so; it never falls back to every extension folder.

A class declared in an active extension is an override when:

- **its name is in the kernel array**: it replaces the kernel's class. As before 6.0.15.
- **Composer knows it**: it replaces the library's class. The scan looks the class up the way Composer would, in
  Composer's generated maps, which it only reads: the class map first, then the PSR-4 prefixes from the longest to
  the shortest (each directory of a prefix in turn, the first file that exists), then PSR-0. With an authoritative
  class map (`composer dump-autoload --classmap-authoritative`) only the class map counts.
- **another active extension declares it too**: extension over extension (section 4).

Never an override:

- **Anything in an extension's own `vendor/`.** Those are libraries bundled with the extension, often the same
  packages as the root `vendor/`. They stay in the extension array, as before.
- **A class Composer loads from the same extension.** An extension installed by Composer with an `autoload` section
  of its own does not override itself.
- **A class in a vendor namespace that Composer has no file for** (`Acme\NewThing` next to the `Acme\` library). It is
  a new class, and stays in the extension array.
- **A conditional declaration of a Composer or extension class** (`if ( !class_exists( 'X' ) ) { class X {} }`), such
  as a polyfill. For a kernel class, any declaration counts, as before.

An override that comes from a siteaccess's `ActiveAccessExtensions` applies to every siteaccess: the arrays are
global for the installation.

## 4. Which copy wins

When more than one active extension carries the same class, **the first registered copy wins**. Two copies are not an
error. The later copies are skipped, the generator prints a notice naming the winner, every skipped copy and the rule
that decided, and the state file keeps the list.

"First registered" is exact:

1. The global active extensions, in the order `eZExtension::activeExtensions()` gives them at runtime: the required
   extensions, then `ActiveExtensions` as written in `site.ini` (with the usual override merging), then the global
   `ActiveAccessExtensions`. With `ExtensionOrdering=enabled`, the order sorted by the dependencies in
   `extension.xml`, exactly as at runtime.
2. Then the `ActiveAccessExtensions` of each siteaccess, in `[SiteAccessSettings] AvailableSiteAccessList` order, each
   list as written. An extension already seen keeps its earlier place.
3. Inside one extension, of two files that declare the same class, the lower path in byte order.

The same order applies to kernel, Composer and extension classes. For a class two extensions declare that neither the
kernel nor Composer has, the extension array walks the extensions in the same order and names the winner, so the
override array does not repeat it. The extension array also uses this order for every class: active extensions first,
then the siteaccess extensions, then the inactive ones by name.

Reordering, activating or deactivating an extension can change the winner. The scan prints a notice when it does,
and the doctor shows it until the next generation.

## 5. The state file and changed files

Every `-o` run writes `var/autoload/ezp_override_state.php` next to the override array. It is generated: do not edit
it. Per override it holds:

- the kind (`kernel`, `vendor` or `extension`), the winning file and its extension;
- the file it replaces, that file's SHA-1, and its package and version (`se7enxweb/exponential` for `kernel/` and
  `lib/`, the package from `vendor/composer/installed.json` for a library, the extension and its `extension.xml`
  version for an extension class);
- the skipped copies, each with the rule that skipped it;
- the hash of the override array, and what changed since the run before (replaced files, winners).

When a file an override replaces has changed since the last generation, after a library update or a kernel upgrade,
the generator prints a **warning**: the class, the override file, and the old and new version. Review your override:
it was written against the old file. A warning never stops the generator, the deploy or the doctor.

## 6. Check it: the doctor

```bash
./console exp:autoload:overrides check            # every check; exit 1 only on FAIL
./console exp:autoload:overrides check --quick    # without the scan of inactive extensions
./console exp:autoload:overrides list             # the overrides and the skipped copies
./console exp:autoload:overrides explain eZINI    # which loader answers for a class, and why
```

`check` prints one line per finding: `INFO`, `NOTICE`, `WARNING`, `PASS` or `FAIL`.

| Check | Level |
|-------|-------|
| each override: class, file, extension, replaced file, package and version | INFO |
| skipped copies, with the rule; a winner that changed at the last generation | NOTICE |
| a replaced file whose checksum changed; an override array that does not match its state file, or has none | WARNING |
| overrides left in inactive extensions, which the scan no longer takes (after an upgrade from an earlier 6.0) | INFO |
| an override file inside the engine archive `dist/engine.phar` | FAIL |
| a kernel class name in Composer's class map (Composer would load it before the kernel and every override) | FAIL |
| the override loader is not the first autoloader | FAIL |
| an overridden class that `opcache.preload` declares | FAIL |
| `.autoloadignore` lines that name a path that does not exist | NOTICE |

`./console exp:velocity deploy` generates the override array after the other autoload arrays and runs
`check --quick`: a FAIL stops the deploy, a warning is printed and the deploy goes on. With
`EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` off, both steps are skipped.

## 7. Velocity, the engine archive and OPcache

- **Velocity** loads the override array once, in the parent's warm-up, as it does every autoload array, and every
  worker inherits it. After a change, restart it; `exp:velocity deploy` does. The doctor prints the hash of the
  array, and `expOverrideAutoloader::hash()` gives the hash a running process loaded. Exponential's warm-up registers
  `var/autoload/ezp_override.php` with Velocity: when the file is rewritten after the warm-up and the server is not
  restarted, Velocity logs `warm-up stale: ...` (checked every ten seconds, at most once per new content) until it is
  restarted.
- **The engine archive** (`EXP_ENGINE_PHAR`) holds `kernel/`, `lib/` and `autoload/` only. Overrides live in extensions
  and are always loaded from disk, so they work under the archive. A kernel class replaced by an override is never
  read from the archive.
- **`opcache.preload`**: a preloaded class can never be replaced in that process. Generate a preload list after the
  overrides, from the final arrays; the doctor reports an overridden class that is preloaded.

## 8. Switch it off

`EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` in `config.php` is the one switch, for kernel, Composer and extension overrides
alike. `true` loads the overrides; `false` or not defined loads none, and the queue is exactly the one before 6.0.15.
An empty override array is the normal state of an installation without overrides.

To take one override away, remove the copy from the extension, or deactivate the extension, and generate again
(`php bin/php/ezpgenerateautoloads.php -o`, or deploy).

See also: [Extensions in more than one folder](additional-extension-directories.md),
[Setup > Extensions: loading order](extension-loading-order.md), [Extending Exponential](../../EXTENDING.md),
[what changed for existing installations](../../bc/6.0/autoload-overrides.md).
