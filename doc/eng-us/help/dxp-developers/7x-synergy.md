---
title: "7x Synergy: the PHP framework maintained by 7x"
audience: dxp-developer, developer
category: dxp-development
order: 53
summary: 7x Synergy (se7enxweb/synergy, 3.4.62 to 8.2.5) is the PHP framework maintained by 7x to continue the tradition of excellence - a drop-in for Symfony with the same Symfony\ namespaces, the successor of se7enxweb/symfony, with the 3.4 line carrying security fixes backported from current Symfony.
keywords: 7x Synergy, Synergy, se7enxweb/synergy, se7enxweb/symfony, symfony/symfony, Symfony 3.4, drop-in, replace, security backports, CVE, 3.4.60, 3.4.61, 3.4.62, 5.4.61, 7.4.29, 8.2.5, prime, primer, framework
type: help
---
# 7x Synergy: the PHP framework maintained by 7x

**7x Synergy is the PHP Framework maintained by 7x to continue the tradition of excellence.** It is the framework
fork that 7x published as `se7enxweb/symfony`, under its own name since release 3.4.61 (18 December 2026): the
repository is [se7enxweb/synergy](https://github.com/se7enxweb/synergy) and the Composer package is `se7enxweb/synergy`.

## Contents

1. [A drop-in for Symfony](#a-drop-in-for-symfony)
2. [Lines and PHP versions](#lines-and-php-versions)
3. [Installing](#installing)
4. [Coming from se7enxweb/symfony](#coming-from-se7enxwebsymfony)
5. [Security fixes on the 3.4 line](#security-fixes-on-the-34-line)
6. [Symfony 1.x and 2.x: Primer and Prime](#symfony-1x-and-2x-primer-and-prime)
7. [Related pages](#related-pages)

## A drop-in for Symfony

- **Same code, same namespaces.** The PHP namespace stays `Symfony\`; components, bundles, configuration keys and
  service names are the ones you know. No application code changes when you switch.
- **Replaces `symfony/symfony` and the components.** `se7enxweb/synergy` declares that it replaces every
  `symfony/*` component of its line at its own version, so any package that requires `symfony/http-kernel`,
  `symfony/console` and the rest is satisfied by Synergy.
- **Replaces `se7enxweb/symfony`.** A project that still requires the old name keeps resolving.

## Lines and PHP versions

Every line is a branch of [se7enxweb/synergy](https://github.com/se7enxweb/synergy), released as its own version line
of the one package `se7enxweb/synergy`. The default branch is `8.2`.

| Branch | Line | PHP | Newest release | Status |
|---|---|---|---|---|
| `3.4` | Synergy 3.4 (Symfony 3.4 API) | `^5.5.9\|>=7.0.8`, tested on 8.0 to 8.4 | `v3.4.62` (19 December 2026) | maintained by 7x, security fixes backported |
| `5.4` | Synergy 5.4 (Symfony 5.4 API) | `>=7.2.5` | `v5.4.61` (19 December 2026) | maintained by 7x, security fixes backported |
| `6.4` | Synergy 6.4 (Symfony 6.4 API) | `>=8.1` | `v6.4.54` (19 December 2026) | kept in step with upstream Symfony |
| `7.3` | Synergy 7.3 (Symfony 7.3 API) | `>=8.2` | `v7.3.12` (19 December 2026) | released by 7x |
| `7.4` | Synergy 7.4 (Symfony 7.4 API) | `>=8.2` | `v7.4.29` (19 December 2026) | kept in step with upstream Symfony |
| `8.0` | Synergy 8.0 (Symfony 8.0 API) | `>=8.4` | `v8.0.18` (19 December 2026) | kept in step with upstream Symfony |
| `8.1` | Synergy 8.1 (Symfony 8.1 API) | `>=8.4.1` | `v8.1.17` (19 December 2026) | kept in step with upstream Symfony |
| `8.2` (default) | Synergy 8.2 (Symfony 8.2 API) | `>=8.4.1` | `v8.2.5` (19 December 2026) | kept in step with upstream Symfony |
| `8.3` | Symfony 8.3 | `>=8.4.1` | branch, no release yet | kept in step with upstream Symfony |

The platform generations use 3.4 (Exponential Platform Legacy 2.5), 5.4 (DXP 4.6), 7.4 (DXP 5.x) and 8.2 (DXP 6.0):
see [7x Synergy in your project](7x-synergy-in-your-project.md#one-line-per-platform-generation). The other version
numbers on Packagist below these releases (`v4.4.x`, `v7.0.x`, `v6.4.0` to `v6.4.3`, the older `v5.4.x` and `v3.4.x`
and so on) are the upstream Symfony tags the repository carries from its history.

## Installing

Releases from 3.4.61 on are published as `se7enxweb/synergy`. Require the line your project builds on, with a
tilde so it stays on that line:

```bash
composer require se7enxweb/synergy:"~3.4.62"   # Symfony 3.4 API
composer require se7enxweb/synergy:"~5.4.61"   # Symfony 5.4 API
composer require se7enxweb/synergy:"~7.4.29"   # Symfony 7.4 API
composer require se7enxweb/synergy:"~8.2.5"    # Symfony 8.2 API
```

Every version released as `se7enxweb/symfony`, up to `v3.4.60`, stays on Packagist under that name and keeps
installing.

A project that requires the platform (Exponential Platform Legacy 2.5, Nexus 1.0.0.x) pulls the framework in by itself.

## Coming from se7enxweb/symfony

`se7enxweb/symfony` is succeeded by `se7enxweb/synergy`; every version released as `se7enxweb/symfony` stays
installable. The repository URL `https://github.com/se7enxweb/symfony` redirects to `se7enxweb/synergy`, so clones
and VCS repository entries keep working.

3.4.61 has the same code as 3.4.60; only the package name is new (3.4.62 adds `se7enxweb/symfony-var-dumper` to the
names it replaces, with no code changes). To switch a project, replace `"se7enxweb/symfony": "~3.4.60"` with
`"se7enxweb/synergy": "~3.4.62"` in its `composer.json` and run:

```bash
composer update se7enxweb/synergy se7enxweb/symfony
```

## Security fixes on the 3.4 line

`v3.4.60` (18 December 2026) backports **35 CVE fixes** from upstream Symfony 5.4, 6.4 and 7.x to the 3.4 line, each
with tests ported from upstream or written for 3.4, tested on PHP 8.0 to 8.4. Among them: HttpFoundation (trusted
proxies, `IpUtils`, session handlers, `FileBag`), HttpKernel (`HttpCache`, `UriSigner`, sub-requests), Routing (the URL
generator), Security (remember-me, session migration, Guard), Serializer, Validator, Yaml and Form (CSRF). The
release notes list every CVE and the behavior changes:
[v3.4.60](https://github.com/se7enxweb/synergy/releases/tag/v3.4.60). `v3.4.61`, the first release as
`se7enxweb/synergy`, carries the same fixes ([v3.4.61](https://github.com/se7enxweb/synergy/releases/tag/v3.4.61)).

Packagist's advisories still match the fork through its replace of `symfony/*`. Projects list the advisory ids with a
reason in `config.policy.advisories.ignore-id` / `config.audit.ignore`, so Composer's security blocking stays on for
everything else.

## Symfony 1.x and 2.x: Primer and Prime

The two older framework generations continue in repositories of their own:

| Package | Line | PHP | Newest release |
|---|---|---|---|
| [se7enxweb/primer](https://github.com/se7enxweb/primer) (7x Primer) | symfony 1.4, branch `1.5` | 8.x | `v1.5.0.3` |
| [se7enxweb/prime](https://github.com/se7enxweb/prime) (7x Prime) | Symfony 2.8, branch `2.9` | `^8.0` | `2.9.0.0` |

## Related pages

- [7x Synergy in your project](7x-synergy-in-your-project.md): which line each platform generation uses, replace and
  Composer's security blocking, the metapackages and `config/packages/synergy.yaml` from the Flex recipe
- [The se7enxweb forks and replace](the-se7enxweb-forks-and-replace.md)
- [PHP 8.4 and 8.5 for the older Symfony stack: the framework forks](../../features/6.0/platform-php85-framework-forks.md)
- [Release notes: the platform releases of 18 December 2026](nexus-dual-kernel/release-notes-2026-12-18.md)
- [PHP, Symfony and Node.js versions](php-symfony-and-node-versions.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
