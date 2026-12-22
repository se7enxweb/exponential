---
title: New site installation into the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Path B of the Exponential Platform Multi-Kernel Bridge - a fresh Exponential Platform project (Platform Legacy with the Exponential 6 kernel, or DXP for Symfony only) with the MKB and a bridge and profile from day one: choose the distribution and the release of the line, require the bundle and a bridge, plan and add the instance, check it, run its tools and cron through the platform, the optional shared layer and imports, and rollback.
keywords: new site, new installation, Path B, install, composer create-project, exponential-platform-legacy, exponential-platform-dxp-skeleton, exponential:kernel:add, bridge, profile, 1.4.0.0, 1.3.0.0, 1.2.0.0, 1.1.0.0, 1.0.0.0, mkb-install, exponential:kernel:run, hub, SQLi Import
type: guide
---
# New site installation (Path B)

[MKB guide](README.md) · Other path: [Migrating an existing site](migrating-an-existing-site.md) · Details: [Installing on each platform line](installing.md)

## Which path am I on?

| You have today | You want | Your path |
|---|---|---|
| A running site in WordPress, Drupal, Joomla, Laravel, CodeIgniter, a Symfony app, Plone, a Python or Ruby app, any HTTP app, or an older Exponential site | Exponential Platform in front of it now, the content in Exponential step by step, and in the end (optionally) pure Exponential without the MKB | **[Path A: migrate an existing site](migrating-an-existing-site.md)** |
| Nothing yet (a new project) | A new Exponential Platform site with the MKB and one or more foreign kernels (a WordPress blog, a Laravel shop ...) from day one | **[Path B: new site installation](new-site-installation.md)** |
| An existing Exponential Platform project | Add a foreign kernel to it | [Path B](new-site-installation.md), from step 3 |

Path A has three stages. You may stop at any stage and stay there as long as you like:

```
Stage A1  run the existing site unchanged behind Exponential Platform (MKB bridge + profile)
   |          rollback: exponential:kernel:remove <name> --yes  (keeps every file and table)
Stage A2  import its content into Exponential in repeatable stages (SQLi Import: dry run, run, report, retry, undo)
   |          rollback per stage: ./console ext:sqliimport:undo <run> --wait ; route back with exponential:kernel:route:add
Stage A3  pure Exponential: remove the instance, the bridge and (optionally) the bundle — MKB no longer required
```

## What you need to know first (both paths)

### The release for your platform line

The bundle and the six bridges carry the same number per line; the profiles are `1.0.0.0` for every line. Tags have
no `v` prefix.

| Platform line | Branch | Release | Composer constraint | Symfony (7x Synergy) | PHP | Registration |
|---|---|---|---|---|---|---|
| DXP 6.x | `6.x` | 1.4.0.0 | `~1.4.0.0` | 8.2 | 8.4+ | Symfony Flex (`config/bundles.php`) |
| DXP 5.x | `5.x` | 1.3.0.0 | `~1.3.0.0` | 7.4 | 8.3+ | Flex |
| DXP 4.6 | `4.x` | 1.2.0.0 | `~1.2.0.0` | 5.4 | 7.4 to 8.5 | Flex |
| DXP 3.3 | `3.x` | 1.1.0.0 | `~1.1.0.0` | 5.4 | 8.0+ | Flex |
| DXP 2.5 | `2.x` | 1.0.0.0 | `~1.0.0.0` | 3.4 | 7.4+ | no Flex: `bin/mkb-install` |
| every line (profiles) | `1.x` | 1.0.0.0 | `~1.0.0.0` | | | pulled in by the bridge |

### The packages

- Bundle: `se7enxweb/exponential-platform-multi-kernel-bundle`
- Bridges (each requires its profile): `se7enxweb/exponential-platform-wordpress-bridge`, `-laravel-bridge`,
  `-drupal-bridge`, `-joomla-bridge`, `-symfony-app-bridge`, `-codeigniter-bridge`
- Profiles: `se7enxweb/exponential-platform-multi-kernel-profile-<name>` for wordpress, laravel, drupal, joomla,
  symfony-app, codeigniter, exponential, generic. The `generic` and `exponential` profiles have no bridge:
  `exponential:kernel:add generic` and `exponential:kernel:add exponential` use them directly (Plone, WSGI, ASGI and
  Rack are proxy-only rows of the same matrix; their reference profiles are in the generic package).
- No platform release requires the bundle or a foreign kernel. A site opts in; `exponential:kernel:doctor`'s
  principle check reports it if a platform package ever does.

### The one configuration file

`config/packages/exponential_multi_kernel.yaml` (DXP 2.5: `app/config/exponential_multi_kernel.yml`) is the source of
truth. The console commands edit it and write a plan for every change (`--plan-file` chooses where). Secrets are
references only (`%env(...)%` or the secret store), never literal values.

### Exit codes of every `exponential:kernel:*` command

`0` OK · `1` error · `2` refused, nothing changed · `3` rolled back · `4` rollback incomplete · `5` warnings.

For imports (step 10) read [the import tool and its siteaccess](migrating-an-existing-site.md#the-import-tool-sqli-import-inside-an-exponential-6015-site-with-a-siteaccess).

## The steps


1. **Choose the distribution.**
   - Need Exponential 6 next to the platform (legacy admin, SQLi Import, Exponential 6 extensions)? **Exponential
     Platform Legacy** (`se7enxweb/exponential-platform-legacy`, lines 2.5/3.3/4.6/5.0) or Nexus 1.2.0.x or earlier.
     2.5 line: `composer create-project --ignore-platform-req=php+ se7enxweb/exponential-platform-legacy:~2.5.0.8 exponential_website`;
     the other lines: the README of their branch.
   - Symfony only? **Exponential Platform DXP**: `composer create-project se7enxweb/exponential-platform-dxp-skeleton exponential_website`
     (no Exponential 6 kernel).
   Then follow that project's README to install the database and the site.
2. **Pick the release of the bundle for the line** ([table](#the-release-for-your-platform-line)): 6.x `~1.4.0.0`, 5.x `~1.3.0.0`, 4.6 `~1.2.0.0`,
   3.3 `~1.1.0.0`, 2.5 `~1.0.0.0`.
3. **Require the bundle:** `composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0`
   (2.5: `bin/mkb-install register`, `bin/mkb-install config`).
4. **Require a bridge per foreign kernel** (pulls its profile):
   `composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0`, then `bin/console exponential:kernel:doctor`.
5. **Plan the instance:** `bin/console exponential:kernel:add wordpress --path=/blog --dry-run`. The compatibility
   checker picks in-process or proxy; `--mode=proxy` forces proxy.
6. **Add it:** `bin/console exponential:kernel:add wordpress --path=/blog --yes` — this installs the foreign kernel's
   own packages (for example WordPress core) with Composer on this site. A proxied kernel with its own pool:
   `bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --pool-user=shop --apply-system --yes`.
   Set the environment variables it prints (database credentials, signing key files).
7. **Check:** `exponential:kernel:list`, `exponential:kernel:status`, `exponential:kernel:route:match <url>`,
   `exponential:kernel:conformance <name>` (proxied instances), `exponential:kernel:doctor`.
8. **Run the kernel's own tools and cron through the platform:** `bin/console exponential:kernel:run blog -- plugin list`;
   `bin/console exponential:kernel:run shop --cron --print-timer` prints systemd units for its cron.
9. **Optional shared layer:** `hub.enabled: true` and the hub routing file, `bin/console exponential:kernel:hub install`.
10. **Optional imports:** with Platform Legacy, set up the import siteaccess (above) and fill the site with SQLi Import
    from files or other systems.

**Rollback of B:** `bin/console exponential:kernel:remove <name> --yes` (keeps data) or `--purge ...` (backed up
first), then `composer remove` the bridge.
