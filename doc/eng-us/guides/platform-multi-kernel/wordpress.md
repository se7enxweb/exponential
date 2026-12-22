---
title: WordPress with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: WordPress 6 and 7 next to Exponential Platform with the WordPress bridge - in-process on every line from DXP 2.5 to 6.x on MySQL or MariaDB, proxied with its own PHP-FPM pool on PostgreSQL, for a second instance or under persistent workers; what kernel:add installs, the companion must-use plugin and its settings, wp-cli and cron through exponential:kernel:run, plugins through Composer only, and removal.
keywords: WordPress, WordPress 6, WordPress 7, wordpress bridge, exponential-platform-wordpress-bridge, in-process, proxy, PHP-FPM, mu-plugin, exp-mkb-companion, EXP_MKB_KEYS, EXP_MKB_KEYS_FILE, EXP_MKB_USERS, EXP_MKB_LINK_BY_LOGIN, wp-cli, WP-Cron, DISALLOW_FILE_MODS, johnpbloch/wordpress-core, table prefix
type: guide
---
# WordPress

[MKB guide](README.md) · Previous: [Console commands](console-commands.md) · Next: [Laravel](laravel.md)

**Package:** `se7enxweb/exponential-platform-wordpress-bridge` ([GitHub](https://github.com/se7enxweb/exponential-platform-wordpress-bridge),
[Packagist](https://packagist.org/packages/se7enxweb/exponential-platform-wordpress-bridge)), with its profile
`se7enxweb/exponential-platform-multi-kernel-profile-wordpress`. **Versions:** WordPress 6 and 7.

The bridge never requires WordPress. `exponential:kernel:add wordpress` installs WordPress core with Composer, on the
site that asks for it.

## Mode per platform line

| WordPress | 2.5 | 3.3 | 4.6 | 5.x | 6.x |
|---|---|---|---|---|---|
| 6 | in-process | in-process | in-process | in-process | in-process |
| 7 | in-process | in-process | in-process | in-process | in-process |

WordPress does not use Symfony, so it fits every line. It is **proxied** instead when the platform's database is not
MySQL or MariaDB (WordPress supports MySQL only; it then gets its own MySQL database), for a second WordPress instance
(one copy per process), when its global functions clash with another in-process kernel (Laravel's helpers, CodeIgniter's
`site_url()`), and under persistent workers (Velocity, FrankenPHP workers), which serve one main request per process
only in proxy mode. `--mode=proxy` forces it.

## Install

```bash
composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0   # also its profile
bin/console exponential:kernel:add wordpress --path=/blog --dry-run
bin/console exponential:kernel:add wordpress --path=/blog --yes
```

`kernel:add` plans and applies:

1. `composer require johnpbloch/wordpress-core --no-scripts`, restored if it fails;
2. the instance's own `wordpress/<name>/wp-content` with the companion in `mu-plugins`; the table prefix (`wp_<name>_`
   by default) is checked against the database first, and a clash refuses the add;
3. `var/multi-kernel/system/<name>/static-assets.conf`: Apache and nginx rules that serve only WordPress's static files,
   never its PHP;
4. in proxy mode: the PHP-FPM pool, a front controller and a `wp-config.php` without secrets, and the signing key file
   (`var/multi-kernel/secrets/<name>-keys.json`, mode 0640), referenced by the environment variable the command names.

Database credentials are references: the `DATABASE_URL` parts for the same database, or `EXP_MKB_<NAME>_DB_*` for a
separate one (`--db-mode=separate`).

## In-process

WordPress runs inside the platform's PHP process:

- it boots lazily, the way WP-CLI loads WordPress (constants, then `wp-settings.php`);
- every call runs inside the bundle's state guard, so the platform's superglobals, working directory, handlers, locale,
  timezone and output buffers are restored afterwards;
- `wp_redirect()` and `wp_die()` become exceptions instead of `exit`, and the status, headers and cookies WordPress sends
  are carried into the platform's response;
- WordPress's `shutdown` actions run inside the guard; WP-Cron is off (it runs from a timer, see below);
- updaters and file edits are off (`DISALLOW_FILE_MODS`, `AUTOMATIC_UPDATER_DISABLED`): plugins and themes are installed
  with Composer;
- platform session and login cookies never reach WordPress;
- a fatal error inside WordPress ends in a plain error page and a log line, never half a page.

```yaml
exponential_multi_kernel:
    instances:
        blog:
            kernel: wordpress
            version: '6'
            mode: in-process
            root: '%kernel.project_dir%/wordpress'
            public_base_url: 'https://www.example.com/blog'
            identity: { mode: none }
            options:
                table_prefix: wp_blog_
                constants:
                    DB_NAME: '%env(EXP_MKB_BLOG_DB_NAME)%'
                    DB_USER: '%env(EXP_MKB_BLOG_DB_USER)%'
                    DB_PASSWORD: '%env(EXP_MKB_BLOG_DB_PASSWORD)%'
                    DB_HOST: '%env(EXP_MKB_BLOG_DB_HOST)%'
    routes:
        blog: { upstream: blog, path: /blog }
```

## Proxied

The bundle talks FastCGI to WordPress's own PHP-FPM pool. The companion must-use plugin
`companion/mu-plugins/exp-mkb-companion.php` verifies the signed identity assertion (key, audience, lifetime, request
binding, replay) and signs the linked WordPress user in for the request. Anything unsigned or badly signed is ignored.

Companion settings, as constants or environment variables, never literal secrets:

| Setting | Meaning |
|---|---|
| `EXP_MKB_INSTANCE` | The instance name (the assertion's audience) |
| `EXP_MKB_KEYS_FILE` | A file holding the keys as JSON (key id => base64 secret), readable only by the pool user. Preferred: PHP-FPM's `env[]` strips JSON quotes |
| `EXP_MKB_KEYS` | The same JSON directly |
| `EXP_MKB_USERS` | `platform-master` (the default) or `two-way`: the asserted, linked user is signed in; `separate`: WordPress keeps its own users apart |
| `EXP_MKB_LINK_BY_LOGIN` | Link existing WordPress users by login or e-mail |
| `EXP_MKB_APPLY_ROLES` | `0` stops the companion from applying the mapped roles |

## Command line and cron

```bash
bin/console exponential:kernel:run blog -- plugin list            # wp-cli with the instance's environment
bin/console exponential:kernel:run blog --cron                    # due WP-Cron events
bin/console exponential:kernel:run blog --cron --print-timer      # systemd units for every 5 minutes
```

Code installs from the command line are refused; use Composer.

## Remove

```bash
bin/console exponential:kernel:remove blog --yes                                  # registration only
bin/console exponential:kernel:remove blog --purge --yes --confirm-name=blog      # data too, backed up first
```

With `--db-mode=separate` the instance's tables in its own database are dumped into the backup, then dropped; in the
platform's database the bundle does it.

## Migrating from WordPress

The whole procedure, with checks and rollback at every stage: [Migrating an existing site](migrating-an-existing-site.md).

1. [Stage A1](migrating-an-existing-site.md#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform), unchanged behind the platform: `exponential:kernel:add wordpress --name=blog --path=/blog --mode=proxy --table-prefix=<its prefix> --set reconfigure=1 --no-composer --dry-run` (reuses its tables; `--db-mode=separate` for its own database).
2. [Stage A2](migrating-an-existing-site.md#stage-a2--import-the-content-into-exponential-in-repeatable-stages), content into Exponential with 7x SQLI Import in an Exponential 6.0.15 siteaccess: source `wxr`: the WordPress export file (Tools, Export) with posts, pages, categories, tags and images.
   `./console ext:sqliimport:run <import> --dry-run --wait -s <siteaccess>`, then the run; `undo <run>` takes a stage back.
3. [Stage A3](migrating-an-existing-site.md#stage-a3--pure-exponential-mkb-no-longer-required), pure Exponential: `exponential:kernel:remove <name> --dry-run`, then `--yes` or `--purge`.

## New install

A new project with WordPress next to the platform from day one: [New site installation](new-site-installation.md).

Related: [Identity](identity.md) · [Caching and purge](caching-and-purge.md) · [Compatibility matrix](compatibility-matrix.md)
