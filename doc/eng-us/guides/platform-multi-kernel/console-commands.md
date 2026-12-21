---
title: Multi-Kernel Bridge console commands
audience: developer, admin, hosting
summary: Every exponential:kernel console command of the Exponential Platform Multi-Kernel Bridge with its purpose, arguments, options and examples - add, list, doctor, status, run, remove, conformance, sync-users, cache:purge, advisories:refresh, system:apply, hub and the route commands list, add, remove, match and export - plus the exit codes and the plan files every change writes.
keywords: exponential:kernel:add, exponential:kernel:list, exponential:kernel:doctor, exponential:kernel:status, exponential:kernel:run, exponential:kernel:remove, exponential:kernel:conformance, exponential:kernel:sync-users, exponential:kernel:cache:purge, exponential:kernel:advisories:refresh, exponential:kernel:system:apply, exponential:kernel:hub, exponential:kernel:route:list, exponential:kernel:route:add, exponential:kernel:route:remove, exponential:kernel:route:match, exponential:kernel:route:export, --kernel-version, --dry-run, --apply-system, --purge, exit codes, plan file, console
type: guide
---
# Console commands

[MKB guide](README.md) · Previous: [Installing on each platform line](installing.md) · Next: [WordPress](wordpress.md)

Every command lives in the platform's own console (`bin/console`, also on 2.5) under `exponential:kernel:`. Each has a
`--help` with examples. Commands that change something write a plan first, accept `--dry-run` (print the plan, change
nothing) and `--plan-file=<file>`, and ask for confirmation unless you pass `--yes`.

## Contents

| Command | What it does |
|---|---|
| [`exponential:kernel:add`](#exponentialkerneladd) | Adds a kernel instance, in-process where it fits, proxied otherwise |
| [`exponential:kernel:list`](#exponentialkernellist) | Lists the instances of the site |
| [`exponential:kernel:doctor`](#exponentialkerneldoctor) | Checks the setup and prints how to fix each finding |
| [`exponential:kernel:status`](#exponentialkernelstatus) | Instances, how routes treat responses, whether proxied upstreams answer |
| [`exponential:kernel:run`](#exponentialkernelrun) | Runs the instance's own command line (wp-cli, artisan, drush ...) and its cron |
| [`exponential:kernel:remove`](#exponentialkernelremove) | Removes an instance; keeps its data unless `--purge` |
| [`exponential:kernel:conformance`](#exponentialkernelconformance) | Runs a profile's conformance probes against a proxied instance |
| [`exponential:kernel:sync-users`](#exponentialkernelsync-users) | Writes an instance's user link table from its role map |
| [`exponential:kernel:cache:purge`](#exponentialkernelcachepurge) | Purges an instance's cache tags on every cache layer |
| [`exponential:kernel:advisories:refresh`](#exponentialkerneladvisoriesrefresh) | Refreshes the fork-evidence list of documented advisory ignores |
| [`exponential:kernel:system:apply`](#exponentialkernelsystemapply) | Installs an instance's generated PHP-FPM pool and reloads PHP-FPM |
| [`exponential:kernel:hub`](#the-shared-layer-hub) | The shared layer: install the summary table, import a feed |
| [`exponential:kernel:route:*`](#the-route-commands) | List, add, remove, match and export routes |

## exponential:kernel:add

Adds a foreign kernel instance. The argument is the kernel: `wordpress`, `laravel`, `drupal`, `symfony-app`, `joomla`,
`codeigniter`, `exponential`, `generic`, `plone`, `wsgi`, `asgi` or `rack`.

```bash
bin/console exponential:kernel:add wordpress --path=/blog --dry-run
bin/console exponential:kernel:add drupal --kernel-version=11 --path=/portal --dry-run
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --pool-user=shop --apply-system --yes
bin/console exponential:kernel:add joomla --kernel-version=6 --set joomla-release=6.2.2 --set joomla-sha256=<sha256> --host=community.example.com
bin/console exponential:kernel:add generic --name=app --upstream-url=http://127.0.0.1:8000 --path=/app --identity=oidc
```

| Option | Meaning |
|---|---|
| `--name` | Instance name (default: the kernel name) |
| `--kernel-version` | Foreign version or constraint (`--version` is taken by the console itself) |
| `--mode` | `auto` (default), `in-process` or `proxy`. In-process is refused where the matrix says proxy |
| `--path`, `--host` | Path or host mounts, repeatable |
| `--fallback-position` | Position in the fallback chain, `last` or `none` |
| `--root` | The foreign kernel's root or document root |
| `--upstream-url` | Proxy address: `unix:///run/php-fpm/x.sock`, `tcp://host:port` or `http://host:port` |
| `--script-filename` | Front controller of the foreign kernel (FastCGI) |
| `--public-base-url` | Public base URL of the upstream |
| `--identity` | `assertion` (default), `oauth`, `oidc` or `none`; see [Identity](identity.md) |
| `--oauth-issuer`, `--oauth-redirect-uri`, `--legacy-root` | For `oauth` and `oidc`: the issuer, the redirect URIs and the Exponential root that registers the client |
| `--routing` | `bundle` (default) or `edge` (the web server routes; see `route:export`) |
| `--db`, `--db-mode`, `--db-dsn`, `--table-prefix` | Database engine (detected), `same`, `separate` or `config`, the URL for the preflight checks (`env:DATABASE_URL` by default), the table prefix (`<short kernel>_<name>_`) |
| `--site-php`, `--pool-php`, `--pool-user`, `--site` | The site's PHP, the pool's PHP and system user, the site name in pool and socket names |
| `--apply-system` | Proxy mode: also install the generated PHP-FPM pool, test the master configuration and reload it |
| `--no-composer` | Skip the Composer step (packages are installed already) |
| `--set key=value` | A bridge setting, repeatable |

The plan lists the packages, tables, routes, pool and the environment variables to set. Every step can be undone; a
failing step undoes the ones before it, newest first. `kernel:add` refuses a version the installed profile marks
removed or does not list, and warns about a deprecated one.

## exponential:kernel:list

```bash
bin/console exponential:kernel:list
bin/console exponential:kernel:list --format=json      # table, json or yaml
```

## exponential:kernel:doctor

Checks the setup and says how to fix each finding: the route table, the mode decisions against the
[compatibility matrix](compatibility-matrix.md), the principle check (no platform package requires a foreign kernel, the
bundle or a bridge), bundled library versions, vendor isolation of proxied kernels, the pool PHP of proxied instances,
the profile lifecycle and the last conformance result, an `oidc` instance whose issuer does not offer OpenID Connect
yet, and Composer advisory ignores against the documented fork-evidence list.

```bash
bin/console exponential:kernel:doctor
bin/console exponential:kernel:doctor blog -v          # one instance, verbose
```

## exponential:kernel:status

Shows each instance, how its routes treat responses (prefix stripped, body rewritten or passed through) and whether a
proxied upstream answers a connection. Exit code 5 when one does not.

```bash
bin/console exponential:kernel:status
bin/console exponential:kernel:status --format=json --timeout=1
```

## exponential:kernel:run

Runs an instance's own command line with its environment, and for a proxied instance with its pool's PHP and user:
wp-cli for WordPress, artisan for Laravel, drush for Drupal, the Joomla console, `bin/console` of a Symfony application,
spark for CodeIgniter. Installing code outside Composer is refused.

```bash
bin/console exponential:kernel:run blog -- plugin list
bin/console exponential:kernel:run shop --cron                 # the instance's due cron jobs
bin/console exponential:kernel:run shop --cron --print-timer   # systemd units that run it every 5 minutes
bin/console exponential:kernel:run shop --print -- migrate     # print the command line instead of running it
```

## exponential:kernel:remove

```bash
bin/console exponential:kernel:remove news --dry-run                  # what would go
bin/console exponential:kernel:remove news --yes                      # registration only (--keep-data, the default)
bin/console exponential:kernel:remove news --purge                    # asks for the name
bin/console exponential:kernel:remove news --purge --yes --confirm-name=news --apply-system
bin/console exponential:kernel:remove news --refuse-if-data           # exit 2 while directories or tables exist
```

The default takes out the instance, its routes and its place in the fallback chain; files, tables, the pool and Composer
packages stay. `--purge` backs up first into `var/multi-kernel/backup/<time>-<name>/`: the configuration file, a dump of
the tables with the instance's prefix (`tables.sql`) and a `manifest.json`. Then the instance's directories inside the
project are moved there, the tables dropped and, with `--apply-system`, its installed pool file moved there too.
Directories outside the project or shared with another instance, and a database of the instance's own, are never
touched by the bundle. A failing step undoes the ones before it.

Bridges add what only they know: WordPress with `--db-mode=separate`, Laravel (`.env`), Drupal
(`EXP_MKB_<NAME>_DB_URL`) and Joomla (`configuration.php`) purge the tables of the instance's own database, dumped into
the backup first. A purge also moves the instance's generated pool file and signing keys
(`var/multi-kernel/system/<name>/`, `var/multi-kernel/secrets/<name>-*`) into the backup. The platform's own database is
never emptied.

## exponential:kernel:conformance

Runs the probes of the instance's profile through the platform's own proxy path, plus the bridge's rules: a correlation
id, no hop-by-hop headers, cookies scoped to the public path, no internal redirects, a missing page stays a 404, and a
p95 latency budget. See [Profiles and conformance](profiles-and-conformance.md).

```bash
bin/console exponential:kernel:conformance shop
bin/console exponential:kernel:conformance shop --samples=50 --format=json --report=var/conformance-shop.json
bin/console exponential:kernel:conformance legacy6 --profile-file=vendor/se7enxweb/exponential-platform-multi-kernel-profile-exponential/platform.yaml
```

## exponential:kernel:sync-users

Writes an instance's link table: every enabled platform user with the upstream roles the instance's role map gives them,
to `var/multi-kernel/links/<instance>.json`. Only the user id, the login and the mapped roles leave the platform; users
the map gives no role are listed unlinked. See [Identity](identity.md#role-maps).

```bash
bin/console exponential:kernel:sync-users blog --dry-run
bin/console exponential:kernel:sync-users blog --format=json
```

## exponential:kernel:cache:purge

Purges an instance's cache tags on every configured layer at once: the platform's HTTP cache, Varnish (xkey),
Velocity's response cache and Cloudflare. Tags are given as the upstream sent them; the command namespaces them as
`<instance>.<tag>`. See [Caching and purge](caching-and-purge.md).

```bash
bin/console exponential:kernel:cache:purge blog --tag=post-42
bin/console exponential:kernel:cache:purge shop --tag=product-7 --tag=category-3 --format=json
```

## exponential:kernel:advisories:refresh

Rebuilds the fork-evidence reference list that the doctor compares Composer advisory ignores with, into
`config/exponential_multi_kernel/fork-evidence.json`, which the doctor then prefers to the copy in the bundle. Commit it
with the project. See [Security](security.md#advisories-and-the-fork-evidence-list).

```bash
bin/console exponential:kernel:advisories:refresh --from=/path/to/composer.json --dry-run
bin/console exponential:kernel:advisories:refresh --from=https://raw.githubusercontent.com/... --token-env=GITHUB_TOKEN
```

## exponential:kernel:system:apply

Installs an instance's generated PHP-FPM pool into the PHP version's pool directory (Plesk, Debian or RHEL layout),
runs the master's configuration test and reloads it gracefully. A failing test puts the previous file back before
anything is reloaded; a pool file not written by these commands is never replaced.

```bash
bin/console exponential:kernel:system:apply shop --dry-run
bin/console exponential:kernel:system:apply shop --pool-php=8.4 --yes
```

## The shared layer: hub

`exponential:kernel:hub install` creates the summary table; `exponential:kernel:hub import <instance> --feed=<url or
file>` imports an Atom or JSON Feed as summaries of that instance (`--type`, default `article`; `--visibility`
`public`, `members`, `editors` or `private`; `--prune` removes summaries that left the feed). Turn the layer on in the
configuration and import its routes:

```yaml
# config/packages/exponential_multi_kernel.yaml
exponential_multi_kernel:
    hub:
        enabled: true
        menu:
            - { title: Home, url: / }
            - { title: Staff, url: /staff, visibility: editors }
# config/routes/exponential_multi_kernel_hub.yaml
exponential_multi_kernel_hub:
    resource: '@ExponentialMultiKernelBundle/Resources/config/routing/hub.yaml'
```

```bash
bin/console exponential:kernel:hub install
bin/console exponential:kernel:hub import blog --feed=https://blog.example.com/feed.json --prune
```

## The route commands

| Command | What it does |
|---|---|
| `exponential:kernel:route:list [--format=table\|json\|yaml]` | The routes in match order; legacy shows as the fallback row |
| `exponential:kernel:route:add <name> --upstream=<instance> --path=/x` | Adds a route (`--path-pattern`, `--host`, `--method`, `--priority`, `--routing=bundle\|edge`, `--strip-prefix`); the table is validated before it is written |
| `exponential:kernel:route:remove <name>` | Removes a route |
| `exponential:kernel:route:match <url> [--method=GET] [--host=...] [--format=text\|json\|yaml]` | Shows which route and upstream would serve an address, with no side effects |
| `exponential:kernel:route:export --server=apache\|nginx\|caddy\|velocity [--output=<file>] [--check]` | Writes the routes marked `routing: edge`, in the matcher's order, for the web server; `--check` runs the server's own configuration test on a throwaway copy |

```bash
bin/console exponential:kernel:route:add blog-feed --upstream=blog --path=/feed --priority=10
bin/console exponential:kernel:route:add docs --upstream=docs --host=docs.example.com --routing=edge
bin/console exponential:kernel:route:match https://www.example.com/blog/hello --format=json
bin/console exponential:kernel:route:export --server=nginx --check
```

The Apache output uses mod_rewrite and is also read by LiteSpeed; Caddy covers FrankenPHP; Velocity takes whole hosts
over HTTP only. Platform routes are matched first (`routing.platform_routes_first`, default on), then the mounts, then
the fallback chain.

## Exit codes

| Code | Meaning |
|---|---|
| 0 | OK |
| 1 | Error |
| 2 | Refused, nothing changed |
| 3 | Rolled back |
| 4 | Rollback incomplete |
| 5 | Warnings |
