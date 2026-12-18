---
title: Siteaccesses and legacy settings in Nexus
audience: dxp-developer, developer
category: dxp-development
order: 2
summary: The siteaccesses of Exponential Platform Nexus 1.3.0.12 - legacy_site and legacy_admin in legacy_group with eng-GB and ger-DE next to the Platform siteaccesses - where the Exponential 6 INI settings live in the project, which settings the project injects, and how to add your own.
keywords: siteaccess, legacy_site, legacy_admin, legacy_group, eng-GB, ger-DE, ibexa_siteaccess.yaml, ez_publish_legacy.yaml, injected settings, src/LegacySettings, settings/override, ActiveExtensions, site.ini, Nexus, dual kernel
type: help
---
# Siteaccesses and legacy settings in Nexus

In Exponential Platform Nexus 1.3.0.12 the Platform and the Exponential 6 kernel share one siteaccess list. This
page shows which siteaccess belongs to which kernel and where each kernel's settings are kept.

[Nexus dual kernel: start here](README.md)

## Contents

1. [The siteaccesses](#the-siteaccesses)
2. [Where the settings live](#where-the-settings-live)
3. [Settings the project injects](#settings-the-project-injects)
4. [Extensions of the Exponential 6 kernel](#extensions-of-the-exponential-6-kernel)
5. [Adding your own](#adding-your-own)
6. [Related pages](#related-pages)

## The siteaccesses

`config/app/packages/ibexa_siteaccess.yaml` lists all of them:

| Siteaccess | Group | Kernel | Address |
|---|---|---|---|
| `fh_eng` (default), `bold_eng`, `bold_ger` | `frontend_group`, `fh_group`, `bold_group` | Platform 5 | the demo front ends |
| `adminui` | `admin_group` | Platform 5 | `/adminui/` |
| `legacy_site` | `legacy_group` | Exponential 6 | `/legacy_site/` |
| `legacy_admin` | `legacy_group` | Exponential 6 | `/legacy_admin/` |

`legacy_group` gives both legacy siteaccesses the languages **`eng-GB`** and **`ger-DE`**, the same languages the
demo content has. Legacy Bridge 5 hands a request for a siteaccess of this group to the Exponential 6 kernel; every
other request stays with the Platform.

## Where the settings live

The Exponential 6 kernel reads INI files, as it always does. The project keeps them in `src/` and links them into
`ezpublish_legacy/` with `bin/install-legacy-links`, so a `composer install` never overwrites them:

| In the project | Linked as |
|---|---|
| `src/LegacySettings/override/` | `ezpublish_legacy/settings/override` (global overrides) |
| `src/ezpublish_legacy/app/settings/siteaccess/legacy_site/` | `ezpublish_legacy/settings/siteaccess/legacy_site` |
| `src/ezpublish_legacy/app/settings/siteaccess/legacy_admin/` | `ezpublish_legacy/settings/siteaccess/legacy_admin` |
| `src/ezpublish_legacy/app/settings/siteaccess/ngadminui/` | `ezpublish_legacy/settings/siteaccess/ngadminui` |
| `src/ezpublish_legacy/app/` | `ezpublish_legacy/extension/app` (the project's own legacy extension) |
| `src/LegacyRoot/var/site/storage/` | `ezpublish_legacy/var/site/storage` (the Exponential 6 kernel's storage) |

`legacy_admin` takes most of its administration settings (content, menus, dashboard, design, images, overrides,
toolbar) from `ngadminui`: the script links those files into its directory.

Edit the files in `src/`, then clear the caches:

```bash
php bin/console ezpublish:legacy:script bin/php/ezcache.php --clear-all
php bin/console cache:clear
```

## Settings the project injects

`config/packages/ez_publish_legacy.yaml` injects a few INI values from the Symfony side, for every legacy request:

| Setting | Value | Why |
|---|---|---|
| `site.ini [SiteSettings] DefaultAccess` | `legacy_site` | the legacy default siteaccess |
| `site.ini [SiteAccessSettings] HostMatch` | `uri` | the siteaccess is the first path segment |
| `site.ini [SiteSettings] SiteList`, `[SiteAccessSettings] AvailableSiteAccessList` | `site`, `legacy_site`, `legacy_admin` | the siteaccesses the legacy kernel knows |
| `file.ini [ClusteringSettings] FileHandler` | `eZFSFileHandler` | plain file storage, no DFS |

Injected values are global for the process. Put a value that must differ between `legacy_site` and `legacy_admin`
into that siteaccess's INI file, not into the injected settings.

## Extensions of the Exponential 6 kernel

The global override `site.ini.append.php` activates the legacy extensions. **The database translator is first**:

```ini
[ExtensionSettings]
ActiveExtensions[]=sevenx_exponential_platform_v5_database_translator
ActiveExtensions[]=app
...
```

It sets the database implementation aliases before any other extension opens a connection
([The database translator](the-database-translator.md)). Keep it first when you add extensions.

## Adding your own

- **A legacy extension**: put it under `src/ezpublish_legacy/` or require it with Composer, then add it to
  `ActiveExtensions[]` below the translator and regenerate the autoloads
  (`php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php`).
- **Another legacy siteaccess**: add it to `ibexa_siteaccess.yaml` (list and `legacy_group`), to the injected
  `SiteList` and `AvailableSiteAccessList`, give it a settings directory under
  `src/ezpublish_legacy/app/settings/siteaccess/`, and a link in `bin/install-legacy-links`.
- **Another language**: add it in the Admin UI or the legacy administration (one database, so both kernels see it)
  and to the languages of the siteaccess group.

## Related pages

- [Installing Nexus with both kernels](installing-nexus-with-both-kernels.md)
- [Siteaccesses: site and admin](../siteaccesses-site-and-admin.md)
- [Legacy bridge](../../../features/6.0/legacy-bridge.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
