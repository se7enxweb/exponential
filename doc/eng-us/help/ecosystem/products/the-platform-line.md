---
title: The Exponential Platform line
audience: ecosystem, developer, partner, hosting
category: ecosystem
order: 17
summary: The Symfony-based Exponential Platform line in the ecosystem - Platform 3.2.9, the dual-kernel Legacy and Nexus distributions with Exponential 6 included, the starters and skeletons, the legacy bridge, and the framework forks that keep them on current PHP.
keywords: Exponential Platform, Platform Legacy, Platform Nexus, dual kernel, Symfony, legacy bridge, Nexus starter, eZ Platform, Netgen, Media Site, forks, distributions
type: help
---
# The Exponential Platform line

"Exponential Platform is the direct continuation of the software stack known as eZ Platform" and "currently comes in
nine different distributions" (`README.md`, "What is Exponential Platform?"). The DXP has a page of its own:
[Exponential Platform DXP](platform-dxp.md).

## Contents

1. [The distributions](#the-distributions)
2. [Dual kernel: Legacy and Nexus](#dual-kernel-legacy-and-nexus)
3. [Starters and skeletons](#starters-and-skeletons)
4. [PHP ranges per line](#php-ranges-per-line)
5. [The forks underneath](#the-forks-underneath)
6. [Where to talk about it](#where-to-talk-about-it)

## The distributions

| Distribution | What the README says |
|---|---|
| Exponential Platform Legacy 5.0.x, 4.6.x, 3.3.x, 2.5.x | "Dual Kernel Symfony CMS which also includes a full copy of Exponential 6" |
| Exponential Platform 3.2.9 | "Symfony only CMS" |
| Exponential Platform Nexus 1.3.0.x | The current Nexus line: Platform v5 (DXP 5 OSS) on Symfony 7.4 with Exponential Platform Layouts 2 and SQLite as the zero-configuration default; since 1.3.0.12 (18 December 2026) a dual kernel line with the Exponential 6 kernel through Legacy Bridge 5 and the v5 database translator ([Nexus dual kernel](../../dxp-developers/nexus-dual-kernel/README.md)) |
| Exponential Platform Nexus 6 (v6.0.0.0) | Nexus on Exponential Platform DXP v3.0, Symfony 8 through 7x Synergy 8 and Exponential Platform Layouts 2.0, with the Exponential 6 kernel through Legacy Bridge 6 on one database ([Nexus 6](../../dxp-developers/nexus-6.md)) |
| Exponential Platform Nexus 1.2.0.x, 1.1.0.x, 1.0.0.x | Platform v4.x, v3.x and v2.5.x dual kernel lines, each with a full copy of Exponential 6; newest v1.2.0.11, v1.1.0.16 and 1.0.0.15, on 7x packages |

## Dual kernel: Legacy and Nexus

- **Legacy**: "Its `composer.json` requires `se7enxweb/exponential` and `se7enxweb/legacy-bridge`, so Exponential 6
  runs next to the Symfony platform" ([Exponential Platform Legacy](../../who-is-the-exponential-foundation.md#exponential-platform-legacy)).
  For sites that "want Symfony beside them and move forward step by step" ([Legacy bridge](../../../features/6.0/legacy-bridge.md)).
- **Nexus**: "Platform v2/v3/v4/v5 + Exponential v6.x (Legacy) + Netgen Media Site + NG Layouts"; it ships the layouts
  editor, with a CJW flavor and a starter ([Exponential Platform Nexus](../../who-is-the-exponential-foundation.md#exponential-platform-nexus)).
  For "Agencies and teams who want a complete website with demo content, layouts and an administration in minutes".

## Starters and skeletons

| You want | Use | Read |
|---|---|---|
| A Symfony 7.4 / PHP 8.4+ site with layouts, REST and GraphQL | `exponential-platform-nexus-starter` or `exponential-platform-dxp-skeleton` | [Nexus starter](../../../features/6.0/platform-nexus-starter.md), [DXP skeleton](../../../features/6.0/platform-dxp-skeleton.md) |
| To keep an Exponential 6 site and add Symfony | `se7enxweb/legacy-bridge` | [Legacy bridge](../../../features/6.0/legacy-bridge.md) |
| A platform database without a server | SQLite install | [SQLite for the platform](../../../features/6.0/platform-sqlite-install.md) |

Source: [The Exponential platform ecosystem](../../../history/ecosystem.md), "How to choose".

## PHP ranges per line

As of the releases of 18 December 2026 ([release notes](../../dxp-developers/nexus-dual-kernel/release-notes-2026-12-18.md)):

| Line | PHP |
|---|---|
| Exponential Platform Nexus 6 (v6.0.0.0, dual kernel) | 8.4 to 8.6 |
| Exponential Platform Nexus 1.3.0.x (1.3.0.16, dual kernel, on DXP v0.0.0.8 and 7x Synergy 7.4) | 8.4 to 8.6 |
| Exponential Platform Nexus 1.2.0.x (v1.2.0.11), 1.1.0.x (v1.1.0.16), 1.0.0.x (1.0.0.15) | 8.2 to 8.6, 8.0 to 8.6, 8.1 to 8.6 |
| Nexus v5 starter | 8.4 or newer |
| Exponential Platform DXP v3.0 (skeleton `6.x`, metapackage `6.0`, Platform 6 on Symfony 8; [DXP v3.0](../../dxp-developers/dxp-v3/README.md)) | 8.4 to 8.7 |
| Exponential Platform DXP v3.0: metapackage v6.0.0.2 (7x Synergy 8.2), skeleton v3.0.0.1, starter 2.0.0.0 | 8.4 to 8.7 |
| Exponential Platform DXP v5 (metapackage v0.0.0.8, 7x packages only on 7x Synergy 7.4; skeleton v2.0.0.10; the DXP starter 1.x) | 8.3 to 8.7 |
| Platform core (`se7enxweb/exponential-platform-dxp-core`) 6.0.0.4, 5.1.4, 4.6.33.1 | 8.4 to 8.7, 8.3 to 8.6, as DXP 4.6 |
| Exponential Platform DXP 4.6 (metapackage v4.6.33.1 on 7x Synergy 5.4, v4 skeleton v1.0.0.6; with Legacy Bridge: v1.2.0.0) | 7.4 to 8.7 (tested 7.4 to 8.6) |
| Exponential Platform DXP 3.3 (v3.3.44.2) and 2.5 (v2.5.32.2) on 7x packages | as their packages; 2.5: 7.4 and 8.x |
| Exponential Platform DXP v3.0 with Legacy Bridge (v1.5.0.0) | 8.4 to 8.7 |
| `se7enxweb/site-bundle` 5.1.x (Nexus 1.3) | 8.4 or newer |
| `se7enxweb/site-bundle` 5.0.x (Platform Legacy 5) | 8.3 |
| `se7enxweb/legacy-bridge` 5.x (v5.0.15) | `^8.4` |
| `se7enxweb/legacy-bridge` 4.x (v4.0.0.8, DXP 4.6 with the Legacy Bridge) | `^8.0`, with a session handler for PHP 8.6 |

The older Nexus lines are on [Distributions](../../../DISTRIBUTIONS.md#5-exponential-platform-nexus); every DXP line
with the version to require is on [The DXP lines on 7x packages](../../dxp-developers/dxp-lines-on-7x-packages.md).

## The forks underneath

The line runs on current PHP because 7x maintains forks of the packages it depends on: the content repository
kernels, the admin UIs, field types, search, HTTP cache, GraphQL, the legacy bridge, layouts-core, and the Symfony
3.4, Twig 2.x and Doctrine forks for PHP 8.4 and 8.5. Each has a page in
[The Exponential platform ecosystem](../../../history/ecosystem.md); which fork replaces which upstream package is in
the [package map](../../../specifications/6.0/platform-package-map.md).

## Where to talk about it

- Website: <https://platform.exponential.earth>.
- Forum: <https://share.exponential.earth/forums/exponential-platform> (`README.md`).

## Related pages

- [Products](README.md)
- [Exponential Platform DXP](platform-dxp.md)
- [Migrating from eZ Platform and Ibexa](../../hosting/migrations/from-ez-platform-and-ibexa.md)
- [Upstream projects and forks](../php-stack/upstream-projects-and-forks.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
