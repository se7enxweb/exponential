---
title: "Exponential Platform Legacy 6"
audience: dxp-developer, developer, hosting
category: dxp-development
order: 8
summary: Exponential Platform Legacy 6 (v6.0.0.0, 20 December 2026) - the full Legacy Bridge distribution on the 6.x stack - Exponential Platform DXP v3.0 and the Exponential 6 kernel through Legacy Bridge 6 on one database, Symfony 8 through 7x Synergy 8, Exponential Platform Layouts by default - and the Platform Legacy and Legacy Bridge lines released from 18 to 20 December 2026.
keywords: Exponential Platform Legacy, Platform Legacy 6, 6.0.0.0, Legacy Bridge 6, se7enxweb/legacy-bridge, site-legacy-bundle, database translator, Exponential Platform DXP v3.0, 1.5.0.0, 7x Synergy 8, Exponential Platform Layouts, 5.0.3.12, 4.6.23.14, 3.3.44.19, 2.5.0.13, ibexa-legacy-bridge
type: help
---
# Exponential Platform Legacy 6

This page is for teams who run an Exponential 6 site and want the Symfony platform next to it, on the newest stack.
Exponential Platform Legacy 6 (`se7enxweb/exponential-platform-legacy` v6.0.0.0, 20 December 2026) is the first release
of the 6.0 line. The second half of the page lists the Platform Legacy and Legacy Bridge releases of 18 to 20 December
2026.

## Contents

1. [What Platform Legacy 6 is](#what-platform-legacy-6-is)
2. [What is new compared with the 5.x line](#what-is-new-compared-with-the-5x-line)
3. [Installing](#installing)
4. [How it is tested](#how-it-is-tested)
5. [Every Platform Legacy line](#every-platform-legacy-line)
6. [The Legacy Bridge lines](#the-legacy-bridge-lines)

## What Platform Legacy 6 is

Platform Legacy 6 runs [Exponential Platform DXP v3.0](dxp-v3/README.md) (Ibexa 6 based, through the se7enxweb 6.x
platform packages, Legacy Bridge line) and the Exponential 6 kernel through Legacy Bridge 6 on one database, with
Symfony 8 provided by [7x Synergy](7x-synergy.md) 8 and PHP 8.4 to 8.6 tested. Exponential Platform Layouts is
installed by default.

| | |
|---|---|
| Package | `se7enxweb/exponential-platform-legacy` v6.0.0.0, line 6.0 |
| Platform | Exponential Platform DXP v1.5.0.0 (DXP v3.0 with Legacy Bridge, [the DXP lines](dxp-lines-on-7x-packages.md#the-legacy-bridge-lines)), Platform core 6.0.0.4 |
| Framework | Symfony 8 through 7x Synergy 8.2 (`se7enxweb/synergy ~8.2.5`) |
| Exponential 6 kernel | Legacy Bridge 6.0.1 with the database translator 1.0.2, site legacy bundle 6.0.1, RichText datatype bundle 6.0, XmlText field type 6.0 |
| Page building | Exponential Platform Layouts, a regular requirement (the Ibexa integration 3.0 and its standard blocks) |
| Search | eZ Platform Search 2.0.0 (`se7enxweb/ezplatformsearch`) |
| PHP | 8.4 to 8.6, tested |
| Databases | MariaDB or MySQL, PostgreSQL, SQLite |
| Node.js | 24, for the front-end build |

## What is new compared with the 5.x line

- Exponential Platform DXP v3.0 and Platform core 6.0.0.4 in place of Platform v5; Symfony 8 through 7x Synergy 8.2
  in place of Symfony 7.4.
- Legacy Bridge 6.0, the site legacy bundle 6.0, the RichText datatype bundle 6.0 and the XmlText field type 6.0. The
  6.x platform core keeps the language bitmask the Exponential 6 kernel works with, so both kernels share one
  database without a conversion.
- Exponential Platform Layouts is a regular requirement, so every installation has it, with no separate add step.
- The site tools on the 6.x line from their se7enxweb releases: site bundle 6.0, Site API 8.0, Tags 7.0 and the
  bundles they build on.
- The legacy extensions the site legacy bundle installs come from their maintained se7enxweb packages, one package
  per extension.
- Only 7x packages for the platform: no upstream `ibexa/*` package; the Symfony components come through 7x Synergy.
- Every platform requirement is a release: Exponential Platform DXP v1.5.0.0, Legacy Bridge 6.0.1 with the released
  database translator 1.0.2, the site legacy bundle 6.0.1 and eZ Platform Search 2.0.0.
- The release installs from a committed `composer.lock`, resolved by the install CI together with the files the Flex
  recipes write, so a new project gets exactly the tested set of packages.
- User notifications of the Exponential 6 kernel work out of the box: Symfony Notifier is part of the installation.
- The front-end build uses the Ibexa 6 TypeScript setup (the Exponential fork of `@ibexa/ts-config`;
  `composer run-script ibexa-assets` writes `tsconfig.ibexa.json`) on Node.js 24.
- The GraphQL endpoint is available as before; the GraphiQL explorer is not part of the 6.0 line.

## Installing

```bash
composer create-project se7enxweb/exponential-platform-legacy:~6.0.0.0 exponential_website
cd exponential_website
# set the database in .env.local: MariaDB / MySQL, PostgreSQL or SQLite
php bin/console exponential:install exponential-oss
yarn install
composer run-script ibexa-assets
yarn build
yarn ibexa:build
```

`INSTALL.md` in the repository describes every step.

## How it is tested

The install CI creates the project with `composer create-project` and runs on PHP 8.4, 8.5 and 8.6 with MariaDB,
PostgreSQL and SQLite, both resolving afresh and installing from the committed lock. Each job installs the database,
builds the assets, checks the Platform front end and Admin UI sign-in, the Exponential 6 front end and admin sign-in,
and writes content with each kernel and reads it back with the other.

## Every Platform Legacy line

| Line | Newest release | Platform | Framework | Tested on |
|---|---|---|---|---|
| 6.0 | v6.0.0.0 | Exponential Platform DXP v1.5.0.0 (DXP v3.0 with Legacy Bridge) | 7x Synergy 8.2 | PHP 8.4 to 8.6; MariaDB, PostgreSQL, SQLite |
| 5.0 | v5.0.3.12 | Exponential Platform DXP `^1.4.0.0` (DXP 5.x with Legacy Bridge) | 7.4 | PHP 8.3 to 8.6 |
| 4.6 | v4.6.23.14 | Exponential Platform DXP `^1.2.0.0` (DXP 4.6 with Legacy Bridge) | 7x Synergy 5.4 | PHP 8.0 to 8.5; SQLite, MariaDB, PostgreSQL |
| 3.3 | v3.3.44.19 | eZ Platform 3.3 | 5.4 | PHP 8.0 to 8.5 |
| 2.5 | v2.5.0.13 | eZ Platform 2.5 | 3.4 (`se7enxweb/symfony` 3.4.60 and later) | PHP 8.1 to 8.6; SQLite, MariaDB, PostgreSQL |

- **4.6.23.14** requires the released Exponential Platform DXP with Legacy Bridge (`^1.2.0.0`), the XmlText field
  type `^4.0.0`, `se7enxweb/ezplatformsearch ^2.0.0` (in place of `netgen/ezplatformsearch`) and `se7enxweb/jwt
  ~4.3.1`, and prefers stable releases.
- **5.0.3.9 to 5.0.3.12** bring Platform core 5.1.1 and Legacy Bridge 5.0.15, Exponential Platform Layouts on PHP
  8.4 and later, `symfony/notifier` for user notifications, and keep the Platform core on its main line when it is
  updated on its own; 5.0.3.12 is built on the released Exponential Platform DXP `^1.4.0.0` (5.x with Legacy Bridge)
  and prefers stable releases.
- **3.3.44.16 to 3.3.44.19** install with Composer's security blocking on (the PSR-7 bridge, GraphQL and Twig forks),
  run on PostgreSQL end to end, and add `symfony/notifier`.
- **2.5.0.13** installs again on MySQL, MariaDB and PostgreSQL, with the Symfony 3.4 and GraphQL security fixes.

## The Legacy Bridge lines

| Package | Line | Newest release | What it brings |
|---|---|---|---|
| `se7enxweb/legacy-bridge` | 6.x | v6.0.1 | the first line for the 6.x stack (Symfony 8 or 7x Synergy 8, PHP 8.4 or later), used by Nexus 6 and Platform Legacy 6; 6.0.1 requires the released database translator `^1.0.2` |
| `se7enxweb/legacy-bridge` | 5.x | v5.0.15 | Platform v5, the PHP 8.6 session handler and image variations without settings |
| `se7enxweb/legacy-bridge` | 4.x | v4.0.0.9 | DXP 4.6 with the Legacy Bridge; 4.0.0.9 makes the services the legacy search plugin `se7enxweb/ezplatformsearch` 2.x needs public and requires the released kernel `se7enxweb/exponential ^6.0.14` |
| `se7enxweb/legacy-bridge` | 3.x | v3.0.0.40 | eZ Platform 3.3; 3.0.0.40 works with a session configured through a storage factory (the default of the Symfony 5.4 and 7x Synergy 5.4 recipes) |
| `se7enxweb/ibexa-legacy-bridge` | 4.x | v4.0.1 | the 4.x bridge on 7x packages: Platform core `^4.6.33.1`, the 7x XmlText and RichText datatype packages |
| `se7enxweb/sevenx_exponential_platform_v5_database_translator` | 1.0 | v1.0.2 | PostgreSQL ids from the Platform sequences, `md5()` without pgcrypto |
| `se7enxweb/site-legacy-bundle` | 6.0, 5.0, 2.1, 2.0, 1.4 | v6.0.1, v5.0.7, v2.1.4, v2.0.0.7, v1.4.10 | the 7x forks of the legacy extensions; 6.0.1 requires `se7enxweb/ezplatformsearch ^2.0.0`; 2.0.0.7 requires expChangeClass and the 7x metadata bundle |

## Related pages

- [Legacy bridge](../../features/6.0/legacy-bridge.md)
- [The DXP lines on 7x packages](dxp-lines-on-7x-packages.md)
- [Exponential Platform Nexus 6](nexus-6.md)
- [Choosing DXP, Legacy, Nexus or Exponential 6](choosing-dxp-legacy-nexus-or-exponential-6.md)
- [Distributions](../../DISTRIBUTIONS.md#4-exponential-platform-legacy)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
