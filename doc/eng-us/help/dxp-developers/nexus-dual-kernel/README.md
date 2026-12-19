---
title: "Nexus dual kernel: start here"
audience: dxp-developer, developer
category: dxp-development
order: 0
summary: Exponential Platform Nexus 1.3.0.12 runs two kernels in one installation - Platform 5 and the Exponential 6 kernel - through Legacy Bridge 5 and the v5 database translator, on one shared database. What that means, what you get, and where to read on.
keywords: Nexus, Exponential Platform Nexus, 1.3.0.12, dual kernel, two kernels, Exponential 6, Platform 5, legacy bridge, legacy-bridge 5, database translator, legacy_site, legacy_admin, ezpublish_legacy, shared database
type: help
---
# Nexus dual kernel: start here

**Exponential Platform Nexus 1.3.0.12** (`se7enxweb/exponential-platform-nexus`, branch `1.3.0.x`) is a dual kernel
distribution. One installation runs the **Platform 5 kernel** (Symfony 7.4, the Admin UI, Exponential Platform Layouts 2,
the site bundles, Tags and the Site API) and the **Exponential 6 kernel** (`ezpublish_legacy`, the legacy front end
and the legacy administration) side by side. Both kernels read and write **one database**.

Two packages join them:

- **Legacy Bridge 5** (`se7enxweb/legacy-bridge ^5.0.15`) runs the Exponential 6 kernel inside the Symfony
  application and serves its siteaccesses.
- **The v5 database translator** (`se7enxweb/sevenx_exponential_platform_v5_database_translator` 1.0.2) lets the
  Exponential 6 kernel work on the Platform's `ibexa_*` tables: it rewrites the kernel's `ez*` table SQL as it goes
  out and maps the result rows back as they come in.

## Contents

1. [What you get](#what-you-get)
2. [Who it is for](#who-it-is-for)
3. [Proven in CI](#proven-in-ci)
4. [The pages of this section](#the-pages-of-this-section)
5. [Related pages](#related-pages)

## What you get

| Part | In Nexus 1.3.0.12 |
|---|---|
| Platform kernel | Platform 5 (`se7enxweb/exponential-platform-dxp`), Symfony 7.4 |
| Exponential 6 kernel | `ezpublish_legacy/`, served through Legacy Bridge 5 |
| Site | the media site, synced with `netgen/media-site` 1.3, with Exponential Platform Layouts 2 |
| Platform siteaccesses | the demo front ends and `adminui` (the Admin UI at `/adminui/`) |
| Exponential 6 siteaccesses | `legacy_site` (front end, `/legacy_site/`) and `legacy_admin` (administration, `/legacy_admin/`), in the group `legacy_group`, languages `eng-GB` and `ger-DE` |
| Database | one database for both kernels: MySQL or MariaDB, PostgreSQL, or SQLite |
| PHP | 8.4 to 8.6 |

Content written by one kernel is read by the other: an object published in `/legacy_admin/` shows on the Platform
front end, and an object created in the Admin UI opens in the legacy administration.

## Who it is for

- **Teams with an Exponential 6 site** who want the Symfony platform, Exponential Platform Layouts and the Admin UI next to
  it, on current PHP, without leaving the legacy kernel behind.
- **New projects** that want the Nexus demo site and also the Exponential 6 kernel's modules, templates and
  extensions.

If you want a Platform 5 site without the Exponential 6 kernel, the Nexus v5 starter
(`se7enxweb/exponential-platform-nexus-starter`) is that project; see
[Choosing DXP, Legacy, Nexus or Exponential 6](../choosing-dxp-legacy-nexus-or-exponential-6.md).

## Proven in CI

The project's `dual-kernel` workflow installs the demo from scratch on every combination of **PHP 8.4, 8.5 and 8.6**
with **MariaDB 10.11, PostgreSQL 16 and SQLite**, builds the assets, and checks:

- the Platform front page with Exponential Platform Layouts;
- the Admin UI login at `/adminui/login`;
- the Exponential 6 front end at `/legacy_site/` and the login of `/legacy_admin/`;
- content written by each kernel and read by the other.

All 9 of 9 jobs are green for 1.3.0.12.

## The pages of this section

| Page | What it answers |
|---|---|
| [Installing Nexus with both kernels](installing-nexus-with-both-kernels.md) | `composer create-project`, the install command, what the project scripts do, the first checks |
| [Siteaccesses and legacy settings](siteaccesses-and-legacy-settings.md) | `legacy_site`, `legacy_admin`, `legacy_group`, the languages, where the INI settings live and how they are injected |
| [The database translator](the-database-translator.md) | how the Exponential 6 kernel works on the `ibexa_*` tables, what it rewrites, and what to keep in mind |
| [PostgreSQL notes](postgresql-notes.md) | serial ids from the Platform's sequences, `md5()` without pgcrypto, and checks for a PostgreSQL install |
| [Release notes: the releases of 18 December 2026](release-notes-2026-12-18.md) | Nexus 1.3.0.12 and the packages released with it |
| [Upgrading Nexus 1.3.0.11 to 1.3.0.12](upgrading-nexus-1-3-0-11-to-1-3-0-12.md) | the steps from the previous release to the dual kernel release |

## Related pages

- [Choosing DXP, Legacy, Nexus or Exponential 6](../choosing-dxp-legacy-nexus-or-exponential-6.md)
- [PHP, Symfony and Node.js versions](../php-symfony-and-node-versions.md)
- [Exponential Platform Nexus: a finished site in minutes](../../../features/6.0/platform-nexus-starter.md)
- [Legacy bridge](../../../features/6.0/legacy-bridge.md)
- [Exponential 6 and Exponential Platform Nexus](../../../install/migration/exponential-platform-nexus.md)
- [Distributions](../../../DISTRIBUTIONS.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
