---
title: Requirements for DXP v3.0
audience: dxp-developer, admin
category: dxp-development
order: 1
summary: What a machine needs for Exponential Platform DXP v3.0 - PHP, Symfony 8, Composer 2, Node.js, the databases - and the commands that check a machine before you install.
keywords: requirements, DXP v3.0, PHP, Symfony 8, Composer, Node.js, database, check-platform-reqs, 6.x, 6.0.x-dev
type: help
---
# Requirements for DXP v3.0

[DXP v3.0: start here](README.md)

## Contents

1. [Versions](#versions)
2. [Check a machine](#check-a-machine)
3. [Compared with the other DXP lines](#compared-with-the-other-dxp-lines)
4. [Related pages](#related-pages)

## Versions

| What | DXP v3.0 | Where it is stated |
|---|---|---|
| PHP | 8.4 to 8.7 | the `php` requirement of the skeleton at `v3.0.0.0` and the metapackage at `v6.0.0.1` |
| Symfony | 8 (`^8.1`) | the metapackage `se7enxweb/exponential-platform-dxp`, branch `6.0` |
| Composer | 2, with Symfony Flex 2 (`symfony/flex ^2`) | the skeleton's `composer.json` |
| Node.js and Yarn | Node.js 24.11 or later | the skeleton's README at `v3.0.0.0` |
| Databases | MySQL 8.0+, MariaDB 10.3+, PostgreSQL 14+, SQLite 3.35+ for development and testing; the CI installs on SQLite and MariaDB | the skeleton's README at `v3.0.0.0` |
| PHP extensions | `ctype` and `iconv` in the metapackage, plus the extensions of the skeleton's `composer.json` | both `composer.json` files |

The generations differ here: DXP v3.0 needs Symfony 8, so a server that runs a DXP 2.x project
(Symfony 7.4) on an older PHP may need a newer PHP first.

## Check a machine

```bash
php -v
composer --version
composer check-platform-reqs     # inside a created project
composer why-not php 8.4         # what in the project would refuse a PHP version
```

## Compared with the other DXP lines

| Line | Skeleton branch | PHP | Symfony |
|---|---|---|---|
| DXP v3.0 | `6.x` | 8.4 to 8.7 | 8 |
| DXP 2.x (Platform 5, `v2.0.0.8`) | `5.x` | 8.3 to 8.6 | 7.4 |
| 4.6 | `4.6` | 7.4 to 8.6 | 5.4 |

## Related pages

- [PHP, Symfony and Node.js versions](../php-symfony-and-node-versions.md)
- [Installing DXP v3.0](installing-dxp-v3.md)
- [Requirements](../../../install/02-requirements.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
