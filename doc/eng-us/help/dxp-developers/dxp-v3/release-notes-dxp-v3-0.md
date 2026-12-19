---
title: "Release notes: DXP v3.0"
audience: dxp-developer, developer, admin
category: dxp-development
order: 5
summary: What Exponential Platform DXP v3.0 contains - the 6.x skeleton line, the Platform 6 kernel synced with Ibexa Open Source 6.0, Symfony 8, the 6.0 recipe slot - and the branch changes that came with it.
keywords: release notes, DXP v3.0, 3.0, 6.x, 6.0, Platform 6, Symfony 8, skeleton, metapackage, recipes 6.0, 5.x, v2.0.0.8
type: help
---
# Release notes: DXP v3.0

[DXP v3.0: start here](README.md) · [Upgrading DXP 2.x to 3.0](upgrading-dxp-2-x-to-3-0.md)

**Exponential Platform DXP v3.0** (metapackage `v6.0.0.1`, skeleton `v3.0.0.0`, starter `2.0.0.0`), released on 19 December 2026.

## Highlights

- **A new line.** The skeleton's branch `6.x` installs the metapackage `se7enxweb/exponential-platform-dxp` at
  `6.0.x-dev`, the Platform 6 kernel synced with upstream Ibexa Open Source 6.0 into the se7enxweb forks.
- **Symfony 8.** The framework packages require `^8.1`; with them `symfony/monolog-bundle` `^4.0` and
  `doctrine/doctrine-bundle` `^3.1`.
- **PHP 8.4 to 8.7.**
- **Recipes.** The `6.0` slot of `se7enxweb/sevenx-recipes` ([The recipes 6.0 slot](the-recipes-6-0-slot.md)).
- **Tested in CI**: fresh installs with `composer create-project` on PHP 8.4, 8.5 and 8.6, on SQLite and MariaDB, with the asset build and browser checks of the front page and the administrator sign-in.

## Branches of the skeleton

| Branch | Line |
|---|---|
| `6.x` | DXP v3.0, from `v3.0.0.0` on; the default branch since 19 December 2026 |
| `5.x` | DXP 2.x, renamed from `master` on 18 December 2026; newest release `v2.0.0.8` |
| `4.6` | the 4.6 line |

## Install and upgrade

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:^3.0 my-project
```

From DXP 2.x: [Upgrading DXP 2.x to 3.0](upgrading-dxp-2-x-to-3-0.md).

## Links

- [The release on GitHub](https://github.com/se7enxweb/exponential-platform-dxp-skeleton/releases/tag/v3.0.0.0)
- [The skeleton](https://github.com/se7enxweb/exponential-platform-dxp-skeleton/tree/6.x),
  [the metapackage](https://github.com/se7enxweb/exponential-platform-dxp/tree/6.0)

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
