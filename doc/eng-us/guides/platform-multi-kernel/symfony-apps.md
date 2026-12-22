---
title: Symfony applications with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Symfony 6.4, 7 and 8 applications next to Exponential Platform with the Symfony app bridge - in-process with the platform's Symfony and their own kernel and container where the line matches (7 on DXP 5.x, 8 on 6.x), proxied with their own Composer project and PHP-FPM pool otherwise; the companion subscriber with mapped roles, bin/console through exponential:kernel:run, and removal.
keywords: Symfony app, Symfony 6.4, Symfony 7, Symfony 8, symfony-app bridge, exponential-platform-symfony-app-bridge, in-process, proxy, symfony-app-bundles, micro-kernel, VerifyExponentialIdentity, event subscriber, ROLE_, _exp_mkb_login, _exp_mkb_roles, EXP_MKB_APPLY_ROLES, EXP_MKB_USERS, APP_SECRET
type: guide
---
# Symfony applications

[MKB guide](README.md) · Previous: [Joomla](joomla.md) · Next: [CodeIgniter](codeigniter.md)

**Package:** `se7enxweb/exponential-platform-symfony-app-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-symfony-app-bridge)), with its profile
`se7enxweb/exponential-platform-multi-kernel-profile-symfony-app`. **Versions:** Symfony 6.4, 7 and 8 applications.

The bridge never requires the application's bundles (FrameworkBundle and Security are development dependencies for the
bridge's own tests only).

## Mode per platform line

| Application on | 2.5 | 3.3 | 4.6 | 5.x (Synergy 7.4) | 6.x (Synergy 8.2) |
|---|---|---|---|---|---|
| Symfony 6.4 | proxy | proxy | proxy | proxy | proxy |
| Symfony 7 | proxy | proxy | proxy | **in-process** | proxy |
| Symfony 8 | proxy | proxy | proxy | proxy | **in-process** |

In-process needs the application's Symfony major to be the line's Synergy, and the gate `symfony-app-bundles`, which
passed on 5.x and 6.x and is on by default there.

## Install

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-symfony-app-bridge:~1.4.0.0   # also its profile
bin/console exponential:kernel:add symfony-app --kernel-version=8 --name=partners --path=/partners --dry-run
```

`kernel:add` plans and applies:

- **in-process:** a micro-kernel skeleton under `symfony-app/<name>` in the namespace `Mkb<Name>` and an `APP_SECRET`
  file; nothing is installed, the platform's Symfony is used;
- **proxy:** `composer create-project symfony/skeleton --no-scripts` into `symfony-app/<name>`, the companion, the
  PHP-FPM pool under `var/multi-kernel/system/<name>/` and the signing key file.

Secrets are files under `var/multi-kernel/secrets/` (mode 0640), referenced through environment variables the command
names.

## In-process

The application shares the platform's Symfony and keeps its own kernel, container, cache and logs under its root. Its
kernel class lives in its own namespace, never `App` (that is the platform's); its PSR-4 prefixes join the platform's
autoloader. The kernel boots on first use and stays booted; every call runs inside the bundle's state guard, so the
application's environment (`APP_SECRET`, `APP_ENV` ...) exists only inside it. Platform session and login cookies never
reach the application; `reset()` shuts the kernel down.

## Proxied

The application lives in its own Composer project and PHP-FPM pool. The companion subscriber
(`companion/VerifyExponentialIdentity.php`, standalone, copied into `src/EventSubscriber`) verifies the platform's signed
identity and, with the application's security in place, signs the user in for the request only: its own roles plus the
instance's mapped roles as `ROLE_<NAME>`. The claims are also on the request (`_exp_mkb_login`, `_exp_mkb_roles`).
`EXP_MKB_APPLY_ROLES=0` turns the roles off; `EXP_MKB_USERS=separate` keeps the application's users apart.

## Command line

```bash
bin/console exponential:kernel:run partners -- cache:clear       # the application's bin/console (a shim in-process)
```

## Remove

```bash
bin/console exponential:kernel:remove partners --yes
bin/console exponential:kernel:remove partners --purge --yes --confirm-name=partners --apply-system
```

## Migrating from a Symfony application

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add symfony-app --mode=proxy ... --dry-run`, or the running application unchanged with `exponential:kernel:add generic --upstream-url=...`.
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source no app-specific source: `sql`, `rest_api`, `json` or `csv`.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with a Symfony application next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Identity](identity.md#role-maps) · [Compatibility matrix](compatibility-matrix.md)
