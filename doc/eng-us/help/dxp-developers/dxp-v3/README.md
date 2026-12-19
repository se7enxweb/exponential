---
title: "Exponential Platform DXP v3.0: start here"
audience: dxp-developer, developer
category: dxp-development
order: 0
summary: Exponential Platform DXP v3.0 is the 6.x line of the DXP skeleton - the Platform 6 kernel, synced with upstream Ibexa Open Source 6.0, on Symfony 8. What it contains, which branches and packages make it, and where to read on.
keywords: DXP v3.0, DXP 3.0, Exponential Platform DXP, Platform 6, 6.x, 6.0, 6.0.x-dev, Symfony 8, skeleton, metapackage, exponential-platform-dxp-skeleton, exponential-platform-dxp, recipes 6.0, upgrade 2.x to 3.0
type: help
---
# Exponential Platform DXP v3.0: start here

**Exponential Platform DXP v3.0** is the next generation of the DXP: the skeleton
`se7enxweb/exponential-platform-dxp-skeleton` on its branch `6.x`, which installs the metapackage
`se7enxweb/exponential-platform-dxp` at `6.0.x-dev`. That metapackage carries the **Platform 6 kernel**, synced
with upstream Ibexa Open Source 6.0 into the se7enxweb forks, on **Symfony 8**. Like the DXP v5 line, it is a
Symfony-only platform: it ships no Exponential 6 kernel and no layouts editor.

The first release of the line is `v3.0.0.0`, released on 19 December 2026.

## Contents

1. [The lines of the skeleton](#the-lines-of-the-skeleton)
2. [What you get](#what-you-get)
3. [Who it is for](#who-it-is-for)
4. [The pages of this section](#the-pages-of-this-section)
5. [Related pages](#related-pages)

## The lines of the skeleton

| Skeleton branch | Releases | Metapackage | Platform kernel | Symfony |
|---|---|---|---|---|
| `6.x` (the default branch since 19 December 2026) | DXP v3.0: `v3.0.0.0` and on | `se7enxweb/exponential-platform-dxp` `6.0.x-dev` (branch `6.0`) | Platform 6 (Ibexa Open Source 6.0) | 8 |
| `5.x` (renamed from `master` on 18 December 2026) | `v2.0.0.0` to `v2.0.0.8` | `5.x-dev` (branch `5.x`) | Platform 5 (Ibexa Open Source 5.0) | 7.4 |
| `4.6` | the 4.6 line | `4.6.x-dev` (branch `4.6`) | Ibexa Open Source 4.6 | 5.4 |

`v2.0.0.8` (19 December 2026) is the newest release of the 5.x line; `v2.0.0.6` and earlier no longer
install, so update to it. The 5.x and 4.6 lines stay maintained next to 6.x.

## What you get

| Part | In DXP v3.0 |
|---|---|
| Platform kernel | Platform 6: the `ibexa/*` packages at `~6.0.x-dev` (core, admin UI, content forms, REST, GraphQL, HTTP cache, search, Solr, cron, field types, design engine, user, notifications, messenger, Twig components) |
| Framework | Symfony `^8.1` (framework, console, security, forms, mailer, serializer, translation, Twig) |
| Bundles | `symfony/monolog-bundle` `^4.0`, `doctrine/doctrine-bundle` `^3.1`, `lexik/jwt-authentication-bundle` `^3.2`, `knplabs/knp-menu-bundle` `^3.1`, `friendsofsymfony/jsrouting-bundle` `^3.6` |
| Recipes | the `6.0` slot of `se7enxweb/sevenx-recipes` ([The recipes 6.0 slot](the-recipes-6-0-slot.md)) |
| PHP | 8.4 to 8.7 ([Requirements](requirements-for-dxp-v3.md)) |
| License | GPL-2.0-or-later, or proprietary |

## Who it is for

- **New Symfony projects** that start on the newest platform and Symfony generation.
- **DXP 2.x projects** (skeleton `v2.0.0.x`, Platform 5) that move to Symfony 8
  ([Upgrading DXP 2.x to 3.0](upgrading-dxp-2-x-to-3-0.md)).

For Exponential Platform Layouts, demo content or the Exponential 6 kernel next to Symfony, choose Nexus or Legacy instead
([Choosing DXP, Legacy, Nexus or Exponential 6](../choosing-dxp-legacy-nexus-or-exponential-6.md)).

## The pages of this section

| Page | What it answers |
|---|---|
| [Requirements for DXP v3.0](requirements-for-dxp-v3.md) | PHP, Symfony, Composer, databases and the checks before you install |
| [Installing DXP v3.0](installing-dxp-v3.md) | `composer create-project` on the 6.x line, the install, the first checks |
| [Upgrading DXP 2.x to 3.0](upgrading-dxp-2-x-to-3-0.md) | from the 5.x line (Platform 5, Symfony 7.4) to the 6.x line (Platform 6, Symfony 8) |
| [The recipes 6.0 slot](the-recipes-6-0-slot.md) | which Flex recipes a 6.x project gets and why |
| [Release notes: DXP v3.0](release-notes-dxp-v3-0.md) | what `v3.0.0.0` contains |

## Related pages

- [What Exponential Platform DXP is](../what-exponential-platform-dxp-is.md)
- [Installing with the skeleton](../installing-with-the-skeleton.md) (the 5.x line)
- [PHP, Symfony and Node.js versions](../php-symfony-and-node-versions.md)
- [Distributions](../../../DISTRIBUTIONS.md#6-exponential-platform-dxp)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
