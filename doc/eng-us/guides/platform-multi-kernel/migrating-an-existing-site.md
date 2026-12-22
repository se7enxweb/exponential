---
title: Migrating an existing site into Exponential with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Path A of the Exponential Platform Multi-Kernel Bridge - an existing WordPress, Drupal, Joomla, Laravel, CodeIgniter, Symfony, Plone, Python, Ruby or older Exponential site moves under Exponential Platform in three stages: run it unchanged behind the platform through its bridge and profile, import its content into Exponential in repeatable stages with 7x SQLI Import inside an Exponential 6.0.15 siteaccess (dry run, run, status, report, retry, undo), and finally pure Exponential with the MKB removed; numbered steps, commands, checks and rollback at every stage, and what is manual.
keywords: migration, migrate, existing site, Path A, stages, WordPress, Drupal, Joomla, Laravel, CodeIgniter, Symfony app, Plone, Exponential target, exponential:kernel:add, exponential:kernel:remove, route:remove, SQLi Import, sqliimport, ext:sqliimport:run, dry run, undo, retry, report, wxr, drupal JSON:API, joomla, exponential_site, ezpkg, Exponential 6.0.15, siteaccess, dev-main, rollback, pure Exponential
type: guide
---
# Migrating an existing site (Path A)

[MKB guide](README.md) · Other path: [New site installation](new-site-installation.md) · Reference: [Console commands](console-commands.md)

An existing site moves under Exponential Platform in three stages. Each stage has its own checks and its own
rollback, and each one is a place you may stay as long as you like.

## Contents

1. [Which path am I on?](#which-path-am-i-on)
2. [What you need to know first](#what-you-need-to-know-first-both-paths)
   - [Set up the import siteaccess](#set-up-the-import-siteaccess-numbered-once-before-the-first-import)
3. [Stage A1: run the existing site unchanged](#stage-a1--run-the-existing-site-unchanged-behind-exponential-platform)
4. [Stage A2: import the content in stages](#stage-a2--import-the-content-into-exponential-in-repeatable-stages)
5. [Stage A3: pure Exponential](#stage-a3--pure-exponential-mkb-no-longer-required)
6. [Per-platform notes](#per-platform-notes)
7. [Commanded vs manual](#commanded-vs-manual-in-path-a)

## Which path am I on?

| You have today | You want | Your path |
|---|---|---|
| A running site in WordPress, Drupal, Joomla, Laravel, CodeIgniter, a Symfony app, Plone, a Python or Ruby app, any HTTP app, or an older Exponential site | Exponential Platform in front of it now, the content in Exponential step by step, and in the end (optionally) pure Exponential without the MKB | **[Path A: migrate an existing site](migrating-an-existing-site.md)** |
| Nothing yet (a new project) | A new Exponential Platform site with the MKB and one or more foreign kernels (a WordPress blog, a Laravel shop ...) from day one | **[Path B: new site installation](new-site-installation.md)** |
| An existing Exponential Platform project | Add a foreign kernel to it | [Path B](new-site-installation.md), from step 3 |

Path A has three stages. You may stop at any stage and stay there as long as you like:

```
Stage A1  run the existing site unchanged behind Exponential Platform (MKB bridge + profile)
   |          rollback: exponential:kernel:remove <name> --yes  (keeps every file and table)
Stage A2  import its content into Exponential in repeatable stages (SQLi Import: dry run, run, report, retry, undo)
   |          rollback per stage: ./console ext:sqliimport:undo <run> --wait ; route back with exponential:kernel:route:add
Stage A3  pure Exponential: remove the instance, the bridge and (optionally) the bundle — MKB no longer required
```

## What you need to know first (both paths)

### The release for your platform line

The bundle and the six bridges carry the same number per line; the profiles are `1.0.0.0` for every line. Tags have
no `v` prefix.

| Platform line | Branch | Release | Composer constraint | Symfony (7x Synergy) | PHP | Registration |
|---|---|---|---|---|---|---|
| DXP 6.x | `6.x` | 1.4.0.0 | `~1.4.0.0` | 8.2 | 8.4+ | Symfony Flex (`config/bundles.php`) |
| DXP 5.x | `5.x` | 1.3.0.0 | `~1.3.0.0` | 7.4 | 8.3+ | Flex |
| DXP 4.6 | `4.x` | 1.2.0.0 | `~1.2.0.0` | 5.4 | 7.4 to 8.5 | Flex |
| DXP 3.3 | `3.x` | 1.1.0.0 | `~1.1.0.0` | 5.4 | 8.0+ | Flex |
| DXP 2.5 | `2.x` | 1.0.0.0 | `~1.0.0.0` | 3.4 | 7.4+ | no Flex: `bin/mkb-install` |
| every line (profiles) | `1.x` | 1.0.0.0 | `~1.0.0.0` | | | pulled in by the bridge |

### The packages

- Bundle: `se7enxweb/exponential-platform-multi-kernel-bundle`
- Bridges (each requires its profile): `se7enxweb/exponential-platform-wordpress-bridge`, `-laravel-bridge`,
  `-drupal-bridge`, `-joomla-bridge`, `-symfony-app-bridge`, `-codeigniter-bridge`
- Profiles: `se7enxweb/exponential-platform-multi-kernel-profile-<name>` for wordpress, laravel, drupal, joomla,
  symfony-app, codeigniter, exponential, generic. The `generic` and `exponential` profiles have no bridge:
  `exponential:kernel:add generic` and `exponential:kernel:add exponential` use them directly (Plone, WSGI, ASGI and
  Rack are proxy-only rows of the same matrix; their reference profiles are in the generic package).
- No platform release requires the bundle or a foreign kernel. A site opts in; `exponential:kernel:doctor`'s
  principle check reports it if a platform package ever does.

### The one configuration file

`config/packages/exponential_multi_kernel.yaml` (DXP 2.5: `app/config/exponential_multi_kernel.yml`) is the source of
truth. The console commands edit it and write a plan for every change (`--plan-file` chooses where). Secrets are
references only (`%env(...)%` or the secret store), never literal values.

### Exit codes of every `exponential:kernel:*` command

`0` OK · `1` error · `2` refused, nothing changed · `3` rolled back · `4` rollback incomplete · `5` warnings.

### The import tool: SQLi Import inside an Exponential 6.0.15 site with a siteaccess

The MKB itself moves **no content** into Exponential. It routes, signs readers in, isolates cookies and purges
caches. Its only content-related feature is the optional *shared layer* (`exponential:kernel:hub import`), which
stores **summaries** (title, link, date) of the foreign site for the platform's menu and unified search — not
content objects.

Content import into Exponential is done by **7x SQLI Import** ([`se7enxweb/sqliimport`](https://github.com/se7enxweb/sqliimport), 2.0.8; [command line](https://github.com/se7enxweb/sqliimport/blob/master/doc/cli.md), [sources](https://github.com/se7enxweb/sqliimport/blob/master/doc/sources.md)), the mass-import
extension of Exponential 6 (legacy). Its precondition, stated plainly:

- **An Exponential 6.0.15 installation with a siteaccess for the target site.** Every SQLi Import command runs inside
  that installation's root, against a siteaccess, with `-s <siteaccess>`. In an Exponential Platform project this is
  the **bundled Exponential 6 kernel** (`ezpublish_legacy/`) that the legacy bridge runs; it shares one database with
  the platform, so what SQLi Import publishes is the platform's content. The kernel version used is
  `se7enxweb/exponential` **`dev-main`** (the 6.0.15 line in development; `v6.0.14` is the newest tag, and SQLi Import
  2.0 needs 6.0.14 or later; the data-table target and the Setup > Secrets store it uses are 6.0.15 features).
- The extensions `expqueue` (job queue; every run is processed by its workers) and `expui`, both active in that
  siteaccess (or only in the admin siteaccess, as on the reference install).
- PHP 8.0+, with `json`, `mbstring`, `dom`, `xmlreader` (`zip` for spreadsheets). MySQL/MariaDB, PostgreSQL, SQLite
  or Oracle.
- Exponential Platform **DXP** (the `exponential-platform-dxp-skeleton`) ships **no** Exponential 6 kernel. For the
  import stages choose **Exponential Platform Legacy** (`se7enxweb/exponential-platform-legacy`, lines 2.5, 3.3, 4.6,
  5.0) or an **Exponential Platform Nexus** line that includes Exponential 6 (1.2.0.x or earlier), or run the imports
  in a plain Exponential 6.0.15 install on the same database.

#### Set up the import siteaccess (numbered, once, before the first import)

1. **Have the Exponential 6 kernel in the project.** Platform Legacy projects require `se7enxweb/exponential` through
   `se7enxweb/legacy-bridge` (`^2.1` on 2.5, `^3.0` on 3.3, `^4.0` on 4.6, `^5.0` on 5.0). Move it to the 6.0.15 line:
   `composer require "se7enxweb/exponential:dev-main"` (a project with `minimum-stability: stable` needs
   `dev-main@dev` or a stability flag). On an existing Exponential 6 site without the platform, the legacy bridge
   connects it: `composer require --update-with-all-dependencies "se7enxweb/legacy-bridge"`, then
   `php bin/console exponential:legacy:init` (2.5: `ezpublish:legacy:init`) — see the [legacy bridge](../../features/6.0/legacy-bridge.md).
2. **Expose the siteaccess first.** The target site's root node, its siteaccess in `site.ini`
   (`[SiteAccessSettings] AvailableSiteAccessList[]` / `SiteList[]`, matching), the platform side (`legacy_admin` in
   the siteaccess `list` and `site_group`, `legacy_mode: true`, which `exponential:legacy:init` prints and writes),
   the anonymous role's access, then clear caches and open the URL. Import only into a siteaccess you can already see,
   so every run is watched live.
3. **Install the extension** if the install does not have it yet: `composer require se7enxweb/sqliimport:^2.0`.
   Exponential 6.0.15's `settings/cronjob.ini` already lists the cron part `sqliimport`.
4. **Activate** `expqueue`, `expui` and `sqliimport`: `ActiveExtensions[]` in
   `settings/override/site.ini.append.php`, or `ActiveAccessExtensions[]` in the admin siteaccess only
   (`settings/siteaccess/admin/site.ini.append.php`).
5. **Autoloads:** `php bin/php/ezpgenerateautoloads.php -e` (in the legacy root).
6. **Tables** (both idempotent): `./console ext:expqueue:install-schema` then `./console ext:sqliimport:install-schema`;
   check with `./console ext:sqliimport:install-schema --check`.
7. **Cron:** the job queue every minute, for the siteaccess where the extension is active:
   `* * * * * cd /path/to/legacy-root && php runcronjobs.php -q -s admin expqueue` (the `expqueue` part also runs the
   SQLi Import tick; add `php runcronjobs.php -q sqliimport` only when expqueue's workers run as a systemd service).
8. **Caches:** `php bin/php/ezcache.php --clear-tag=ini` and `php bin/php/ezcache.php --clear-id=template,template-override`.
9. **Check:** `./console ext:sqliimport:list -s admin` answers (an empty list is fine). Inside a platform project the
   same scripts also run through the bridge:
   `php bin/console exponential:legacy:script extension/sqliimport/bin/php/list.php --siteaccess=admin`.

All SQLi Import commands are `./console ext:sqliimport:<name>` from the Exponential 6 root (each is a script in
`extension/sqliimport/bin/php/`), with `-s <siteaccess>`; started as root they need `--allow-root-user` and switch
to the site's user. Exit codes: `0` success, `1` failure, `2` nothing to do.


### Stage A1 — run the existing site unchanged behind Exponential Platform

Goal: the platform becomes the front door (routing, signed identity, cookie isolation, one purge); the existing site
keeps running as it is, in its own process.

**Before you start (manual):** back up the existing site's files and database, and copy
`config/packages/exponential_multi_kernel.yaml` if it exists. Note the site's current address (its PHP-FPM socket,
or the HTTP address it answers on) and its document root.

1. **Install the bundle** (release of your line; 6.x shown):
   ```bash
   composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0
   ```
   DXP 2.5 only: `composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.0.0.0`, then
   `bin/mkb-install register --dry-run`, `bin/mkb-install register`, `bin/mkb-install config`.
2. **Install the bridge** of the site's platform (pulls its profile). None for generic, Plone, Python, Ruby or an
   Exponential target:
   ```bash
   composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0
   bin/console exponential:kernel:doctor
   ```
   On 2.5: `bin/mkb-install register 'Exponential\MultiKernel\WordPress\ExponentialWordPressBridgeBundle'` (the
   bridge's bundle class).
3. **Plan the instance against the running site — dry run first.** Use proxy mode and point it at the existing site,
   so nothing in the site changes. Options from `exponential:kernel:add`: `--mode=proxy`, `--upstream-url`
   (`unix:///run/php-fpm/x.sock`, `tcp://host:port` or `http://host:port`), `--script-filename` (front controller,
   FastCGI), `--root` (kernel root or document root), `--public-base-url`, `--path`/`--host`, `--no-composer`
   (packages are installed already), `--db-mode=same|separate|config`, `--table-prefix`.
   ```bash
   # any running site over HTTP, unchanged (generic profile; also Python, Ruby, Plone, non-PHP)
   bin/console exponential:kernel:add generic --name=oldsite --upstream-url=http://127.0.0.1:8000 \
       --host=www.example.com --dry-run
   # a PHP site in its own PHP-FPM pool
   bin/console exponential:kernel:add generic --name=oldsite --upstream-url=unix:///run/php-fpm/oldsite.sock \
       --script-filename=/var/www/oldsite/index.php --path=/ --dry-run
   # an older Exponential site
   bin/console exponential:kernel:add exponential --name=archive --mode=proxy \
       --upstream-url=http://127.0.0.1:8081 --host=archive.example.com --dry-run
   # WordPress through its bridge, reusing its existing tables
   bin/console exponential:kernel:add wordpress --name=blog --path=/blog --mode=proxy \
       --table-prefix=wp_ --set reconfigure=1 --no-composer --dry-run
   ```
   The plan lists packages, tables, routes, the PHP-FPM pool and the environment variables to set. Nothing changes.
   With a bridge (instead of `generic`) the site also gets the companion that verifies the platform's signed identity
   and maps roles; with `generic` it is served as is (identity: `--identity=oauth|oidc|none`).
4. **Apply:** the same command without `--dry-run`, with `--yes`. A failing step undoes the ones before it, newest
   first (exit code `3`). `--apply-system` (or later `exponential:kernel:system:apply <name> --yes`) installs a
   generated PHP-FPM pool, tests the master's configuration and reloads it; without it nothing outside the project
   changes and the pool waits in `var/multi-kernel/system/<name>/`. Set the environment variables `kernel:add` printed.
5. **Older Exponential targets:** set `prefix_cookies: true` on the instance (both sides use `eZSESSID`).
6. **Point the public host at the platform (manual):** DNS or the web server's virtual host now sends the site's
   address to the platform. For edge-routed routes: `bin/console exponential:kernel:route:export --server=apache|nginx|caddy|velocity --check`.
7. **Check:**
   ```bash
   bin/console exponential:kernel:list
   bin/console exponential:kernel:status                     # does each upstream answer
   bin/console exponential:kernel:route:match https://www.example.com/blog/hello
   bin/console exponential:kernel:conformance blog           # the profile's probes through the real proxy path
   bin/console exponential:kernel:doctor
   ```
8. **Optional — make the old site findable in the platform** (summaries, not content):
   `bin/console exponential:kernel:hub install`, then
   `bin/console exponential:kernel:hub import blog --feed=https://blog.example.com/feed.json --prune`.

**Rollback of A1:**
- `bin/console exponential:kernel:remove <name> --dry-run`, then `bin/console exponential:kernel:remove <name> --yes`
  (registration only: the instance, its routes and its place in the fallback chain go; files, tables, the pool and
  Composer packages stay).
- Point DNS / the virtual host back at the old site (manual).
- `composer remove` the bridge and the bundle if no other instance uses them (2.5: `bin/mkb-install unregister`
  first).

You may stay on Stage A1 indefinitely: it is a supported end state.

### Stage A2 — import the content into Exponential, in repeatable stages

Goal: move the content section by section into Exponential, check each section, switch its route to the platform,
and be able to take each stage back. Precondition: the **import siteaccess** set up above (Exponential 6.0.15,
`dev-main`, `-s <siteaccess>`).

**Pick the SQLi Import source for the platform** (these exist today, as source types of the import editor):

| Existing site | SQLi Import source (format) | What it reads |
|---|---|---|
| WordPress | `wxr` | the WordPress export file (Tools, Export): posts, pages, categories, tags, featured image, images in the content, custom fields |
| Drupal | `drupal` | the Drupal site over JSON:API (`/jsonapi/node/<type>`), with includes, filters and paging |
| Joomla | `joomla` | the CSV export of the articles table, or J2XML |
| An older Exponential site | `exponential_site` (REST, page by page down a subtree) or `ezpkg` (an Exponential package `.ezpkg`) | content keeps its remote IDs; re-runs update it |
| WooCommerce or Shopify shop | `woocommerce`, `shopify` (product CSV), `google_merchant` (feed) | products with the product preset |
| Laravel, CodeIgniter, a Symfony app | `sql` (a query against the app's own database), `rest_api` (its JSON API), `json`/`ndjson`, `csv` (an export) | no app-specific source; you choose the tables or endpoints |
| Plone, Python, Ruby, any HTTP site | `rest_api`, `json`, `sitemap` + `webpage` (pages of a site by its sitemap, robots.txt respected) | |
| Any site | `csv`, `xml`, `rss`, `markdown`, `media`, `spreadsheet`, `yaml`, ... | about 60 sources in the catalogue |

**Handlers** (what is done with each record): `mapping` (the default: source fields to attributes of a content class,
with transforms such as `richtext`, `image`, `date`) and `datatable` (rows into an Exponential 6.0.15 data table).
Anything else a site writes itself: a **source** (the extension point `expImportSourceInterface`), a **handler**
(`expImportHandlerInterface`: `identifier()`, `label()`, `schema()`, `open()`, `process()`, `close()`) or a
transform (`expImportTransformInterface`), as described in [handlers.md](https://github.com/se7enxweb/sqliimport/blob/master/doc/handlers.md). 1.x handlers
(`ISQLIImportHandler`, `SQLIImportAbstractHandler`) still run through the compatibility layer, and
`./console ext:sqliimport:migrate-1x` (dry run without `--apply`) moves 1.x handlers, schedules and history over.

**One import stage, numbered** (repeat per section: news, blog, products ...):

1. **Create the import** in the administration (Imports, Catalogue, the format, New import): Source (file, address,
   or the name of a secret — passwords and tokens are stored in Setup > Secrets, never as option values), Mapping
   (class, parent node, key field / remote ID pattern such as `drupal-{id}` or `joomla-{id}` so re-runs update
   instead of duplicating), Processing (conflict rule: `overwrite`, `merge`, `fill_empty` or `skip`; days a run can
   be undone), Preview. *(Manual: imports are defined in the admin editor; there is no command that creates one,
   except `opml-feeds` for feed lists.)*
2. **Dry run** (publishes nothing):
   `./console ext:sqliimport:run <import> --dry-run --wait -s admin`
   (`--max-rows=<n>` to try a sample).
3. **Run it:** `./console ext:sqliimport:run <import> --wait -s admin` (without `--wait` it is queued for the
   job-queue workers).
4. **Check:**
   - `./console ext:sqliimport:status <run> -s admin` (counters: created, updated, unchanged, skipped, failed; and the log)
   - `./console ext:sqliimport:report <run> --outcome=failed --output=var/import/run-<run>-failed.csv -s admin`
     (one CSV line per record: object and node ids, remote id, versions, message)
   - open the imported section in the exposed siteaccess (manual review).
5. **Fix and retry failed records:** `./console ext:sqliimport:retry <run> --wait -s admin`.
6. **Keep it in step** while the old site is still being edited: re-run the same import (records are matched by key,
   so unchanged ones stay unchanged), or give it a schedule in the admin (Schedules: once, every N minutes, hourly,
   daily, weekly, monthly or a cron expression). Schedules are queued by the tick of the `expqueue` cron part.
7. **Switch that section to Exponential:** remove the route that sends it to the old site, so the platform (or the
   Exponential 6 fallback) serves it:
   ```bash
   bin/console exponential:kernel:route:list
   bin/console exponential:kernel:route:remove <route>
   bin/console exponential:kernel:route:match https://www.example.com/blog/hello   # now the platform
   ```
   Old addresses that change (for example WordPress slugs to Exponential URL aliases) need redirects; *manual*: URL
   aliases/wildcards in the Exponential admin or rules in the web server.
8. **Purge:** `bin/console exponential:kernel:cache:purge <name> --tag=<tag>` for the instance's tags, and clear the
   content view cache of Exponential 6 (`php bin/php/ezcache.php --clear-id=content`).

**Rollback of an import stage:**
- `./console ext:sqliimport:undo <run> --wait -s admin`: what the run created goes to the trash (restorable), what it
  updated gets the version before the run published again as a new version. Objects edited after the run, or with
  new content below them, are left alone and listed. Once per run, within `[RunSettings] UndoDays` (30 by default;
  per import: "Days a run can be undone"). Dry runs and undo runs cannot be undone.
- Send the section back to the old site:
  `bin/console exponential:kernel:route:add <route> --upstream=<instance> --path=/<section>`.
- Cancel a queued or running run: `./console ext:sqliimport:cancel <run> -s admin`.

You may stay on Stage A2 indefinitely: some sections in Exponential, the rest still served by the old site.

### Stage A3 — pure Exponential, MKB no longer required

When every section is served by Exponential:

1. **Last sync and freeze (manual):** stop editing in the old site, run every import once more, check the reports.
2. **Check nothing still routes to the instance:**
   `bin/console exponential:kernel:route:list` and `route:match` for its old addresses;
   `bin/console exponential:kernel:remove <name> --refuse-if-data` shows (exit `2`) whether directories or tables
   of the instance still exist.
3. **Remove the instance**, first planned:
   ```bash
   bin/console exponential:kernel:remove <name> --dry-run
   bin/console exponential:kernel:remove <name> --yes                       # registration only, keeps the data
   # or, to take the old site's files, tables and pool out too (backed up first):
   bin/console exponential:kernel:remove <name> --purge --yes --confirm-name=<name> --apply-system
   ```
   `--purge` backs up first into `var/multi-kernel/backup/<time>-<name>/` (configuration, `tables.sql` with the
   instance's tables, `manifest.json`), then moves the instance's directories there, drops its tables and, with
   `--apply-system`, moves its pool file there. Bridges also purge the instance's own database (WordPress with
   `--db-mode=separate`, Laravel `.env`, Drupal `EXP_MKB_<NAME>_DB_URL`, Joomla `configuration.php`), dumped into the
   backup first. Directories outside the project, a database of the instance's own (bundle-level) and the platform's
   own database are never touched. A failing step undoes the ones before it.
4. **Remove the packages:** `composer remove se7enxweb/exponential-platform-<platform>-bridge`, then, when no
   instance is left, `composer remove se7enxweb/exponential-platform-multi-kernel-bundle` (2.5: `bin/mkb-install
   unregister` first, which removes exactly the lines it added). *Manual:* move
   `config/packages/exponential_multi_kernel.yaml` aside, and any hub routing file you added.
5. **Retire the old site (manual):** its virtual host, PHP-FPM pool outside the project, database server — after
   your own backup.
6. **Optional:** remove SQLi Import's definitions and old runs (`./console ext:sqliimport:purge --dry-run`, then
   `--days=<n>`). The imported content stays; it is ordinary Exponential content.

**Rollback of A3:** restore from `var/multi-kernel/backup/<time>-<name>/` (manual), `composer require` the bundle and
bridge again and re-add the instance (`exponential:kernel:add ... --set reconfigure=1` for WordPress reuses tables).

## Per-platform notes

| Platform | Package (bridge or profile) | Mode (by the compatibility matrix) | Unchanged in A1 | Import source in A2 | Kernel guide page |
|---|---|---|---|---|---|
| WordPress 6, 7 | `exponential-platform-wordpress-bridge` | in-process on every line on MySQL/MariaDB; proxied on another database, for a second instance, under persistent workers | `kernel:add wordpress --mode=proxy`; existing tables: `--table-prefix=<prefix> --set reconfigure=1`; own DB: `--db-mode=separate` | `wxr` | [WordPress](wordpress.md) |
| Drupal 10, 11, 12 | `exponential-platform-drupal-bridge` | Drupal 11 in-process on 5.x inside the session switch; else proxied; 12 needs PHP 8.5 and is proxied | `kernel:add drupal --mode=proxy` | `drupal` (JSON:API) | [Drupal](drupal.md) |
| Joomla 5, 6 | `exponential-platform-joomla-bridge` | proxied on every line | `kernel:add joomla ...` (release with `--set joomla-release=... --set joomla-sha256=...`) | `joomla` (CSV / J2XML) | [Joomla](joomla.md) |
| Laravel 11 to 13 | `exponential-platform-laravel-bridge` | in-process where the `laravel-shared-deps` gate is on (5.x: 11-13, 6.x: 13), else proxied | `kernel:add laravel --mode=proxy` | `sql`, `rest_api`, `json`, `csv` (no Laravel-specific source) | [Laravel](laravel.md) |
| Symfony app 6.4 to 8 | `exponential-platform-symfony-app-bridge` | in-process where `symfony-app-bundles` is on (5.x: Symfony 7, 6.x: Symfony 8), else proxied | `kernel:add symfony-app --mode=proxy` | `sql`, `rest_api`, `json`, `csv` | [Symfony applications](symfony-apps.md) |
| CodeIgniter 4 | `exponential-platform-codeigniter-bridge` | in-process needs 4.7 (worker mode); proxied on 2.5, 3.3, 4.6 | `kernel:add codeigniter --mode=proxy` | `sql`, `rest_api`, `json`, `csv` | [CodeIgniter](codeigniter.md) |
| Generic HTTP, Python (WSGI, ASGI), Ruby (Rack), Plone | profile `generic` (no bridge) | proxy only | `kernel:add generic --upstream-url=...` / `kernel:add plone --upstream-url=...` | `rest_api`, `json`, `sitemap` + `webpage` | [Generic, Python, Ruby and Plone](generic-python-ruby-plone.md) |
| Older Exponential / Exponential Platform | profile `exponential` (no bridge) | proxy only; `prefix_cookies: true` | `kernel:add exponential --mode=proxy --upstream-url=...` | `exponential_site` (REST) or `ezpkg` | [Exponential as a target](exponential-as-target.md) |

## Commanded vs manual in Path A

| Step | Commanded | Manual |
|---|---|---|
| A1 install, plan, add, check, remove | `composer require`, `exponential:kernel:add/list/status/doctor/conformance/remove`, `bin/mkb-install` (2.5) | backups before you start; DNS / virtual host switch; setting the printed environment variables |
| Import siteaccess | `composer require`, `ezpgenerateautoloads.php`, `ext:expqueue:install-schema`, `ext:sqliimport:install-schema`, `ezcache.php` | siteaccess settings and root node; extension activation in INI; the cron line |
| A2 per stage | `ext:sqliimport:run --dry-run/--wait`, `status`, `report`, `retry`, `undo`, `cancel`, `purge`; `exponential:kernel:route:remove/add/match`; `exponential:kernel:cache:purge` | defining the import (source, mapping, conflict rule) in the admin editor; reviewing the result; redirects for changed URLs; a source or handler of your own for a system with none |
| A3 | `exponential:kernel:remove --purge`, `composer remove`, `bin/mkb-install unregister` (2.5) | final freeze of the old site; moving `exponential_multi_kernel.yaml` aside; retiring the old server |
