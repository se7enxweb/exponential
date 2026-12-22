---
title: Drupal with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Drupal 10, 11 and 12 next to Exponential Platform with the Drupal bridge - Drupal 11 in-process on DXP 5.x inside the native session switch, proxied with its own Composer project and PHP-FPM pool everywhere else; what kernel:add creates (settings.mkb.php, the companion authentication module), drush through exponential:kernel:run, and backup-first removal.
keywords: Drupal, Drupal 10, Drupal 11, Drupal 12, drupal bridge, exponential-platform-drupal-bridge, in-process, proxy, NativeSessionSwitch, drupal-session, drupal-session-12, exp_mkb_companion, authentication provider, settings.mkb.php, EXP_MKB_<NAME>_DB_URL, drush, drupal/recommended-project, PHP 8.5
type: guide
---
# Drupal

[MKB guide](README.md) · Previous: [Laravel](laravel.md) · Next: [Joomla](joomla.md)

**Package:** `se7enxweb/exponential-platform-drupal-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-drupal-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-drupal-bridge)), with its profile
`se7enxweb/exponential-platform-multi-kernel-profile-drupal`. **Versions:** Drupal 10, 11 and 12.

The bridge never requires Drupal. `exponential:kernel:add drupal` installs it for the site that asks.

## Mode per platform line

| Drupal | 2.5 | 3.3 | 4.6 | 5.x (Synergy 7.4) | 6.x (Synergy 8.2) |
|---|---|---|---|---|---|
| 10 | proxy | proxy | proxy | proxy | proxy |
| 11 | proxy | proxy | proxy | **in-process** (gate `drupal-session` passed) | proxy |
| 12 | proxy | proxy | proxy | proxy | proxy |

Drupal 10 needs Symfony 6.4, which no line ships, so it is proxied everywhere. Drupal 12 needs PHP 8.5 and Symfony 8.2;
it fits the 6.x line, and stays proxied there until its own session gate (`drupal-session-12`) is proven.

## Install

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-drupal-bridge:~1.4.0.0   # also its profile
bin/console exponential:kernel:add drupal --kernel-version=11 --name=portal --host=portal.example.com --dry-run
bin/console exponential:kernel:add drupal --kernel-version=11 --name=portal --host=portal.example.com --yes
```

`kernel:add` plans and applies:

- **in-process:** `composer config` for the scaffold web root, `composer require drupal/core
  drupal/core-composer-scaffold --no-scripts` (restored if it fails);
- **proxy:** `composer create-project drupal/recommended-project`, the companion module, the PHP-FPM pool and the
  signing key file; `--apply-system` installs the pool;
- **both:** `sites/default/settings.mkb.php`, included from `settings.php`, which reads the database URL from
  `EXP_MKB_<NAME>_DB_URL` and the hash salt from a file under `var/multi-kernel/secrets/`.

The site itself is installed afterwards: `bin/console exponential:kernel:run portal -- site:install`.

## In-process

Drupal starts its own native PHP session. Without isolation it would write into the platform's session and close it, so
every call runs inside the bundle's native session switch as well as its state guard: the platform session is closed
before Drupal runs and reopened afterwards with the same id, save handler and data. Drupal's web root is scaffolded to
`drupal/<name>/web`, never the platform's `public/`. Platform session and login cookies never reach Drupal.

## Proxied

Drupal lives in its own Composer project and PHP-FPM pool. The companion module `exp_mkb_companion` (an authentication
provider) verifies the platform's signed identity, refuses replays across the pool (expirable key/value store) and links
platform users to Drupal accounts: in the key/value collection `exp_mkb_companion.links`, or by e-mail or name with
`EXP_MKB_LINK_BY_LOGIN`.

## Command line and cron

```bash
bin/console exponential:kernel:run portal -- cache:rebuild       # drush
bin/console exponential:kernel:run portal --cron                 # drush cron
```

## Remove

```bash
bin/console exponential:kernel:remove portal --yes
bin/console exponential:kernel:remove portal --purge --yes --confirm-name=portal --apply-system
```

The tables of the database `EXP_MKB_<NAME>_DB_URL` names are dumped into the backup, then dropped; never the platform's
own. A web root outside the project loses `settings.mkb.php` and the companion module.

## Migrating from Drupal

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add drupal --mode=proxy ... --dry-run`, or the running site unchanged with `exponential:kernel:add generic --upstream-url=...`.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source `drupal`: the site over JSON:API (`/jsonapi/node/<type>`), with includes, filters and paging.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with Drupal next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Identity](identity.md) · [Compatibility matrix](compatibility-matrix.md)
