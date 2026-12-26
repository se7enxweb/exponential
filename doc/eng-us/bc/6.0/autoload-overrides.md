# Autoload overrides: what changed for existing installations (6.0.15)

The kernel override scan (`php bin/php/ezpgenerateautoloads.php -o`) has grown into overrides for the whole
installation. The guide is [Class overrides from extensions](../../features/6.0/autoload-overrides.md). For an
installation that has no override, nothing changes: the arrays it generates are the same, and the autoloader queue is
the same.

German: [Klassen-Overrides aus Erweiterungen: was sich für bestehende Installationen ändert](../../../ger-de/bc/6.0/klassen-overrides-aus-erweiterungen.md).

## What changed

1. **The override scan reads active extensions only.** Before, it read every folder under the extension roots, active
   or not. A copy of a kernel class left in an inactive extension is no longer an override. If you relied on one, put
   the extension in `ActiveExtensions` (or a siteaccess's `ActiveAccessExtensions`). `./console exp:autoload:overrides
   check` lists the overrides inactive extensions still carry.
2. **If the active extensions cannot be read, no override is written**, with a warning, instead of reading every
   folder.
3. **The order is defined.** Of two copies of one class, the first registered wins: the global active extensions,
   then each siteaccess's `ActiveAccessExtensions` in `AvailableSiteAccessList` order, then the lower path inside one
   extension. The extension array (`-e`) uses the same order before the inactive extensions. Two copies are a notice,
   never an error.
4. **Composer classes and other extensions' classes can be overridden** under the existing
   `EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` switch. Classes in an extension's own `vendor/` are never overrides.
5. **A new loader, `expOverrideAutoloader`, is registered in front of Composer** when the switch is on and the override
   array names a class. Without overrides it is not registered.
6. **`var/autoload/ezp_override_state.php`** is written next to the override array, with the checksum of every file an
   override replaces. A changed file is a warning in the generator, `exp:velocity deploy` and the doctor; it never
   blocks.
7. **`exp:velocity deploy`** generates the override array (after `--kernel`'s kernel array) and runs
   `./console exp:autoload:overrides check --quick`. A FAIL stops the deploy. Both steps are skipped when
   `EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE` is off.

## What to do

- Run `./console exp:autoload:overrides check` once after the upgrade. An override array written by an earlier
  version has no state file; regenerate it with `php bin/php/ezpgenerateautoloads.php -o` (or deploy).
- Nothing else: no setting, no `composer.json` change.
