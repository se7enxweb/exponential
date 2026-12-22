---
title: CodeIgniter with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: CodeIgniter 4 next to Exponential Platform with the CodeIgniter bridge - in-process through CodeIgniter's own worker mode (4.7 and later) on DXP 5.x and 6.x, proxied with its own Composer project and PHP-FPM pool on 2.5, 3.3 and 4.6 and for releases before 4.7; the companion filter with Shield groups, spark through exponential:kernel:run, and removal.
keywords: CodeIgniter, CodeIgniter 4, CodeIgniter 4.7, worker mode, codeigniter bridge, exponential-platform-codeigniter-bridge, in-process, proxy, Boot::bootWorker, spark, Shield, VerifyExponentialIdentity, filter, CI_ENVIRONMENT, site_url, codeigniter4/appstarter
type: guide
---
# CodeIgniter

[MKB guide](README.md) · Previous: [Symfony applications](symfony-apps.md) · Next: [Generic, Python, Ruby and Plone](generic-python-ruby-plone.md)

**Package:** `se7enxweb/exponential-platform-codeigniter-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-codeigniter-bridge)), with its profile
`se7enxweb/exponential-platform-multi-kernel-profile-codeigniter`. **Versions:** CodeIgniter 4.

The bridge never requires CodeIgniter (a development dependency for its own tests only).

## Mode per platform line

| CodeIgniter | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|
| 4 | proxy | proxy | proxy | **in-process** (4.7+) | **in-process** (4.7+) |

In-process runs on CodeIgniter's worker mode, which came with 4.7. On 2.5 no supported CodeIgniter 4 release resolves
next to Synergy 3.4; on 3.3 and 4.6 the newest that resolves is 4.4.8, which has no worker mode. Those lines proxy.

Two more limits: CodeIgniter keeps its paths in constants (`APPPATH`, `FCPATH` ...), so one process holds one
CodeIgniter application, and a second instance with another root runs proxied. And it cannot sit next to an in-process
WordPress: both declare `site_url()`, so the collision scanner moves the newer instance to proxy mode.

## Install

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-codeigniter-bridge:~1.4.0.0   # also its profile
bin/console exponential:kernel:add codeigniter --name=tools --path=/tools --dry-run
```

`kernel:add` plans and applies:

- **in-process:** `composer require codeigniter4/framework --no-scripts` (restored if it fails), the framework's
  application starter under `codeigniter/<name>` with its paths pointing at the platform's copy, an encryption key file;
- **proxy:** `composer create-project codeigniter4/appstarter --no-scripts` into `codeigniter/<name>`, the companion
  filter, the PHP-FPM pool under `var/multi-kernel/system/<name>/` and the signing key file.

## In-process

The bridge uses CodeIgniter's own worker mode (`Boot::bootWorker()`). The framework boots once; after every request its
services, factories, events and database connections are reset the way CodeIgniter's FrankenPHP worker does it. Every
request runs inside the bundle's state guard; the application's environment (`CI_ENVIRONMENT`, `encryption.key` ...)
exists only inside it, and platform session and login cookies never reach the application.

## Proxied

CodeIgniter lives in its own Composer project and PHP-FPM pool. The companion filter
(`companion/VerifyExponentialIdentity.php`, standalone, copied into `app/Filters` and registered as a global before
filter) verifies the platform's signed identity and refuses replays across the pool through the application's cache.
`VerifyExponentialIdentity::claims()` gives the application the login and the instance's mapped roles; with CodeIgniter
Shield, the user's groups are set to the asserted roles that are Shield groups. `EXP_MKB_APPLY_ROLES=0` turns the roles
off; `EXP_MKB_USERS=separate` keeps the application's users apart.

## Command line

```bash
bin/console exponential:kernel:run tools -- routes               # spark (a shim in-process)
```

`spark serve` and the worker commands are refused: the platform serves.

## Remove

```bash
bin/console exponential:kernel:remove tools --yes
bin/console exponential:kernel:remove tools --purge --yes --confirm-name=tools --apply-system
```

## Migrating from CodeIgniter

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add codeigniter --mode=proxy ... --dry-run`, or the running application unchanged with `exponential:kernel:add generic --upstream-url=...`.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source no CodeIgniter-specific source: `sql`, `rest_api`, `json` or `csv`.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with CodeIgniter next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Identity](identity.md#role-maps) · [Compatibility matrix](compatibility-matrix.md)
