---
title: "7x Synergy in your project: one framework package per platform line"
audience: dxp-developer, developer
category: dxp-development
order: 54
summary: Why 7x Synergy (se7enxweb/synergy) exists and how a project uses it. One package per Symfony line (3.4 for Exponential Platform Legacy 2.5, 5.4 for DXP 4.6, 7.4 for DXP 5.x, 8.2 for DXP 6.0), security fixes on every maintained line, the replace mechanism and how Composer's security blocking treats it, the DXP metapackages that require it, and config/packages/synergy.yaml from the sevenx-recipes Flex recipe.
keywords: 7x Synergy, Synergy, se7enxweb/synergy, symfony/symfony, replace, Composer, security blocking, block-insecure, audit, advisories, ignore-id, Flex, recipe, sevenx-recipes, synergy.yaml, metapackage, exponential-platform-dxp, Symfony 3.4, Symfony 5.4, Symfony 7.4, Symfony 8
type: help
---
# 7x Synergy in your project: one framework package per platform line

[7x Synergy](7x-synergy.md) is the PHP framework maintained by 7x: the 7x fork that carries the Symfony framework
forward, published as the Composer package `se7enxweb/synergy` from the repository
[se7enxweb/synergy](https://github.com/se7enxweb/synergy). This page explains why it exists, which line each
generation of Exponential Platform uses, how Composer resolves it, and what a project needs in its configuration.

## Contents

1. [What 7x Synergy is](#what-7x-synergy-is)
2. [One line per platform generation](#one-line-per-platform-generation)
3. [Why it exists](#why-it-exists)
4. [How replace works](#how-replace-works)
5. [Composer's security blocking and replace](#composers-security-blocking-and-replace)
6. [How projects use it](#how-projects-use-it)
7. [Links](#links)

## What 7x Synergy is

- **One package with the whole framework.** `se7enxweb/synergy` holds every Symfony component and bundle of its line,
  as `symfony/symfony` once did. The PHP namespace stays `Symfony\`, so application code, bundles, configuration
  keys and service names stay exactly as they are.
- **One branch per Symfony line.** Each maintained branch of the repository (`3.4`, `5.4`, `6.4`, `7.4`, `8.0` to
  `8.3`) is released as its own version line of the same package: `v3.4.x`, `v5.4.x`, `v7.4.x`, `v8.2.x` and so on.
- **The successor of `se7enxweb/symfony`.** The fork was published under that name up to `v3.4.60`; from `v3.4.61`
  (18 December 2026) it is `se7enxweb/synergy`, and Synergy replaces the old name, so projects that still require it
  keep resolving.
- **MIT licensed**, like Symfony. All upstream work keeps its credit and its license.

## One line per platform generation

Every generation of Exponential Platform requires the Synergy line that matches its Symfony version. The constraints
below are the ones in the `composer.json` of the metapackage `se7enxweb/exponential-platform-dxp`, branch by branch.

| Platform generation | Metapackage branch | Requires | Symfony API | PHP of the Synergy line |
|---|---|---|---|---|
| Exponential Platform Legacy 2.5 | `2.5` | `se7enxweb/synergy ~3.4.62` | Symfony 3.4 | 5.5.9 and newer, tested on 8.0 to 8.4 |
| Exponential Platform DXP 4.6 | `4.6`, `4.6.x-LB` | `se7enxweb/synergy ~5.4.61` | Symfony 5.4 | 7.2.5 and newer |
| Exponential Platform DXP 5.x | `5.x` | `se7enxweb/synergy ~7.4.29` | Symfony 7.4 | 8.2 and newer |
| Exponential Platform DXP 6.0 | `6.0` | `se7enxweb/synergy ~8.2.4` (Synergy 8) | Symfony 8.2 | 8.4.1 and newer |

The tilde keeps a project on its line: `~7.4.29` takes every later `7.4.x` release and never moves to `8.x`.
Synergy 6.4 and the other 8.x lines (8.0, 8.1, 8.3) are released as well, for projects that build on those Symfony
versions directly.

## Why it exists

- **Security fixes on lines upstream no longer maintains.** Symfony 3.4 and 5.4 are past their upstream support.
  7x follows the advisories published for Symfony and backports every fix that applies to a maintained Synergy line,
  with its tests, and releases it as the next version of that line. `v3.4.60`, for example, brought 35 CVE fixes from
  Symfony 5.4, 6.4 and 7.x to the 3.4 line. The lines that follow upstream (6.4 and newer) are kept in step with
  Symfony's own branches.
- **Current PHP on long-lived platforms.** The 3.4 and 5.4 lines run on current PHP 8 releases, so a platform built on
  them can move to a supported PHP without a framework migration.
- **One package instead of dozens.** A project requires one framework package rather than fifty to seventy separate
  `symfony/*` components that must all agree on a version. The Synergy 8.2 package replaces 72 package names, the 7.4
  package 69, the 5.4 package 64 and the 3.4 package 54. One version number tells you exactly which framework code is
  installed.
- **A published version never changes.** A fix always arrives as a new version, so a lock file always means the same
  code.

## How replace works

The `composer.json` of `se7enxweb/synergy` has a `replace` section that names `symfony/symfony`, every `symfony/*`
component and bundle of its line, and `se7enxweb/symfony`, each at `self.version`:

```json
"replace": {
    "se7enxweb/symfony": "self.version",
    "symfony/symfony": "self.version",
    "symfony/console": "self.version",
    "symfony/http-kernel": "self.version"
}
```

(an excerpt; the real section lists every component of the line)

For Composer, this means:

- When any package requires `symfony/http-kernel`, `symfony/console` or another replaced name, Synergy satisfies the
  requirement, at Synergy's own version. A bundle that asks for `symfony/console ^7.4` is satisfied by Synergy
  `7.4.29`.
- Composer never installs a replaced package next to the package that replaces it, so the separate `symfony/*`
  packages of those names do not end up in `vendor/` alongside Synergy.
- Packages that are not part of the framework (`symfony/flex`, `symfony/runtime`, `symfony/monolog-bundle`, the
  polyfills and the like) are not replaced and are installed from Symfony as usual.

## Composer's security blocking and replace

Composer checks security advisories while it resolves dependencies: with security blocking on (`audit.block-insecure`,
the default), a package version that an advisory affects is removed from the candidates, and `composer audit` reports
it. Composer matches advisories against **every name a package replaces, at the package's own version**. An advisory
published for `symfony/http-foundation` versions below a certain upstream release therefore also matches the
Synergy release with the same version number, whether or not the Synergy line already carries the fix.

On the lines that follow upstream this rarely matters, because their version numbers keep pace with Symfony's. On
the 3.4 and 5.4 lines, where the fixes are backported, it does: the advisory's fixed versions exist only on newer
Symfony lines, so the backported Synergy release still matches the advisory's range. Projects handle this the way
the platform projects do:

- List each advisory id that the installed Synergy line has fixed in `config.policy.advisories.ignore-id` (and in
  `config.audit.ignore` for `composer audit`), with the reason as the value: the CVE, the Synergy release that fixes
  it and what the fix does.
- Keep security blocking on for everything else. Never set `COMPOSER_NO_SECURITY_BLOCKING` or
  `audit.block-insecure: false` to get past an advisory: every advisory that is not listed keeps blocking the install.

```json
"config": {
    "policy": {
        "advisories": {
            "ignore-id": {
                "PKSA-xxxx-xxxx-xxxx": "CVE-YYYY-NNNNN on symfony/http-foundation: fixed in se7enxweb/synergy 3.4.60, which backports the upstream fix."
            }
        }
    }
}
```

The release notes of each Synergy version name the CVEs it fixes, so each ignored id can be checked against them.

## How projects use it

**Through the metapackage.** A project on Exponential Platform does not need to add Synergy by hand: the metapackage
`se7enxweb/exponential-platform-dxp` requires the matching line (see the table above), and the skeleton
`se7enxweb/exponential-platform-dxp-skeleton` requires it directly as well, for example `"se7enxweb/synergy": "~8.2.4"`
on DXP 6.0. A project that used `symfony/symfony` replaces that line in its `composer.json` with `se7enxweb/synergy`
at the same Symfony line:

```bash
composer require se7enxweb/synergy:"~7.4.29"
```

**Through the Flex recipe.** Projects created from the skeleton use Symfony Flex with two recipe endpoints, the
Ibexa recipes and the 7x recipes repository [se7enxweb/sevenx-recipes](https://github.com/se7enxweb/sevenx-recipes):

```json
"extra": {
    "symfony": {
        "endpoint": [
            "https://api.github.com/repos/ibexa/recipes/contents/index.json?ref=flex/main",
            "https://api.github.com/repos/se7enxweb/sevenx-recipes/contents/index.json?ref=master",
            "flex://defaults"
        ]
    }
}
```

sevenx-recipes carries a recipe for `se7enxweb/synergy` for the 5.4, 7.4 and 8.0 lines (the 8.0 recipe serves all
8.x releases). Besides the usual framework files (`bin/console`, `public/index.php`, `src/Kernel.php`, the bundle list
and `config/packages/*.yaml`) it installs **`config/packages/synergy.yaml`**. That file exists because
FrameworkBundle switches some features off by default when it runs from a full-stack package (one that ships the
`Symfony\Bundle\FullStack` class, as `symfony/symfony` and Synergy do), where a project on the separate `symfony/*`
packages gets them as soon as the package is installed. `synergy.yaml` switches them back on:

- on the 8.x lines: `framework.form` and `framework.csrf_protection`;
- on the 5.4 line: also assets, the HTTP client, the notifier, property info, the serializer and the validator
  (both with annotation mapping), web links and UID.

Keep the file in your project. Without it, forms and CSRF protection stay off, and every form that relies on them
fails. Exponential Platform Legacy 2.5 projects use the Symfony 3.4 `app/` structure
without Flex, so they need no recipe.

## Links

- Repository: [github.com/se7enxweb/synergy](https://github.com/se7enxweb/synergy), with the
  [releases](https://github.com/se7enxweb/synergy/releases) and their notes
- Packagist: [packagist.org/packages/se7enxweb/synergy](https://packagist.org/packages/se7enxweb/synergy)
- Flex recipes: [github.com/se7enxweb/sevenx-recipes](https://github.com/se7enxweb/sevenx-recipes)
- Metapackage: [se7enxweb/exponential-platform-dxp](https://github.com/se7enxweb/exponential-platform-dxp),
  skeleton: [se7enxweb/exponential-platform-dxp-skeleton](https://github.com/se7enxweb/exponential-platform-dxp-skeleton)
- [7x Synergy: the PHP framework maintained by 7x](7x-synergy.md)
- [The se7enxweb forks and replace](the-se7enxweb-forks-and-replace.md)
- [Reading the metapackage](reading-the-metapackage.md)
- [PHP, Symfony and Node.js versions](php-symfony-and-node-versions.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
