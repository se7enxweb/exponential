---
title: Laravel with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Laravel 11, 12 and 13 next to Exponential Platform with the Laravel bridge - in-process on DXP 5.x (11 to 13) and 6.x (13) where the shared-dependencies gate passed, proxied with its own Composer project and PHP-FPM pool on every other line; what kernel:add creates, the companion identity middleware, artisan and the scheduler through exponential:kernel:run, and removal.
keywords: Laravel, Laravel 11, Laravel 12, Laravel 13, laravel bridge, exponential-platform-laravel-bridge, in-process, proxy, PHP-FPM, laravel-shared-deps, VerifyExponentialIdentity, middleware, artisan, schedule:run, APP_KEY, collision scanner, Cannot redeclare __()
type: guide
---
# Laravel

[MKB guide](README.md) · Previous: [WordPress](wordpress.md) · Next: [Drupal](drupal.md)

**Package:** `se7enxweb/exponential-platform-laravel-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-laravel-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-laravel-bridge)), with its profile
`se7enxweb/exponential-platform-multi-kernel-profile-laravel`. **Versions:** Laravel 11, 12 and 13.

The bridge never requires Laravel (it is a development dependency for the bridge's own tests only).

## Mode per platform line

| Laravel | 2.5 | 3.3 | 4.6 | 5.x (Synergy 7.4) | 6.x (Synergy 8.2) |
|---|---|---|---|---|---|
| 11 | proxy | proxy | proxy | **in-process** | proxy |
| 12 | proxy | proxy | proxy | **in-process** | proxy |
| 13 | proxy | proxy | proxy | **in-process** | **in-process** |

In-process needs the line's Synergy to be the Symfony major Laravel was built for, and the gate
`laravel-shared-deps`, which passed its proof on 5.x and 6.x and is on by default there. A site can switch it off
(`exponential_multi_kernel.gates.laravel-shared-deps: false`) to proxy Laravel anyway.

**Not next to an in-process WordPress:** Laravel's helpers are Composer "files" autoloads, loaded on every request, and
WordPress then fails with "Cannot redeclare __()". The collision scanner moves the newer instance to proxy mode.

## Install

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-laravel-bridge:~1.4.0.0   # also its profile
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --dry-run
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --pool-user=shop --apply-system --yes
```

`kernel:add` plans and applies:

- **in-process:** `composer require laravel/framework --no-scripts` (restored if it fails), an application skeleton under
  `laravel/<name>`, an `APP_KEY` file;
- **proxy:** `composer create-project laravel/laravel --no-scripts` into `laravel/<name>`, the companion middleware, the
  PHP-FPM pool under `var/multi-kernel/system/<name>/` and the signing key file.

Secrets are files under `var/multi-kernel/secrets/` (mode 0640), referenced through environment variables the command
names; never values in configuration.

## In-process

The application is created from its `bootstrap/app.php` on first use, and every request runs inside the bundle's state
guard. Laravel's environment (`APP_KEY`, `APP_ENV` ...) exists only inside the guard; platform session and login cookies
never reach Laravel; Laravel's exception bootstrapper is detached after each request.

## Proxied

Laravel lives in its own Composer project and PHP-FPM pool, so its packages never meet the platform's. The companion
middleware (`companion/VerifyExponentialIdentity.php`, standalone, copied into `app/Http/Middleware`) verifies the
platform's signed identity, refuses replays across the pool through Laravel's cache, and sets the linked user for the
request.

## Command line and scheduler

```bash
bin/console exponential:kernel:run shop -- migrate --force       # artisan with the instance's environment
bin/console exponential:kernel:run shop --cron                   # artisan schedule:run
bin/console exponential:kernel:run shop --cron --print-timer     # systemd units for every 5 minutes
```

## Remove

```bash
bin/console exponential:kernel:remove shop --yes
bin/console exponential:kernel:remove shop --purge --yes --confirm-name=shop --apply-system
```

A purge dumps the tables of the database the application's `.env` names (MySQL or MariaDB; `DB_PREFIX` narrows it) into
the backup, then drops them; other database drivers are named in the plan and left alone.

## Migrating from Laravel

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add laravel --mode=proxy ... --dry-run`, or the running application unchanged with `exponential:kernel:add generic --upstream-url=...`.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source no Laravel-specific source: `sql` (a query against its database), `rest_api` or `json` (its API), `csv` (an export).
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with Laravel next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Identity](identity.md) · [Compatibility matrix](compatibility-matrix.md) · [Troubleshooting](troubleshooting.md)
