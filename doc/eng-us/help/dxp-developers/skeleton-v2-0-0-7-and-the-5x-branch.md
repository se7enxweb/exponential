---
title: "DXP skeleton v2.0.0.7 and the 5.x branch"
audience: dxp-developer, developer
category: dxp-development
order: 54
summary: The development branch of Exponential Platform DXP and its skeleton is named 5.x (formerly master). Create new projects from skeleton v2.0.0.7, which requires the metapackage at 5.x-dev; existing projects change dev-master to 5.x-dev. The 6.x line (DXP v3.0, Symfony 8, PHP 8.4 to 8.6) is in progress.
keywords: skeleton, v2.0.0.7, 5.x, 5.x-dev, dev-master, master, branch rename, create-project, exponential-platform-dxp, exponential-platform-dxp-skeleton, upgrade, 6.x, Symfony 8
type: help
---
# DXP skeleton v2.0.0.7 and the 5.x branch

On 18 December 2026 the development branch of `se7enxweb/exponential-platform-dxp` (the metapackage) and of
`se7enxweb/exponential-platform-dxp-skeleton` was renamed from `master` to **`5.x`**, the name of the Platform 5 line
it carries. The old URLs (`.../tree/master`) redirect to the new branch. The metapackage also has the upstream
branches **`5.0`** and **`6.0`**.

**Skeleton v2.0.0.7 installs from the renamed 5.x branch.** It requires `se7enxweb/exponential-platform-dxp` at
`5.x-dev`; Symfony Flex applies recipe slot 5.1, the same recipe earlier projects received.

## Contents

1. [New projects](#new-projects)
2. [Existing projects](#existing-projects)
3. [What changed in v2.0.0.7](#what-changed-in-v2007)
4. [The 6.x line](#the-6x-line)
5. [Related pages](#related-pages)

## New projects

Create new projects from v2.0.0.7 or later; `create-project` picks the newest release by itself:

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:^2.0.0.7 my-project
```

Skeleton releases up to v2.0.0.6 require the metapackage at `dev-master`, a branch name Composer no longer finds, so
use v2.0.0.7 for every new project.

## Existing projects

A project created from v2.0.0.6 or earlier names the metapackage at `dev-master` in its `composer.json`. Change that
one line and update:

```json
"se7enxweb/exponential-platform-dxp": "5.x-dev",
```

```bash
composer update se7enxweb/exponential-platform-dxp --with-all-dependencies
```

Check that your `composer.json` names no other package at `dev-master` from these two repositories. Nothing else in
the project changes: the code on the branch is the same, only its name moved.

## What changed in v2.0.0.7

- The skeleton requires `se7enxweb/exponential-platform-dxp` at `5.x-dev` instead of `dev-master`.
- The skeleton's own development line is the `5.x` branch, and its branch alias is removed (branch `5.x` installs as
  `5.x-dev`).
- The install tests run on the `5.x` branch: `composer create-project`, an install on SQLite and MariaDB, the front
  page and the administrator sign-in, on PHP 8.3, 8.4, 8.5 and 8.6 (8 of 8 checks).

Release notes: [v2.0.0.7](https://github.com/se7enxweb/exponential-platform-dxp-skeleton/releases/tag/v2.0.0.7).

## The 6.x line

The next line, **6.x** (Exponential Platform DXP v3.0 on Symfony 8, PHP 8.4 to 8.6), is in progress on the `6.x`
branch of the skeleton. It has no release yet; this documentation names it once it does.

## Related pages

- [Installing with the skeleton](installing-with-the-skeleton.md)
- [Reading the metapackage](reading-the-metapackage.md)
- [Updating DXP](updating-dxp.md)
- [Release notes: the platform releases of 18 December 2026](nexus-dual-kernel/release-notes-2026-12-18.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
