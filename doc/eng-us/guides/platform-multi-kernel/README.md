---
title: Exponential Platform Multi-Kernel Bridge (MKB)
audience: developer, admin, hosting
summary: The manual of the Exponential Platform Multi-Kernel Bridge (MKB) - one Exponential Platform project (DXP 2.5 to 6.x) that runs WordPress, Laravel, Drupal, Joomla, Symfony apps, CodeIgniter, other Exponential installations and any HTTP application next to it, in-process or proxied, with one router and legacy fallback, a signed identity, cookie isolation, one purge for every cache layer and console-first exponential:kernel commands; which page to read for which goal.
keywords: multi-kernel, Multi-Kernel Bridge, MKB, Exponential Platform, DXP, foreign kernel, WordPress, Laravel, Drupal, Joomla, Symfony app, CodeIgniter, Plone, Python, Ruby, WSGI, ASGI, Rack, in-process, proxy mode, PHP-FPM, FastCGI, exponential:kernel:add, route table, legacy fallback, guide index
type: guide
---
# Exponential Platform Multi-Kernel Bridge (MKB)

This manual is for developers, administrators and hosting teams who want one Exponential Platform project to serve
other applications next to it: a blog in WordPress, a shop in Laravel, an intranet in Drupal, a Joomla site, a Symfony
or CodeIgniter application, an older Exponential installation, a Python or Ruby application. Exponential Platform stays
the front door: it routes each request, hands a signed identity to the application behind it, keeps the cookies of
every kernel apart and purges every cache layer at once.

[Guides](../README.md) · Related: [Legacy bridge](../../features/6.0/legacy-bridge.md) ·
[Platform console command names](../../specifications/6.0/platform-console-commands.md) ·
[Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md) · [Secret store](../../features/6.0/secret-store.md)

```
visitor --> Exponential Platform (routing, identity, cookies, cache tags)
              |-- platform routes (Symfony)
              |-- in-process kernel: WordPress, Laravel, Drupal, Symfony app, CodeIgniter (same PHP process)
              |-- proxied kernel: own PHP-FPM pool over FastCGI, or any HTTP application
              '-- fallback chain ... ending in Exponential legacy
```

## Start here: which path are you on?

| You have today | You want | Read |
|---|---|---|
| A running site in WordPress, Drupal, Joomla, Laravel, CodeIgniter, a Symfony app, Plone, a Python or Ruby app, any HTTP app, or an older Exponential site | Exponential Platform in front of it now, its content in Exponential step by step, and in the end (optionally) pure Exponential without the MKB | **[Path A: migrate an existing site](migrating-an-existing-site.md)** |
| Nothing yet | A new Exponential Platform site with the MKB and one or more foreign kernels from day one | **[Path B: new site installation](new-site-installation.md)** |
| An existing Exponential Platform project | Add a foreign kernel to it | [Path B](new-site-installation.md), from step 3 |

Path A has three stages, each with numbered steps, checks and a rollback, and each a place you may stay:

1. **[Run the existing site unchanged](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform)**
   behind Exponential Platform, through its bridge and profile (`exponential:kernel:add ... --mode=proxy`).
2. **[Import its content in stages](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages)**
   with 7x SQLI Import inside an Exponential 6.0.15 siteaccess: dry run, run, report, retry, and undo as the rollback;
   then `exponential:kernel:route:remove` hands each finished section to Exponential.
3. **[Pure Exponential](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required)**:
   `exponential:kernel:remove`, `composer remove` the bridge and the bundle. The MKB is no longer required.

## In short

- **Opt-in, console first.** No platform release requires the bundle or any foreign kernel. A site opts in with
  Composer and `bin/console exponential:kernel:add <kernel>`; only that site gets the packages.
- **Two modes.** A kernel that fits the line's Symfony (7x Synergy) and PHP version runs **in-process**: it boots
  lazily inside the platform's PHP process, and the platform's globals, handlers, locale and output buffers are restored
  after every call. Every other kernel runs **proxied**: in its own PHP-FPM pool reached over FastCGI, or over internal
  HTTP, with whatever PHP version it needs. The compatibility checker picks the mode; you can force proxy mode.
- **One router.** Platform routes first, then path and host mounts, then an ordered fallback chain of kernels that ends
  in Exponential legacy. `exponential:kernel:route:match <url>` shows which kernel wins any address.
- **One identity.** The platform signs a short-lived, request-bound assertion of the signed-in reader for each proxied
  call; each bridge's companion verifies it. OAuth 2.0 with PKCE and OpenID Connect against the Exponential kernel's own
  provider are the alternatives for applications with their own login stack.
- **One purge.** Cache tags from every kernel are collected and namespaced; one purge reaches the platform cache,
  Varnish, Velocity and Cloudflare.
- **Five platform lines.** DXP 2.5, 3.3, 4.6, 5.x and 6.x, one branch per line (`2.x` to `6.x`).

## Status

The bundle, the six bridges and the eight profiles are released on GitHub and Packagist: **1.4.0.0** for DXP 6.x,
**1.3.0.0** for 5.x, **1.2.0.0** for 4.6, **1.1.0.0** for 3.3 and **1.0.0.0** for 2.5 (bundle and bridges), the
profiles **1.0.0.0** for every line; see [Installing](installing.md#the-releases). All 36 requirements of the plan (MKB-R01 to
MKB-R36) are met, each mapped to code, tests and a recorded proof in the bundle's `docs/drop-readiness.md`.

## Which page for which goal

| Your goal | Read | Time |
|---|---|---|
| Move an existing site under Exponential, import its content, end on pure Exponential | [Migrating an existing site](migrating-an-existing-site.md) | 30 minutes |
| Start a new site with the MKB from day one | [New site installation](new-site-installation.md) | 20 minutes |
| Install the bundle on your platform line and add a first kernel | [Installing on each platform line](installing.md) | 20 minutes |
| Know every `exponential:kernel:*` command, its options and exit codes | [Console commands](console-commands.md) | reference |
| Run WordPress 6 or 7 next to the platform | [WordPress](wordpress.md) | 15 minutes |
| Run Laravel 11, 12 or 13 | [Laravel](laravel.md) | 15 minutes |
| Run Drupal 10, 11 or 12 | [Drupal](drupal.md) | 15 minutes |
| Run Joomla 5 or 6 | [Joomla](joomla.md) | 15 minutes |
| Run a Symfony 6.4, 7 or 8 application | [Symfony applications](symfony-apps.md) | 15 minutes |
| Run CodeIgniter 4 | [CodeIgniter](codeigniter.md) | 15 minutes |
| Put any HTTP application, Python (WSGI, ASGI), Ruby (Rack) or Plone behind the platform | [Generic, Python, Ruby and Plone](generic-python-ruby-plone.md) | 15 minutes |
| Serve an older Exponential installation through a newer platform | [Exponential as a target](exponential-as-target.md) | 15 minutes |
| Sign readers in to every kernel at once, map roles | [Identity](identity.md) | 20 minutes |
| Make one purge reach every cache layer | [Caching and purge](caching-and-purge.md) | 15 minutes |
| Trusted headers, cookie isolation, secrets, advisories | [Security](security.md) | 20 minutes |
| Versioned upstream profiles and conformance checks | [Profiles and conformance](profiles-and-conformance.md) | 15 minutes |
| See which kernel runs in-process on which line | [Compatibility matrix](compatibility-matrix.md) | reference |
| Something does not work | [Troubleshooting](troubleshooting.md) | reference |

## The packages

| Package | Repository | Packagist |
|---|---|---|
| `se7enxweb/exponential-platform-multi-kernel-bundle` | [GitHub](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-multi-kernel-bundle) |
| `se7enxweb/exponential-platform-wordpress-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-wordpress-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-wordpress-bridge) |
| `se7enxweb/exponential-platform-laravel-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-laravel-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-laravel-bridge) |
| `se7enxweb/exponential-platform-drupal-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-drupal-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-drupal-bridge) |
| `se7enxweb/exponential-platform-joomla-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-joomla-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-joomla-bridge) |
| `se7enxweb/exponential-platform-symfony-app-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-symfony-app-bridge) |
| `se7enxweb/exponential-platform-codeigniter-bridge` | [GitHub](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge) | [Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-codeigniter-bridge) |
| `se7enxweb/exponential-platform-multi-kernel-profile-<name>` (wordpress, laravel, drupal, joomla, symfony-app, codeigniter, exponential, generic) | [Profiles and conformance](profiles-and-conformance.md#the-profile-packages) | [Packagist](https://packagist.org/packages/se7enxweb/?query=exponential-platform-multi-kernel-profile) |

Each bridge requires its profile, so Composer installs the profile with the bridge. The generic and the exponential
profiles have no bridge: `exponential:kernel:add generic` and `exponential:kernel:add exponential` use them directly.
All packages are licensed GPL-2.0-or-later.

## How a kernel is added

1. **Plan.** `exponential:kernel:add wordpress --path=/blog --dry-run` prints the plan: packages, tables, routes, the
   PHP-FPM pool and the environment variables to set. Nothing changes.
2. **Mode.** The compatibility checker picks in-process or proxy from the line, the PHP version and the database. The
   collision scanner moves a kernel whose global functions or classes clash with an in-process one to proxy mode.
3. **Apply.** Run it again without `--dry-run`. If a step fails, every step before it is undone, newest first.
   `--apply-system` also installs the kernel's PHP-FPM pool, tests the master's configuration and reloads it gracefully.
4. **Serve.** The route table sends `/blog` to WordPress, with the signed identity, isolated cookies and the platform's
   branded error page if the kernel fails.
5. **Keep it healthy.** `exponential:kernel:doctor` checks the setup, the profiles, the pool PHP and the advisory
   ignores; `exponential:kernel:conformance <instance>` runs the profile's probes through the real proxy path.

## Configuration in one file

`config/packages/exponential_multi_kernel.yaml` (on 2.5: `app/config/exponential_multi_kernel.yml`) is the source of
truth; the console commands edit it and write a plan for every change. Secrets are references only (`%env(...)%` or the
[secret store](../../features/6.0/secret-store.md)), never literal values.

```yaml
exponential_multi_kernel:
    line: '6.x'
    instances:
        blog:
            kernel: wordpress
            version: '6'
            mode: proxy
            public_base_url: 'https://www.example.com/blog'
            transport:
                address: 'unix:///run/php-fpm/exp-mk-site-blog.sock'
                script_filename: '/var/www/site/wordpress/index.php'
            identity:
                keys: '%env(json:EXP_MKB_KEYS_BLOG)%'
    routes:
        blog:
            upstream: blog
            path: /blog
```

## The shared layer (optional)

Foreign applications can publish content summaries to the platform. The platform then serves them with a menu contract
(`menu.json`, `menu.html`) and a unified search under `/_exp_mkb/`, filtered by the reader's roles. Summaries arrive as
signed CloudEvents (`com.exponential.mkb.summary.upsert` and `.delete`) or are imported from an Atom or JSON Feed with
`exponential:kernel:hub import`. The schemas are served at `/_exp_mkb/openapi.json` and `/_exp_mkb/schema.graphql`.
See [Console commands](console-commands.md#the-shared-layer-hub).

## Read more

- The product page: [Exponential Platform Multi-Kernel](https://se7enx.com/products/exponential-platform-multi-kernel)
- The community overview on eZpedia: [Exponential Platform Multi-Kernel Bridge](https://ezpedia.se7enx.com/en/platform/exponential_platform_multi_kernel_bridge)
- The bundle's decisions and requirement map: `docs/decisions.md` and `docs/drop-readiness.md` in the
  [bundle repository](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle)
