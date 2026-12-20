---
title: Upgrading DXP 2.x to 3.0
audience: dxp-developer, developer, admin
category: dxp-development
order: 3
summary: The steps from Exponential Platform DXP 2.x (skeleton v2.0.0.x, Platform 5, Symfony 7.4) to DXP v3.0 (skeleton 6.x, Platform 6, Symfony 8) - back up, check PHP, move the requirements, update the recipes and the configuration, update the database, clear the caches and check.
keywords: upgrade, DXP 2.x, DXP 3.0, v2.0.0.8, 6.x, 5.x, Platform 5, Platform 6, Symfony 7.4, Symfony 8, composer update, recipes, rollback
type: help
---
# Upgrading DXP 2.x to 3.0

[DXP v3.0: start here](README.md) · [Release notes](release-notes-dxp-v3-0.md)

DXP 2.x is the skeleton's 5.x line (`v2.0.0.0` to `v2.0.0.8`: Platform 5 on Symfony 7.4). DXP v3.0 is the 6.x line:
Platform 6 on Symfony 8. The upgrade is a major one, for the framework and for the platform: do it on a copy first.

## Contents

1. [Before you start](#before-you-start)
2. [Move the requirements](#move-the-requirements)
3. [Recipes and configuration](#recipes-and-configuration)
4. [The database](#the-database)
5. [Clear the caches and check](#clear-the-caches-and-check)
6. [Rolling back](#rolling-back)
7. [Related pages](#related-pages)

## Before you start

- **Update within 2.x first**, to `v2.0.0.8` ([Updating the DXP](../updating-dxp.md)).
- **PHP 8.4 to 8.7** on the web server and on the command line.
- **A backup** of the database, `var/`, `public/var/` and the project files.
- **Your own code**: bundles, event subscribers and Twig extensions of your project must support Symfony 8. Run
  `composer why-not symfony/framework-bundle 8.1` to list the packages that hold the update back.

## Move the requirements

In the project's `composer.json`, move the metapackage and Symfony to the new line, then update:

| Requirement | DXP 2.x | DXP v3.0 |
|---|---|---|
| `se7enxweb/exponential-platform-dxp` | `5.x-dev` | `~6.0.0.1` (`6.0.x-dev` on the branch) |
| `symfony/*` and `extra.symfony.require` | `7.4.*` | `^8.1` |
| `symfony/monolog-bundle` | as in 2.x | `^4.0` |
| `doctrine/doctrine-bundle` | as in 2.x | `^3.1` |

```bash
composer update --with-all-dependencies
```

If your project is a git clone of the skeleton, merge the tag `v3.0.0.0` of
`se7enxweb/exponential-platform-dxp-skeleton` instead, and resolve the conflicts in `composer.json` and `config/`.

## Recipes and configuration

Symfony Flex now selects the `6.0` recipe slot ([The recipes 6.0 slot](the-recipes-6-0-slot.md)). List what
changed and apply it, one recipe at a time, reviewing each diff:

```bash
composer recipes
composer recipes:update
```

## The database

The 6.0 kernel brings its database changes as Doctrine migrations of the core. List them, try them, then run them:

```bash
php bin/console ibexa:doctrine:migrations:status
php bin/console ibexa:doctrine:migrations:migrate --dry-run
php bin/console ibexa:doctrine:migrations:migrate
```

The 6.0 migrations make `ibexa_content_version.contentobject_id` mandatory and unique per version number on every
database, convert the JSON column `ibexa_setting.value` on MariaDB to the form 6.0 creates (JSON without a type
comment), and turn the SERIAL columns of the core tables into identity columns on PostgreSQL. Each one is skipped
where the database already has the 6.0 form. The content language bitmask is unchanged: the core keeps it, so an
Exponential legacy kernel on the same database keeps working.

Then run the migrations of your own project, if it has any (`php bin/console doctrine:migrations:migrate`).

## Clear the caches and check

```bash
php bin/console cache:clear
php bin/console about
```

Then check the front page, the admin sign-in at `/adminui/`, REST and GraphQL, and reindex the search
([Reindexing](../reindexing.md)).

## Rolling back

Restore the database and the project files from the backup, and `composer install` on the restored
`composer.lock`. A 3.0 database is not used with 2.x code.

## Related pages

- [Installing DXP v3.0](installing-dxp-v3.md)
- [Requirements for DXP v3.0](requirements-for-dxp-v3.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
