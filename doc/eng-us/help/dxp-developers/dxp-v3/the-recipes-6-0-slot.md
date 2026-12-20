---
title: The recipes 6.0 slot
audience: dxp-developer
category: dxp-development
order: 4
summary: Which Symfony Flex recipes a DXP v3.0 project gets - the 6.0 slot of se7enxweb/sevenx-recipes, selected by the metapackage version 6.0.x-dev - and how the slots of the other DXP lines are chosen.
keywords: recipes, Symfony Flex, slot, 6.0, 5.1, sevenx-recipes, index.json, endpoint, 6.0.x-dev, 5.x-dev, DXP v3.0
type: help
---
# The recipes 6.0 slot

[DXP v3.0: start here](README.md)

A DXP project reads its Symfony Flex recipes from three endpoints, in this order (the skeleton's `composer.json`,
`extra.symfony.endpoint`): the upstream `ibexa/recipes` (`flex/main`), then
[se7enxweb/sevenx-recipes](https://github.com/se7enxweb/sevenx-recipes) (`master`), then `flex://defaults`.

## Which slot a project gets

Flex picks the recipe slot from the version of `se7enxweb/exponential-platform-dxp` that Composer installed
(`MAINTENANCE.md` of the recipes repository):

| Metapackage branch | Composer version | Recipe slot | Contents |
|---|---|---|---|
| `6.0` | `6.0.x-dev` | **`6.0`** | the upstream `ibexa/oss` 6.0 recipe with this package's aliases, Symfony 8 (DXP v3.0) |
| `5.x` (was `master`) | `5.x-dev` | **`5.1`** | a copy of `1.3`, the DXP 5.x recipe without the Legacy Bridge (DXP 2.x) |
| `5.x-LB` | `dev-5.x-LB` | **`1.4`** | DXP 5.x with the Legacy Bridge |
| `4.6` | `4.6.x-dev` | **`4.6.x-dev`** | the 4.6 line |

The slots `5.1` and `6.0` were added on 18 December 2026; `5.1` keeps a `5.x-dev` project on exactly what a
`dev-master` project got from `1.3` before the branch was renamed.

## Check it in a project

```bash
composer recipes se7enxweb/exponential-platform-dxp
```

## Related pages

- [Upgrading DXP 2.x to 3.0](upgrading-dxp-2-x-to-3-0.md)
- [Reading the metapackage](../reading-the-metapackage.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
