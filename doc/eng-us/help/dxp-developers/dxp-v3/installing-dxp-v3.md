---
title: Installing DXP v3.0
audience: dxp-developer, developer
category: dxp-development
order: 2
summary: Install Exponential Platform DXP v3.0 from the skeleton's 6.x line - create-project with a version, the environment, the database, the install command, the assets and the first checks.
keywords: install, DXP v3.0, create-project, exponential-platform-dxp-skeleton, 6.x, 6.0.x-dev, Symfony 8, Flex, recipes 6.0, first start
type: help
---
# Installing DXP v3.0

[DXP v3.0: start here](README.md) · [Requirements](requirements-for-dxp-v3.md)

The steps are those of the 5.x line ([Installing with the skeleton](../installing-with-the-skeleton.md)); what
changes is the version you ask Composer for, and with it Symfony 8 and the Platform 6 packages.

## Contents

1. [Create the project](#create-the-project)
2. [Install](#install)
3. [First checks](#first-checks)
4. [Related pages](#related-pages)

## Create the project

Always name the version: without it Composer picks the newest stable release of whichever line is newest on
Packagist, which may not be the one you planned for.

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:{{VERSION}} my-project
cd my-project
```

To follow the development of the line instead of a release, use the branch:
`se7enxweb/exponential-platform-dxp-skeleton:6.x-dev`.

Composer installs the metapackage `se7enxweb/exponential-platform-dxp` (`6.0.x-dev` on the branch), and Symfony
Flex applies the recipes of the `6.0` slot ([The recipes 6.0 slot](the-recipes-6-0-slot.md)).

## Install

1. **Configure the environment** in `.env.local` (never in `.env`, and never commit it):
   the database URL, the mailer DSN and the app secret ([Environment variables](../environment-variables.md)).
2. **Create the database**, or set an SQLite DSN for development
   ([Databases](../databases-mysql-postgresql-sqlite.md)).
3. **Install the schema and the seed data** with the install command of the release:

   ```bash
   php bin/console {{INSTALL_COMMAND}}
   ```

4. **Set the permissions** on `var/` and `public/var/` ([File permissions](../file-permissions.md)).
5. **Build the assets** ([Building assets with Yarn and Encore](../building-assets-with-yarn-and-encore.md)).
6. **Generate the JWT keypair** for the REST API ([JWT authentication](../jwt-authentication.md)).

## First checks

| Check | Expect |
|---|---|
| `php bin/console about` | Symfony 8.x and the PHP you planned for |
| `composer show se7enxweb/exponential-platform-dxp` | the `6.0` line |
| `composer recipes` | the recipes installed, none pending |
| The front page and `/adminui/` | both answer, the admin sign-in works |

## Related pages

- [Upgrading DXP 2.x to 3.0](upgrading-dxp-2-x-to-3-0.md)
- [Troubleshooting the DXP](../troubleshooting-dxp.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
