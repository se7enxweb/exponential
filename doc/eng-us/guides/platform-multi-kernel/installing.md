---
title: Installing the Multi-Kernel Bridge on each platform line
audience: developer, admin, hosting
summary: How to install the Exponential Platform Multi-Kernel Bridge on DXP 2.5, 3.3, 4.6, 5.x and 6.x - the release, branch and PHP version per line, the Composer constraints of the first releases (1.0.0.0 on 2.5 to 1.4.0.0 on 6.x, profiles 1.0.0.0), the no-Flex registration on 2.5 with mkb-install, adding and checking a first instance, the optional shared layer, removing an instance and moving a site to the next platform line.
keywords: install, Composer, Packagist, 1.4.0.0, 1.3.0.0, 1.2.0.0, 1.1.0.0, 1.0.0.0, release, Symfony Flex, AppKernel, mkb-install, no Flex, DXP 2.5, DXP 3.3, DXP 4.6, DXP 5.x, DXP 6.x, exponential:kernel:add, exponential:kernel:doctor, kernel:remove, upgrade, platform line
type: guide
---
# Installing on each platform line

[MKB guide](README.md) · Next: [Console commands](console-commands.md)

The bundle and its bridges follow the platform line: one branch per line, the same commands everywhere. Only DXP 2.5,
which has no Symfony Flex, registers the bundle with a small installer script instead.

## Contents

1. [Pick the branch for your line](#pick-the-branch-for-your-line)
   - [The releases](#the-releases)
2. [Require the bundle and a bridge](#require-the-bundle-and-a-bridge)
3. [DXP 2.5: registration without Flex](#dxp-25-registration-without-flex)
4. [Add a first instance](#add-a-first-instance)
5. [Check it](#check-it)
6. [Remove an instance](#remove-an-instance)
7. [Move to the next platform line](#move-to-the-next-platform-line)

## Pick the branch for your line

| Platform line | Bundle and bridges | Symfony (7x Synergy) | PHP | Registration |
|---|---|---|---|---|
| DXP 6.x | `~1.4.0.0` (branch `6.x`) | 8.2 | 8.4+ | Symfony Flex: `config/bundles.php` |
| DXP 5.x | `~1.3.0.0` (branch `5.x`) | 7.4 | 8.3+ | Flex |
| DXP 4.6 | `~1.2.0.0` (branch `4.x`) | 5.4 | 7.4 to 8.5 | Flex |
| DXP 3.3 | `~1.1.0.0` (branch `3.x`) | 5.4 | 8.0+ | Flex |
| DXP 2.5 | `~1.0.0.0` (branch `2.x`) | 3.4 | 7.4+ | no Flex: `bin/mkb-install` |

The `6.x` branch is the reference implementation; `5.x` is the same code, `4.x` is made from `5.x` by an automated
downgrade, `3.x` is the same code as `4.x`, and `2.x` adds the Symfony 3.4 differences and the no-Flex installer. The
profiles have one branch, `1.x`, for every line: they describe the upstream, not the platform.

### The releases

The first releases carry the same number for the bundle and all six bridges of a line; the tags have no `v` prefix.

| Platform line | Branch | Release | Constraint | GitHub releases |
|---|---|---|---|---|
| DXP 6.x | `6.x` | 1.4.0.0 | `~1.4.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.4.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.4.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.4.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.4.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.4.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.4.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.4.0.0) |
| DXP 5.x | `5.x` | 1.3.0.0 | `~1.3.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.3.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.3.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.3.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.3.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.3.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.3.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.3.0.0) |
| DXP 4.6 | `4.x` | 1.2.0.0 | `~1.2.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.2.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.2.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.2.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.2.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.2.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.2.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.2.0.0) |
| DXP 3.3 | `3.x` | 1.1.0.0 | `~1.1.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.1.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.1.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.1.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.1.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.1.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.1.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.1.0.0) |
| DXP 2.5 | `2.x` | 1.0.0.0 | `~1.0.0.0` | [bundle](https://github.com/se7enxweb/exponential-platform-multi-kernel-bundle/releases/tag/1.0.0.0), [wordpress](https://github.com/se7enxweb/exponential-platform-wordpress-bridge/releases/tag/1.0.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-laravel-bridge/releases/tag/1.0.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-drupal-bridge/releases/tag/1.0.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-joomla-bridge/releases/tag/1.0.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-symfony-app-bridge/releases/tag/1.0.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-codeigniter-bridge/releases/tag/1.0.0.0) |
| every line | `1.x` (profiles) | 1.0.0.0 | `~1.0.0.0` | [wordpress](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-wordpress/releases/tag/1.0.0.0), [laravel](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-laravel/releases/tag/1.0.0.0), [drupal](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-drupal/releases/tag/1.0.0.0), [joomla](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-joomla/releases/tag/1.0.0.0), [symfony-app](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-symfony-app/releases/tag/1.0.0.0), [codeigniter](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-codeigniter/releases/tag/1.0.0.0), [exponential](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-exponential/releases/tag/1.0.0.0), [generic](https://github.com/se7enxweb/exponential-platform-multi-kernel-profile-generic/releases/tag/1.0.0.0) |

## Require the bundle and a bridge

Nothing to configure: every package is released on Packagist. Require the release of your line:

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0   # also pulls its profile
bin/console exponential:kernel:doctor
```

Use the release of your line (`~1.3.0.0` on 5.x, `~1.2.0.0` on 4.6, `~1.1.0.0` on 3.3, `~1.0.0.0` on 2.5). The bridges
are `exponential-platform-wordpress-bridge`, `-laravel-bridge`, `-drupal-bridge`, `-joomla-bridge`,
`-symfony-app-bridge` and `-codeigniter-bridge`, all below `se7enxweb/`. You only need the bridges of the kernels you
add; the generic and Exponential targets need no bridge at all.

No platform package requires the bundle or a foreign kernel, and the doctor's principle check says so if one ever does.
A foreign kernel's own packages (WordPress core, Laravel, Drupal ...) are installed by `exponential:kernel:add` on the
site that asks for them, never by the bridge.

## DXP 2.5: registration without Flex

DXP 2.5 runs on Synergy 3.4 with an `AppKernel` and no Symfony Flex, so the `2.x` branch brings its own, reversible
registration script. 2.5 projects set Composer's `bin-dir` to `bin/`, so the script is `bin/mkb-install` there
(`vendor/bin/mkb-install` with the default bin-dir). It runs before the console knows the bundle, so it is a plain
script without a container.

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.0.0.0
bin/mkb-install register --dry-run        # shows what would be added
bin/mkb-install register                  # adds the bundle to app/AppKernel.php
bin/mkb-install config                    # app/config/exponential_multi_kernel.yml and its import
bin/console exponential:kernel:list

# a bridge adds its own bundle the same way
bin/mkb-install register 'Exponential\MultiKernel\WordPress\ExponentialWordPressBridgeBundle'

# everything it added can be taken out again, nothing else
bin/mkb-install unregister
```

| | 3.3 and newer | 2.5 |
|---|---|---|
| Bundle registration | `config/bundles.php` (Flex) | `app/AppKernel.php::registerBundles()` |
| Configuration file | `config/packages/exponential_multi_kernel.yaml` | `app/config/exponential_multi_kernel.yml`, imported from `app/config/config.yml` |
| Console | `bin/console` | `bin/console` |
| Generated files | `var/multi-kernel/` | `var/multi-kernel/` |

The installer's rules:

- **Marked lines only.** Every line it adds to `AppKernel.php` ends with `// exponential-multi-kernel`, and the import in
  `config.yml` carries `# exponential-multi-kernel`; `unregister` removes exactly those lines.
- **Backup first.** The file is copied to `var/multi-kernel/backup/<time>/` before any change.
- **Never a broken kernel.** After adding lines, `AppKernel.php` must pass `php -l`; if it does not, the previous file is
  written back and the command fails with exit code 2.
- **Idempotent.** A bundle already listed, or an import already present, is left alone. `--dry-run` shows the change.

On 2.5 the Composer advisory block stays on: the branch's `composer.json` carries the documented fork-evidence list in
`config.policy.advisories.ignore-id` and `config.audit.ignore`, each entry naming the 7x fork release with the fix (see
[Security](security.md#advisories-and-the-fork-evidence-list)).

## Add a first instance

```bash
bin/console exponential:kernel:add wordpress --path=/blog --dry-run      # the plan, nothing changes
bin/console exponential:kernel:add wordpress --path=/blog --yes
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop \
    --pool-user=shop --apply-system --yes                                 # proxied, with its pool
bin/console exponential:kernel:list
bin/console exponential:kernel:conformance shop                           # proxied instances
```

`kernel:add` prints the environment variables to set (database credentials, signing key files); it never writes a secret
into the configuration. Without `--apply-system` nothing outside the project changes: the generated PHP-FPM pool file
waits in `var/multi-kernel/system/<name>/` for review and for `exponential:kernel:system:apply <name>`.

The option for the foreign version is `--kernel-version`, because the Symfony console keeps `--version` for itself.

## Check it

```bash
bin/console exponential:kernel:doctor               # setup, profiles, pool PHP, advisories
bin/console exponential:kernel:status               # instances, routes, does each upstream answer
bin/console exponential:kernel:route:match https://www.example.com/blog/hello
bin/console exponential:kernel:route:export --server=nginx --check   # only for edge-routed routes
```

## Remove an instance

```bash
bin/console exponential:kernel:remove shop --dry-run                      # what would go
bin/console exponential:kernel:remove shop --yes                          # registration only (the default)
bin/console exponential:kernel:remove shop --purge --yes --confirm-name=shop --apply-system
composer remove se7enxweb/exponential-platform-laravel-bridge             # when no instance uses it any more
```

The default removes the instance, its routes and its place in the fallback chain; files, tables, the pool and Composer
packages stay. `--purge` backs everything up first into `var/multi-kernel/backup/<time>-<name>/` (the configuration, a
dump of the instance's tables, a `manifest.json`), then moves the instance's directories there and drops its tables. See
[Console commands](console-commands.md#exponentialkernelremove).

## Move to the next platform line

Moving a site from DXP 2.5 to 3.3 (or 3.3 to 4.6, 4.6 to 5.x, 5.x to 6.x) means requiring the next major of the bundle
and of every bridge in the same Composer run, then:

```bash
bin/console cache:clear
bin/console exponential:kernel:doctor      # the mode decisions are made again for the new line
```

The doctor reports every instance whose mode the new line would choose differently (a kernel that fits in-process on
5.x may need a proxy on 4.6, and the other way round) and tells you what to do. To change an instance's mode, remove it
(`exponential:kernel:remove <name>`, which keeps the data) and add it again with `--set reconfigure=1`; WordPress reuses
its tables. To change a pool's PHP, set `options.pool_php` and run
`exponential:kernel:system:apply <name> --pool-php=<version>`.

From **2.5 to 3.3** the registration changes from `AppKernel` to Symfony Flex:

1. `bin/mkb-install unregister` removes exactly the lines it added to `app/AppKernel.php` and the import from
   `app/config/config.yml` (a backup is taken first).
2. Move `app/config/exponential_multi_kernel.yml` to `config/packages/exponential_multi_kernel.yaml` (same content).
3. Require the `~1.1.0.0` bundle and bridges; Flex registers them in `config/bundles.php`.

The development branches stay on Packagist as `2.x-dev` to `6.x-dev` (profiles `1.x-dev`) for testing what comes next.
