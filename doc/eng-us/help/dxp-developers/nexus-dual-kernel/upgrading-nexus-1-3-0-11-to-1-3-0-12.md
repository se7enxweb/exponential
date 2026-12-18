---
title: Upgrading Nexus 1.3.0.11 to 1.3.0.12
audience: dxp-developer, developer, admin
category: dxp-development
order: 6
summary: The steps from Exponential Platform Nexus 1.3.0.11 to 1.3.0.12, the dual kernel release - back up, bring the project files of the release into your project (composer.json, the legacy configuration, src/LegacySettings and src/ezpublish_legacy, bin/install-legacy-links), update with Composer, run the legacy scripts, clear the caches and check both kernels.
keywords: upgrade, update, Nexus, 1.3.0.11, 1.3.0.12, dual kernel, composer update, legacy-bridge 5.0.15, database translator, site-bundle 5.1, install-legacy-links, ez_publish_legacy.yaml, legacy_site, legacy_admin, rollback
type: help
---
# Upgrading Nexus 1.3.0.11 to 1.3.0.12

Nexus 1.3.0.12 adds the Exponential 6 kernel next to Platform 5. Your content stays where it is: the Exponential 6
kernel works on the same `ibexa_*` tables through the [database translator](the-database-translator.md). The upgrade
is a project update: new packages, new configuration and the legacy settings.

[Nexus dual kernel: start here](README.md) · [Release notes](release-notes-2026-12-18.md)

## Contents

1. [Before you start](#before-you-start)
2. [Bring the project files in](#bring-the-project-files-in)
3. [Update with Composer](#update-with-composer)
4. [The legacy side](#the-legacy-side)
5. [Clear the caches and check](#clear-the-caches-and-check)
6. [Rolling back](#rolling-back)
7. [Related pages](#related-pages)

## Before you start

- **PHP 8.4, 8.5 or 8.6** with the PHP extension of your database for both kernels (`mysqli`, `pgsql` or `sqlite3`
  next to the PDO driver).
- **A backup** of the database, `var/`, `public/var/` and the project files, and a copy of the site to rehearse on.
- **PostgreSQL**: read [PostgreSQL notes](postgresql-notes.md); the translator must be 1.0.2 or newer.

## Bring the project files in

Nexus is a project, not a library: the release changes files in your project. Compare your project with the tag
`1.3.0.12` of `se7enxweb/exponential-platform-nexus` and take over these changes (merge them where you have edits
of your own):

| File | Change |
|---|---|
| `composer.json` | requires `se7enxweb/legacy-bridge ^5.0.15` and `se7enxweb/site-bundle` 5.1.x; the `ezpublish-legacy-dir` (`ezpublish_legacy`); the legacy steps in the scripts; the legacy installer plugin in `allow-plugins` |
| `config/app/packages/ibexa_siteaccess.yaml` | the siteaccesses `legacy_site` and `legacy_admin`, the group `legacy_group` with `eng-GB` and `ger-DE` |
| `config/packages/ez_publish_legacy.yaml` (new) | the INI values injected into the Exponential 6 kernel |
| `config/app/services/legacy.yaml` (new), `config/bundles.php`, `config/app/routes.yaml` | the Legacy Bridge bundles, services and routes |
| `src/EventListener/LegacyRequestListener.php`, `src/EventListener/LegacyRestListener.php`, `src/EventSubscriber/LegacyInjectedSettingsSubscriber.php` (new) | the project's legacy request handling |
| `src/LegacySettings/`, `src/ezpublish_legacy/` (new) | the Exponential 6 settings and the project's legacy extension `app` |
| `bin/install-legacy-links` (new) | links the legacy settings and code into `ezpublish_legacy/` |

If your project is a git clone of Nexus, merge the tag:

```bash
git fetch https://github.com/se7enxweb/exponential-platform-nexus.git tag 1.3.0.12
git merge 1.3.0.12
```

## Update with Composer

```bash
composer update
```

Composer installs Legacy Bridge 5, the Exponential 6 kernel into `ezpublish_legacy/`, the database translator 1.0.2
and site-bundle 5.1, and runs the project scripts.

## The legacy side

If the scripts did not run (for example `--no-scripts`), run them by hand:

```bash
php bin/install-legacy-links
php bin/console ezpublish:legacy:assets_install --symlink --relative public
php bin/console ezpublish:legacybundles:install_extensions --relative
php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php
```

Then:

- **Your host names.** If your siteaccess matching uses host names, give `legacy_site` and `legacy_admin` their
  addresses too, or keep them on the first path segment (`/legacy_site/`, `/legacy_admin/`) as the release does.
- **Sign-in.** Users sign in to an Exponential 6 siteaccess with the `user/login` policy for that siteaccess. Give
  the roles that should reach `legacy_site` or `legacy_admin` that policy.
- **Languages.** If your site has languages other than `eng-GB` and `ger-DE`, add them to the languages of
  `legacy_group`.

## Clear the caches and check

```bash
php bin/console ezpublish:legacy:script bin/php/ezcache.php --clear-all
php bin/console cache:clear
```

Check, as the release's CI does:

1. `/` and `/adminui/login` (Platform 5).
2. `/legacy_site/` and `/legacy_admin/user/login` (Exponential 6).
3. Publish a test object in `/legacy_admin/` and open it in the Admin UI; create one in the Admin UI and open it in
   `/legacy_admin/`.

## Rolling back

The release does not change the database schema, so rolling back is a project matter: restore the project files
and `vendor/` of 1.3.0.11 (or check out your previous commit and run `composer install`), then clear the caches.
Content you created with the Exponential 6 kernel in the meantime is stored in the same tables and stays visible to
the Platform. Restore the database backup only if you want to undo that content too.

## Related pages

- [Installing Nexus with both kernels](installing-nexus-with-both-kernels.md)
- [Siteaccesses and legacy settings](siteaccesses-and-legacy-settings.md)
- [Updating the DXP](../updating-dxp.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
