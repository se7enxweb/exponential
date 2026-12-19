---
title: Choosing DXP, Legacy, Nexus or Exponential 6
audience: dxp-developer
category: dxp-development
order: 4
summary: A decision guide for developers - which product of the Exponential family fits a project, with the questions to ask, a comparison table read from each distribution's packages, and the traps (the Nexus v5 starter has no legacy kernel while Nexus 1.3.0.12 has both kernels, the DXP has no layouts editor).
keywords: choose, comparison, DXP, Legacy, Nexus, Exponential 6, dual kernel, legacy bridge, Symfony, layouts, which product, decision
type: help
---
# Choosing DXP, Legacy, Nexus or Exponential 6

This page is for developers and technical leads who must pick a product before a project starts. It compares the
four candidates on facts read from their packages and documentation, and gives the questions that decide.

## Contents

1. [Three questions first](#three-questions-first)
2. [The comparison](#the-comparison)
3. [Decisions by situation](#decisions-by-situation)
4. [Traps](#traps)
5. [Changing your mind later](#changing-your-mind-later)

## Three questions first

1. **Symfony or PHP only?** If the team wants Symfony controllers, Twig and Doctrine, the platform line fits. If the
   team wants a CMS kernel with no framework underneath, Exponential 6 fits.
2. **Is there an Exponential 6 site to keep?** Then the dual-kernel distributions (Legacy, and Nexus on every line, 1.3.0.x since 1.3.0.12)
   keep it running beside Symfony.
3. **Do editors need to arrange pages with blocks?** The DXP ships only the Layouts core, not an editor. Nexus ships
   the Exponential Platform Layouts editor for Symfony; Exponential 6 has Exponential Layouts in the legacy kernel.

## The comparison

| | Exponential Platform DXP | Exponential Platform Legacy | Exponential Platform Nexus | Exponential 6 |
|---|---|---|---|---|
| Kernel | Platform v5; Platform 6 on Symfony 8 with DXP v3.0 ([DXP v3.0](dxp-v3/README.md)) | Platform plus the Exponential 6 kernel | Platform plus the Exponential 6 kernel on every line; the current 1.3.0.x line (since 1.3.0.12) is DXP 5 with Exponential Platform Layouts 2, Legacy Bridge 5 and the v5 database translator ([Nexus dual kernel](nexus-dual-kernel/README.md)); the v5 starter is Platform only | Exponential 6 |
| Framework | Symfony 7.4 | Symfony (per line) | Symfony (per line; 7.4 for 1.3 and the v5 starter) | none |
| PHP | 8.3 or newer | per line | 8.4 to 8.6 for 1.3; 8.4 or newer for the v5 starter | see [Getting started](../getting-started.md) |
| Templates | Twig | Twig and `.tpl` | Twig (and `.tpl` on the dual-kernel lines) | `.tpl` |
| Page builder | Layouts core only, no editor | per line | Exponential Platform Layouts with its editor | Exponential Layouts |
| Demo content | none | per line | yes | site packages |
| Start with | [DXP skeleton](../../features/6.0/platform-dxp-skeleton.md) | [Legacy bridge](../../features/6.0/legacy-bridge.md) | [Nexus starter](../../features/6.0/platform-nexus-starter.md) | [Getting started](../getting-started.md) |

Sources: the metapackage requirements, [Exponential Platform Nexus: a finished site in minutes](../../features/6.0/platform-nexus-starter.md#what-it-is)
(the table of lines), [Legacy bridge](../../features/6.0/legacy-bridge.md#which-version-for-which-platform) and
[Which product is for you](../who-is-the-exponential-foundation.md#which-product-is-for-you).

## Decisions by situation

| Situation | Choose | Why |
|---|---|---|
| New project, Symfony team, content through APIs and Twig | DXP | Clean single kernel, REST and GraphQL included |
| New project, editors must build pages from blocks, Symfony team | Nexus (1.3 or the v5 starter) | Ships the Exponential Platform Layouts editor and a demo site |
| An Exponential 6 site that must keep running while a Symfony front end grows | Legacy | The legacy bridge serves both kernels from one database |
| Both kernels, with the Exponential Platform Layouts editor and a demo site, on Platform v5 | Nexus 1.3.0.12 | Legacy Bridge 5 and the v5 database translator run the Exponential 6 kernel on the Platform database ([Nexus dual kernel](nexus-dual-kernel/README.md)) |
| A site on eZ Platform 3.3 or Ibexa OSS 4.6 to modernize | DXP (v5) or the [4.6.x skeleton](the-v4x-skeleton.md) | Same content model lineage ([Coming from Ibexa OSS or eZ Platform](coming-from-ibexa-oss-or-ez-platform.md)) |
| A CMS with a shop, workflows and multisite on PHP only | Exponential 6 | Those features are in its kernel |
| Learning, a tiny site | Exponential Basic | [Which product is for you](../who-is-the-exponential-foundation.md#which-product-is-for-you) |

## Traps

- **"Every Nexus is the same."** Nexus 1.3.0.12 and later run Platform v5 and the Exponential 6 kernel side by side; the
  v5 starter runs Platform v5 alone ([Nexus dual kernel: start here](nexus-dual-kernel/README.md)). Pick by what you need.
- **"The DXP has a layouts editor."** It does not. `se7enxweb/layouts-core` is the model and rendering core
  ([Layouts core in the DXP](layouts-core-in-dxp.md)).
- **"Legacy means old."** "Legacy" is the Exponential 6 kernel running beside a Symfony platform; Exponential 6 itself
  is the maintained line ([Knowing the product family](../advocates/knowing-the-product-family.md#common-mix-ups)).
- **Version numbers.** Nexus has four lines, `1.0.0.x` to `1.3.0.x`; `1.3.0.x` (newest `1.3.0.12`) is the current
  one and the place to start. The `v2.5.0.x` tags GitHub shows as "Latest" belong to `master`, which is not a Nexus
  line. Always name a version when you create a Nexus project
  (`composer create-project se7enxweb/exponential-platform-nexus:1.3.0.12 nexus`); without one, Composer can pick an
  upstream tag ([Nexus starter](../../features/6.0/platform-nexus-starter.md#what-it-is)).

## Changing your mind later

- DXP to Nexus: both are Platform v5 projects; adding the layouts packages a Nexus project uses is a Composer
  change, but test it on a copy, because Layouts 2.0 needs PHP 8.4
  ([Layouts on the platform](../../features/6.0/platform-layouts-core-fork.md#limits)).
- Exponential 6 to the platform: plan a content migration, or run both kernels with the legacy bridge during the
  move ([Coming from Exponential 6](coming-from-exponential-6.md)).

## Related pages

- [What the DXP ships and what it does not](what-the-dxp-ships-and-what-it-does-not.md)
- [Knowing the product family](../advocates/knowing-the-product-family.md)
- [Migrating customers from eZ Platform and Ibexa](../hosting/migrations/from-ez-platform-and-ibexa.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
