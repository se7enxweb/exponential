---
title: Installing Nexus with both kernels
audience: dxp-developer, developer
category: dxp-development
order: 1
summary: Install Exponential Platform Nexus 1.3.0.12 with the Platform 5 kernel and the Exponential 6 kernel - requirements, composer create-project, the database URL, exponential:install exponential-media, what the project scripts do for the legacy side, and the checks that prove both kernels answer.
keywords: Nexus, install, 1.3.0.12, composer create-project, exponential:install, exponential-media, DATABASE_URL, install-legacy-links, ezpublish:legacy:assets_install, ezpgenerateautoloads, legacy_site, legacy_admin, dual kernel
type: help
---
# Installing Nexus with both kernels

This page installs **Exponential Platform Nexus 1.3.0.12** with both kernels: Platform 5 and the Exponential 6
kernel. It follows the steps the project's own CI runs on every change.

[Nexus dual kernel: start here](README.md)

## Contents

1. [Requirements](#requirements)
2. [Create the project](#create-the-project)
3. [Choose the database](#choose-the-database)
4. [Install the demo](#install-the-demo)
5. [What the project scripts do](#what-the-project-scripts-do)
6. [Check both kernels](#check-both-kernels)
7. [Related pages](#related-pages)

## Requirements

| What | Version |
|---|---|
| PHP | 8.4, 8.5 or 8.6 |
| PHP extensions | `gd`, `curl`, `intl`, `xsl`, `xml`, `mbstring`, `ctype`, `iconv`, `zip`, and the driver of your database (`pdo_mysql` and `mysqli`, `pdo_pgsql` and `pgsql`, or `pdo_sqlite` and `sqlite3`) |
| Database | MariaDB 10.11 or MySQL, PostgreSQL 16, or SQLite (all three are tested in CI) |
| Composer | 2 |
| Node.js and Yarn | for the front-end assets of the Platform side |

Both kernels use the same PHP and the same database connection: the Exponential 6 kernel has the drivers for
`mysqli`, `pgsql` and `sqlite3`, the Platform kernel the PDO ones.

## Create the project

Always name the version: the repository also carries upstream media site tags, and an unversioned
`create-project` can pick one of those.

```bash
composer create-project se7enxweb/exponential-platform-nexus:1.3.0.12 nexus
cd nexus
```

Composer installs the Exponential 6 kernel into `ezpublish_legacy/` (the `ezpublish-legacy-dir` of the project's
`composer.json`), Legacy Bridge 5 (`se7enxweb/legacy-bridge ^5.0.15`) and the v5 database translator 1.0.2, which
lands in `ezpublish_legacy/extension/sevenx_exponential_platform_v5_database_translator`.

## Choose the database

Set `DATABASE_URL` in `.env.local`. The Exponential 6 kernel reads the same connection through Legacy Bridge 5; you
do not configure it twice.

```bash
# MariaDB or MySQL
DATABASE_URL="mysql://nexus:secret@127.0.0.1:3306/nexus?serverVersion=10.11.0-MariaDB&charset=utf8mb4"
# PostgreSQL
DATABASE_URL="postgresql://nexus:secret@127.0.0.1:5432/nexus?serverVersion=16&charset=utf8"
# SQLite
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"
```

For PostgreSQL read [PostgreSQL notes](postgresql-notes.md) before the first install.

## Install the demo

```bash
php bin/console exponential:install exponential-media
```

The command creates the Platform schema (`ibexa_*` tables), the demo content of the media site, Exponential Platform Layouts
and the users. The Exponential 6 kernel needs no installer of its own: through the
[database translator](the-database-translator.md) it works on the tables the command has just created.

Then build the front-end assets of the Platform side as the project README says (Yarn and Encore).

## What the project scripts do

`composer install` and `composer update` run the project scripts. For the legacy side they:

| Step | What it does |
|---|---|
| `bin/install-legacy-links` | links the project's legacy code and settings into `ezpublish_legacy/`: the `app` extension, `settings/override` and the siteaccess settings of `legacy_site`, `legacy_admin` and `ngadminui` |
| `ezpublish:legacy:assets_install --symlink --relative` | publishes the Exponential 6 designs, scripts and images under `public/` |
| `ezpublish:legacybundles:install_extensions --relative` | links the legacy extensions that bundles ship |
| `ezpublish:legacy:script bin/php/ezpgenerateautoloads.php` | builds the Exponential 6 autoload arrays |

If you ran Composer with `--no-scripts`, run the same steps by hand:

```bash
php bin/install-legacy-links
php bin/console assets:install --symlink --relative public
php bin/console ezpublish:legacy:assets_install --symlink --relative --force public
php bin/console ezpublish:legacybundles:install_extensions --relative
php bin/console ngsite:symlink:project
php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php
php bin/console cache:clear
```

## Check both kernels

Serve the project (`public/` as the document root) and open:

| Address | Kernel | Expect |
|---|---|---|
| `/` | Platform 5 | the media site front page with its layouts |
| `/adminui/login` | Platform 5 | the Admin UI sign-in |
| `/legacy_site/` | Exponential 6 | the legacy front end |
| `/legacy_admin/user/login` | Exponential 6 | the legacy administration sign-in |

Then publish a test object in `/legacy_admin/` and find it in the Admin UI, and the other way round. That is the same
check the CI runs: content written by each kernel and read by the other.

## Related pages

- [Siteaccesses and legacy settings](siteaccesses-and-legacy-settings.md)
- [The database translator](the-database-translator.md)
- [PostgreSQL notes](postgresql-notes.md)
- [Installing with the skeleton](../installing-with-the-skeleton.md)
- [Web server setup](../web-server-setup.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
