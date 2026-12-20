---
title: "The Exponential Platform DXP lines on 7x packages"
audience: dxp-developer, developer, hosting
category: dxp-development
order: 6
summary: Every line of the metapackage se7enxweb/exponential-platform-dxp as released on 19 and 20 December 2026 - 2.5, 3.3, 4.6, 5.x and v3.0 on 7x packages and 7x Synergy, and the Legacy Bridge lines 4.6.x-LB and 6.x-LB - with the version to require, the framework, PHP, the skeleton and the platform core of each.
keywords: Exponential Platform DXP, se7enxweb/exponential-platform-dxp, metapackage, 7x packages, 7x Synergy, 2.5.32.2, 3.3.44.2, 4.6.33.1, 0.0.0.8, 6.0.0.2, 1.2.0.0, 1.5.0.0, Legacy Bridge, 4.6.x-LB, 6.x-LB, skeleton, exponential-platform-dxp-core
type: help
---
# The Exponential Platform DXP lines on 7x packages

This page is for developers and hosts who choose or update an Exponential Platform DXP project. On 19 and 20
December 2026 every line of the metapackage `se7enxweb/exponential-platform-dxp` was released on 7x packages: the 7x
forks of the platform packages in place of the `ibexa/*` and `ezsystems/*` packages, and
[7x Synergy](7x-synergy.md) in place of the separate `symfony/*` packages. A project requires one package, the
metapackage, at the version of its line.

## Contents

1. [The lines at a glance](#the-lines-at-a-glance)
2. [DXP v3.0 (6.0)](#dxp-v30-60)
3. [DXP 5.x](#dxp-5x)
4. [DXP 4.6](#dxp-46)
5. [DXP 3.3](#dxp-33)
6. [DXP 2.5](#dxp-25)
7. [The Legacy Bridge lines](#the-legacy-bridge-lines)
8. [Checking a project](#checking-a-project)

## The lines at a glance

| Line | Branch | Release | Require | Framework | PHP | Project skeleton |
|---|---|---|---|---|---|---|
| DXP v3.0 (Platform 6) | `6.0` | v6.0.0.2 | `~6.0.0.2` | 7x Synergy `~8.2.4` | 8.4 to 8.7 (tested to 8.6) | `se7enxweb/exponential-platform-dxp-skeleton` v3.0.0.1 (`^3.0`) |
| DXP 5.x (Platform 5) | `5.x` | v0.0.0.8 | `5.x-dev` (the skeleton's) or `~0.0.0.8` | 7x Synergy 7.4 | 8.3 to 8.7 | `se7enxweb/exponential-platform-dxp-skeleton` v2.0.0.10 |
| DXP 4.6 (Platform v4 OSS) | `4.6` | v4.6.33.1 | `~4.6.33.1` | 7x Synergy `~5.4.61` | 7.4 to 8.7 (tested 7.4 to 8.6) | `se7enxweb/exponential-platform-v4x-dxp-skeleton` v1.0.0.6 |
| DXP 3.3 | `3.3` | v3.3.44.2 | `~3.3.44.2` | 7x Synergy 5.4 | as the 3.3 packages require | `se7enxweb/oss` 3.3 (v3.3.0.8) is the reference copy |
| DXP 2.5 | `2.5` | v2.5.32.2 | `~2.5.32.2` | 7x Synergy `~3.4.62`, `se7enxweb/twig ^2.16.6` | 7.4 to 8.5, with no ignored platform requirement | require the metapackage |
| DXP 5.x with Legacy Bridge | `5.x-LB` | v1.4.0.0 | `^1.4.0.0` | 7x Synergy 7.4.29 | as DXP 5.x | the base of Exponential Platform Legacy 5.0.3.12 |
| DXP 4.6 with Legacy Bridge | `4.6.x-LB` (installs as `1.2.x-dev`) | v1.2.0.0 | `~1.2.0.0` | 7x Synergy `~5.4.61` | 7.4 to 8.7 | the base of Exponential Platform Legacy 4.6 |
| DXP v3.0 with Legacy Bridge | `6.x-LB` (installs as `1.5.x-dev`) | v1.5.0.0 | `~1.5.0.0` | 7x Synergy 8.2 | 8.4 to 8.7 | the base of Exponential Platform Legacy 6 |

The platform core, `se7enxweb/exponential-platform-dxp-core`, has one line per platform generation: 6.0.0.4 (DXP
v3.0, Symfony 8 through 7x Synergy), 5.1.4 (DXP 5.x, merged with ibexa/core 5.0, PHP 8.3 to 8.6) and 4.6.33.1 (DXP 4.6).

## DXP v3.0 (6.0)

The newest line: Platform 6 from the Ibexa Open Source 6.0 sources, on Symfony 8 through 7x Synergy 8.2
([DXP v3.0: start here](dxp-v3/README.md)). Release v6.0.0.2 requires `se7enxweb/synergy` `~8.2.4` and no longer
lists the `symfony/*` packages Synergy replaces; `symfony/flex`, `symfony/monolog-bundle`, `symfony/serializer-pack`
and `symfony/webpack-encore-bundle` stay, because they are not part of Synergy. PHP is `^8.4 || ^8.5 || ^8.6 || ^8.7`
(8.4.1 or later). The browser tests install a project on SQLite with PHP 8.4, 8.5 and 8.6, and on MySQL 8.4 and
PostgreSQL 17 with PHP 8.4 and 8.6.

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:^3.0 my-project
```

The ready-to-run starter of this line is `exponential-platform-dxp-starter` 2.0.0.0.

## DXP 5.x

Platform 5 on the branch `5.x` (named `master` until 18 December 2026,
[Skeleton v2.0.0.7 and the 5.x branch](skeleton-v2-0-0-7-and-the-5x-branch.md)). Since v0.0.0.8 the metapackage
requires only 7x packages: no `ibexa/*` package, and no Netgen package that has a 7x fork, is installed with it.
v0.0.0.7 put 7x Synergy 7.4 in place of the `symfony/*` packages, on PHP 8.3 to 8.7. CKEditor 5 is at `^48.5.1`
through the 5.x recipes, and the browser tests run on Node.js 24, which that release needs. New projects come from
skeleton v2.0.0.10, which runs on 7x Synergy 7.4.

## DXP 4.6

The first release of the `4.6` line of the metapackage, v4.6.33.1, is Platform v4 OSS on 7x Synergy 5.4 (Symfony 5.4
LTS). Every platform package it requires is a 7x fork at `^4.6.33.1`: the core, admin UI and its assets, content
forms, persistence, search and Solr, cron, the design engine, the field types (matrix, query, rich text), GraphQL, the
HTTP cache, REST, notifications, the standard design, system info, Twig components, user and the rest. PHP 7.4 to
8.7: 7x Synergy 5.4 runs on PHP 8.0 to 8.7, and the fixed forks bring PHP 7.4 back. A 4.6 Flex recipe slot in
`se7enxweb/sevenx-recipes` configures a project on this release.

```bash
composer create-project se7enxweb/exponential-platform-v4x-dxp-skeleton my-project
```

The skeleton requires `^4.6.33.1` from v1.0.0.6 on. The browser tests create a project on every PHP version from 7.4
to 8.6 with SQLite, and on PHP 7.4 and 8.6 with MySQL 8.4 and PostgreSQL 17. The line stays on Flysystem 2
(`se7enxweb/flysystem ^2.5`).

## DXP 3.3

v3.3.44.2 adds the 3.3 line of the metapackage: the se7enxweb ezplatform packages (kernel 1.3, admin UI, REST, rich
text, search, Solr, HTTP cache, cron and the rest), `se7enxweb/templated-uri-bundle`, `se7enxweb/ezplatform-graphql`
2.3.21 with `se7enxweb/graphql-php` 0.13.14, and 7x Synergy 5.4 in place of the separate `symfony/*` packages. An
install takes no upstream `ezsystems/*` or `ibexa/*` package. `se7enxweb/oss` 3.3 stays the reference copy; projects
require the metapackage.

## DXP 2.5

v2.5.32.2 is the first release of the 2.5 line: the 7x eZ Platform 2.5 packages (kernel 7.5.44, admin UI 1.5.34,
RichText 1.1.17, Matrix 1.0.14, Solr 1.7.15, GraphQL 1.0.14 and the rest) on 7x Synergy `~3.4.62` and
`se7enxweb/twig ^2.16.6`, for PHP 7.4 and 8.x. A project requires only this package:

```json
"se7enxweb/exponential-platform-dxp": "~2.5.32.2"
```

## The Legacy Bridge lines

Three lines carry everything of a DXP line plus the Exponential 6 kernel through Legacy Bridge; v1.4.0.0 (5.x-LB) is
the first release of the 5.x line: the released 7x 5.x packages of v0.0.0.8, `se7enxweb/legacy-bridge ^5.0.15` and
`se7enxweb/exponential-legacy-installer ^2.2.5`, no `ibexa/*` package and no development version. They are the
metapackages that Exponential Platform Legacy is built on.

- **v1.2.0.0, DXP 4.6 with Legacy Bridge** (branch `4.6.x-LB`, installs as `1.2.x-dev`): the se7enxweb 4.6 platform
  packages at `^4.6.33.1`, 7x Synergy `~5.4.61`, `se7enxweb/legacy-bridge ^4.0.0.8` and
  `se7enxweb/exponential-legacy-installer ^2.2.5`, on PHP 7.4 to 8.7. Exponential Platform Legacy 4.6.23.14 is built
  on it. The browser tests pass on PHP 7.4 to 8.6 with SQLite, and on PHP 7.4 and 8.6 with MySQL 8.4 and PostgreSQL 17.
- **v1.5.0.0, DXP v3.0 with Legacy Bridge** (branch `6.x-LB`, installs as `1.5.x-dev`): the se7enxweb 6.x platform
  packages on 7x Synergy 8.2 and PHP 8.4 to 8.7, with `se7enxweb/legacy-bridge ^6.0.0`,
  `se7enxweb/site-legacy-bundle ^6.0.0`, `se7enxweb/ezplatform-xmltext-fieldtype ^6.0.0` and
  `se7enxweb/exponential-legacy-installer ^2.2.5`. Exponential Platform Legacy 6 (v6.0.0.0) is built on it. Its install
  tests put both kernels on one database (MariaDB, PostgreSQL and SQLite, PHP 8.4 to 8.6) and check both front ends
  and both administrations.

Every install of these lines resolves with Composer's default security blocking on.

## Checking a project

```bash
composer show se7enxweb/exponential-platform-dxp     # the line and the release a project runs
composer show se7enxweb/synergy                      # the 7x Synergy line underneath
composer why ibexa/core                              # empty on a line on 7x packages only
```

## Related pages

- [Reading the metapackage](reading-the-metapackage.md)
- [7x Synergy](7x-synergy.md)
- [PHP, Symfony and Node.js versions](php-symfony-and-node-versions.md)
- [DXP v3.0: start here](dxp-v3/README.md)
- [Platform package map](../../specifications/6.0/platform-package-map.md)
- [The Exponential Platform line](../ecosystem/products/the-platform-line.md)
- [Distributions](../../DISTRIBUTIONS.md#6-exponential-platform-dxp)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
