---
title: "Release notes: the platform releases of 18 December 2026"
audience: dxp-developer, developer, admin
category: dxp-development
order: 5
summary: The releases of 18 December 2026 - Exponential Platform Nexus 1.3.0.12 with the Platform 5 kernel and the Exponential 6 kernel, Platform core v5.1.2, site-bundle v5.1.0, Legacy Bridge v4.0.0.8 and v5.0.15, the database translator 1.0.2, Exponential Platform DXP v0.0.0.5, the DXP skeleton v2.0.0.6, Twig v3.11.6 and v3.19.3, the two starters that follow - with the PHP range of every line. Also the DXP skeleton v2.0.0.7 on the renamed 5.x branch, 7x Synergy v3.4.61 and v3.4.60, graphql-php v0.13.13, psr-http-message-bridge v2.3.2, jwt 4.3.1 and reCAPTCHA v1.4.19.
keywords: release notes, 2026-12-18, Nexus 1.3.0.12, dual kernel, exponential-platform-dxp-core 5.1.2, site-bundle 5.1.0, legacy-bridge 4.0.0.8, legacy-bridge 5.0.15, database translator 1.0.2, exponential-platform-dxp 0.0.0.5, dxp-skeleton 2.0.0.6, nexus-starter 1.0.0.2, dxp-starter 1.0.0.1, PHP 8.6, dxp-skeleton 2.0.0.7, 5.x branch, 7x Synergy, se7enxweb/synergy 3.4.61, se7enxweb/symfony 3.4.60, graphql-php 0.13.13, psr-http-message-bridge 2.3.2, jwt 4.3.1, recaptcha 1.4.19
type: help
---
# Release notes: the platform releases of 18 December 2026

Today's releases bring the Exponential 6 kernel into **Exponential Platform Nexus 1.3**: version **1.3.0.12** runs
Platform 5 and the Exponential 6 kernel in one installation, on one database. The packages it builds on were
released with it.

[Nexus dual kernel: start here](README.md)

## Contents

1. [At a glance](#at-a-glance)
2. [Exponential Platform Nexus 1.3.0.12](#exponential-platform-nexus-13012)
3. [The packages released with it](#the-packages-released-with-it)
4. [PHP ranges per line](#php-ranges-per-line)
5. [Upgrading](#upgrading)
6. [Related pages](#related-pages)

## At a glance

| Package | Version | Line | In short |
|---|---|---|---|
| `se7enxweb/exponential-platform-nexus` | `1.3.0.12` | `1.3.0.x` | dual kernel: Platform 5 plus the Exponential 6 kernel; synced with `netgen/media-site` 1.3 |
| `se7enxweb/exponential-platform-dxp-core` | `v5.1.2` | 5.1 | merged with `ibexa/core` 5.0, PHP 8.5 and 8.6 fixes, PostgreSQL install fixes |
| `se7enxweb/site-bundle` | `v5.1.0` | 5.1.x (new) | merged with `netgen/site-bundle` 4.0.2 |
| `se7enxweb/legacy-bridge` | `v5.0.15` | 5.x | the Legacy Bridge Nexus 1.3.0.12 requires (`^5.0.15`) |
| `se7enxweb/legacy-bridge` | `v4.0.0.8` | 4.x | for DXP 4.6 with the Legacy Bridge: the PHP 8.6 session handler and image variations |
| `se7enxweb/sevenx_exponential_platform_v5_database_translator` | `v1.0.2` | 1.0 | PostgreSQL: ids from the Platform's sequences, `md5()` without pgcrypto |
| `se7enxweb/exponential-platform-dxp` | `v0.0.0.5` | v5 | resynced with `ibexa/oss` 5.0 |
| `se7enxweb/exponential-platform-dxp-skeleton` | `v2.0.0.6` | v5 | the DXP project skeleton |
| `se7enxweb/exponential-platform-dxp-skeleton` | `v2.0.0.7` | v5 | installs from the renamed `5.x` branch of the metapackage ([Skeleton v2.0.0.7 and the 5.x branch](../skeleton-v2-0-0-7-and-the-5x-branch.md)) |
| `se7enxweb/exponential-platform-nexus-starter` | `1.0.0.2` (coming) | v5 | the Nexus v5 starter, Platform 5 only; follows once its build is done |
| `se7enxweb/exponential-platform-dxp-starter` | `1.0.0.1` (coming) | v5 | the DXP starter; follows once its build is done |
| `se7enxweb/twig` | `v3.11.6`, `v3.19.3` | 3.x | PHP 8.5 and 8.6 fixes |
| `se7enxweb/synergy` (7x Synergy) | `v3.4.61` | 3.4 | the first release as `se7enxweb/synergy`, formerly `se7enxweb/symfony` ([7x Synergy](../7x-synergy.md)) |
| `se7enxweb/symfony` | `v3.4.60` | 3.4 | 35 CVE fixes backported from current Symfony, tested on PHP 8.0 to 8.4 |
| `se7enxweb/graphql-php` | `v0.13.13` | 0.13 | denial-of-service fixes for the 16 `webonyx/graphql-php` advisories of 2 to 17 December 2026 |
| `se7enxweb/psr-http-message-bridge` | `v2.3.2` | 2.3 | fixes CVE-2026-149647 and CVE-2026-149648, for projects on Symfony 5.4 |
| `se7enxweb/jwt` | `4.3.1` | 4.x | the security fixes of `lcobucci/jwt` 5.6.1 and 5.6.2, for PHP 7.4 to 8.5 |
| `se7enxweb/recaptcha` | `v1.4.19` | 1.4 | the reCAPTCHA script always loads over https |

## Exponential Platform Nexus 1.3.0.12

- **Two kernels.** The project requires `se7enxweb/legacy-bridge ^5.0.15` and the database translator 1.0.2, and
  ships the Exponential 6 kernel in `ezpublish_legacy/`.
- **Siteaccesses.** `legacy_site` (the Exponential 6 front end) and `legacy_admin` (its administration) join the
  Platform siteaccesses, in the group `legacy_group` with the languages `eng-GB` and `ger-DE`
  ([Siteaccesses and legacy settings](siteaccesses-and-legacy-settings.md)).
- **One database.** The [database translator](the-database-translator.md) lets the Exponential 6 kernel work on the
  Platform's `ibexa_*` tables. MySQL and MariaDB, PostgreSQL and SQLite.
- **Install.** `composer create-project se7enxweb/exponential-platform-nexus:1.3.0.12 nexus`, then
  `php bin/console exponential:install exponential-media`. The project scripts install the legacy links, the
  legacy assets and the autoloads ([Installing Nexus with both kernels](installing-nexus-with-both-kernels.md)).
- **Media site.** Synced with `netgen/media-site` 1.3; requires `se7enxweb/site-bundle` 5.1.x.
- **Proven in CI.** PHP 8.4, 8.5 and 8.6 on MariaDB 10.11, PostgreSQL 16 and SQLite: the front page, `/adminui/login`,
  `/legacy_site/`, the `/legacy_admin` login, and content written by each kernel and read by the other. 9 of 9 jobs
  green.

## The packages released with it

**Platform core v5.1.2** (`se7enxweb/exponential-platform-dxp-core`, repository `se7enxweb/core`): merged with
`ibexa/core` 5.0, with fixes for PHP 8.5 and 8.6 and for installs on PostgreSQL.

**site-bundle v5.1.0**: a new line, merged with `netgen/site-bundle` 4.0.2, for PHP 8.4 and newer. The **5.0.x** line
continues on PHP 8.3 for Exponential Platform Legacy 5.

**Legacy Bridge v4.0.0.8** (the 4.x line, for DXP 4.6 with the Legacy Bridge): a session handler for PHP 8.6 and
image variations. The 5.x line is at **v5.0.15**.

**Database translator 1.0.2**: the Exponential 6 kernel takes new row ids on PostgreSQL from the sequence of the
Platform table (`pg_get_serial_sequence()`), and uses PostgreSQL's own `md5()`, so URL alias lookups need no
pgcrypto. New: `QueryTranslatorSQLRewriter::platformTableName()`. MySQL, MariaDB and SQLite are unchanged
([PostgreSQL notes](postgresql-notes.md)).

**Exponential Platform DXP v0.0.0.5**: resynced with `ibexa/oss` 5.0; its 4.6 lines are tested on PHP 8.0 to 8.6.
**DXP skeleton v2.0.0.6** is released with them. **Nexus starter 1.0.0.2** and **DXP starter 1.0.0.1** are coming
releases: they follow once their builds are done.

**Twig v3.11.6 and v3.19.3** (`se7enxweb/twig`): fixes for PHP 8.5 and 8.6.

**DXP skeleton v2.0.0.7** installs from the renamed `5.x` branch: the development branch of the metapackage and of the
skeleton is named `5.x` (formerly `master`; the old URLs redirect), and the metapackage also has the upstream branches
`5.0` and `6.0`. Create new projects from v2.0.0.7; an existing project changes `dev-master` to `5.x-dev`
([Skeleton v2.0.0.7 and the 5.x branch](../skeleton-v2-0-0-7-and-the-5x-branch.md)). The 6.x line (DXP v3.0 on
Symfony 8, PHP 8.4 to 8.6) is in progress.

**7x Synergy v3.4.61** (`se7enxweb/synergy`): 7x Synergy is the PHP Framework maintained by 7x to continue the
tradition of excellence. It is the fork published as `se7enxweb/symfony`, now under its own name; a drop-in with the
same `Symfony\` namespaces that replaces `symfony/symfony` and `se7enxweb/symfony`. **v3.4.60** of the same day
backports 35 CVE fixes to the 3.4 line; v3.4.61 carries them under the new name
([7x Synergy](../7x-synergy.md)).

**Security releases of the component forks**: `se7enxweb/graphql-php` v0.13.13, `se7enxweb/psr-http-message-bridge`
v2.3.2, `se7enxweb/jwt` 4.3.1 and the reCAPTCHA extension v1.4.19.

## PHP ranges per line

| Line | PHP |
|---|---|
| Nexus `1.3.0.x` (1.3.0.12, dual kernel) | 8.4 to 8.6 |
| Nexus v5 starter | 8.4 or newer |
| Platform core 5.1 (v5.1.2) | 8.3 to 8.6 |
| Exponential Platform DXP v5 (v0.0.0.5), DXP skeleton (v2.0.0.7), the DXP starter | 8.3 or newer |
| Exponential Platform DXP 4.6 lines | tested on 8.0 to 8.6 |
| site-bundle 5.1.x | 8.4 or newer (`^8.4`) |
| site-bundle 5.0.x (Platform Legacy 5) | 8.3 |

The full table of the family is on [PHP, Symfony and Node.js versions](../php-symfony-and-node-versions.md).

## Upgrading

- From Nexus 1.3.0.11: [Upgrading Nexus 1.3.0.11 to 1.3.0.12](upgrading-nexus-1-3-0-11-to-1-3-0-12.md).
- From an Exponential 6 site: [Exponential 6 and Exponential Platform Nexus](../../../install/migration/exponential-platform-nexus.md).

## Related pages

- [Nexus dual kernel: start here](README.md)
- [Distributions](../../../DISTRIBUTIONS.md)
- [The Exponential Platform line](../../ecosystem/products/the-platform-line.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
