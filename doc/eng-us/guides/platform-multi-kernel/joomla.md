---
title: Joomla with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Joomla 5 and 6 next to Exponential Platform with the Joomla bridge, proxied with its own PHP-FPM pool on every line from DXP 2.5 to 6.x - why proxy only, the SHA-256 verified release install, the companion system plugin plg_system_expmkb, the CSRF conformance probe, the Joomla console and scheduler through exponential:kernel:run, and removal.
keywords: Joomla, Joomla 5, Joomla 6, joomla bridge, exponential-platform-joomla-bridge, proxy only, PHP-FPM, joomla-release, joomla-sha256, SHA-256, plg_system_expmkb, expmkb.sub, CSRF, cli/joomla.php, scheduler:run, configuration.php, libraries/vendor
type: guide
---
# Joomla

[MKB guide](README.md) · Previous: [Drupal](drupal.md) · Next: [Symfony applications](symfony-apps.md)

**Package:** `se7enxweb/exponential-platform-joomla-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-joomla-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-joomla-bridge)), with its profile
`se7enxweb/exponential-platform-multi-kernel-profile-joomla`. **Versions:** Joomla 5 and 6.

## Mode per platform line

| Joomla | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|
| 5 | proxy | proxy | proxy | proxy | proxy |
| 6 | proxy | proxy | proxy | proxy | proxy |

**Why proxy only:** Joomla ships its own Composer tree (`libraries/vendor`) with its own autoloader. Against DXP 5.x, six
of its libraries are on another major than the platform's (lcobucci/jwt, psr/link, and symfony/uid, validator, web-link
and yaml); in one process the platform's copies would load and Joomla would run on APIs it was not built for. In its own
PHP-FPM pool it keeps its own.

## Install

Joomla is not a Composer package. The bridge fetches the release archive from the Joomla releases on GitHub and unpacks
it only when its SHA-256 matches the one you give:

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-joomla-bridge:~1.4.0.0   # also its profile
bin/console exponential:kernel:add joomla --kernel-version=6 --name=community --host=community.example.com \
    --set joomla-release=6.2.2 --set joomla-sha256=<sha256 of the release package> --dry-run
```

Then `kernel:add` installs the companion plugin, the PHP-FPM pool with Joomla's three front controllers (the site,
`administrator/` and `api/`) and the signing key file; `--apply-system` installs the pool. Install the site with
Joomla's command-line installer.

## Identity

The companion `plg_system_expmkb` (a system plugin) verifies the platform's signed identity, refuses replays across the
pool, links the platform user (profile key `expmkb.sub`, or by username or e-mail with `EXP_MKB_LINK_BY_LOGIN`) and loads
that identity for the request. Tested against a real Joomla 6.2.2: the site and the administrator answer through the
FastCGI transport; a signed identity opens the administrator dashboard, a replayed one gets the login form.

Joomla's forms carry CSRF tokens; the bridge passes bodies and headers other than the trust headers unchanged, and the
Joomla profile carries a CSRF probe that `exponential:kernel:conformance` runs (the token accepted, its absence refused).

## Command line and scheduler

```bash
bin/console exponential:kernel:run community -- extension:list      # cli/joomla.php
bin/console exponential:kernel:run community --cron                 # scheduler:run --all
```

Installing or updating code from the console is refused.

## Remove

```bash
bin/console exponential:kernel:remove community --yes
bin/console exponential:kernel:remove community --purge --yes --confirm-name=community --apply-system
```

The tables `configuration.php` names (its database and `dbprefix`) are dumped into the backup, then dropped. A root
outside the project loses the companion plugin once its tables are purged too.

## Migrating from Joomla

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add joomla ... --dry-run` (proxied on every line), or the running site unchanged with `exponential:kernel:add generic --upstream-url=...`.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source `joomla`: the CSV export of the articles table, or J2XML.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with Joomla next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Security](security.md) · [Profiles and conformance](profiles-and-conformance.md)
