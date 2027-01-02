# 11. Upgrading

This chapter brings an existing installation to the current Exponential 6.0 line: from an earlier 6.0.x, from 5.4 or
5.90, or from the 4.x and older 5.x lines. It explains how to find the version you run, the one rule that keeps an
upgrade safe (back up, then never run the installer over an existing site), the database update files in
`update/database/` for each engine and how to apply them, the data repair scripts in `update/common/scripts/`, the
console commands that check the result, and the release notes to read for each period you pass. It summarises and
extends the [Upgrading guide](../guides/upgrading.md), which remains the step-by-step procedure.

> **Warning**
> **`.htaccess` slows down every request.** When `.htaccess` files are enabled (`AllowOverride` anything but `None`), let alone
> used, Apache looks for them and reads and evaluates them on every request, in every directory of the path, and
> page loading times go up drastically ([measured](../guides/setup-files-from-the-console.md#measured-htaccess-against-rules-in-the-virtual-host)). The only real fix is to switch the feature off for
> the virtual host: `AllowOverride None` in the HTTPS virtual host, and the rules in the virtual host's own
> configuration as mod_rewrite rules. That is far faster in production speed tests and well worth the time it takes
> to optimize a production configuration. Switch over right away: copy the rules of the
> [example HTTPS virtual host](../examples/web-servers/apache-virtual-host.md) into your virtual host (with the static cache, also
> [`staticcache_offload.conf`](../examples/staticcache_offload.conf)), set `AllowOverride None`, run `apachectl configtest`, reload Apache and
> test the site. The same rules for other servers: [nginx](../examples/web-servers/nginx.md), [LiteSpeed](../examples/web-servers/litespeed.md),
> [Caddy](../examples/web-servers/caddy.md), [IIS](../examples/web-servers/iis.md), [Velocity](../examples/web-servers/velocity.md) (built in); where virtual host rules go in a control
> panel: [Plesk](../help/hosting/panels/plesk.md), [cPanel](../help/hosting/panels/cpanel.md), [DirectAdmin](../help/hosting/panels/directadmin.md), [ISPConfig](../help/hosting/panels/ispconfig.md).
> **On LiteSpeed or OpenLiteSpeed,** the server's own page cache can also answer anonymous visitors and crawlers without PHP: [Page caching with LiteSpeed and OpenLiteSpeed](../guides/litespeed-page-cache.md).

[Contents](README.md) · Previous: [10. After installing](10-after-installing.md) · Next: [12. Troubleshooting](12-troubleshooting.md)

## 11.1 Before you start

**Never run an installer over an existing site.** The setup wizard, the kickstarter and `exp:install` create a new
database; with `DatabaseAction=remove` (the default of `exp:install`) they empty the one they are pointed at. An
upgrade replaces the code and updates the existing database in place. `exp:install` refuses to run where
`settings/override/site.ini.append.php` already names a database ("This directory already holds an installation"),
and the kickstarter refuses to run its `CreateSites` step without `--force` ("The CreateSites step will modify the
database and site settings."), whatever the directory holds. Do not add `--force` to get past either on a live site.

**Who runs the commands.** The commands in this chapter are written as the site's own user runs them. Run as `root`,
the scripts refuse to start unless `--allow-root-user` is added, and files they create in `var/` belong to `root`
afterwards, which the web server cannot overwrite ([chapter 12](12-troubleshooting.md#123-permissions-and-ownership)).
Prefer `sudo -u <site user> php ...`.

**Back up first, every time.** The database step is the one that cannot be undone by putting files back.

```bash
mysqldump -u USER -p DATABASE > backup-before-upgrade.sql          # MySQL or MariaDB
pg_dump -U USER DATABASE > backup-before-upgrade.sql               # PostgreSQL
sqlite3 var/storage/sqlite3/exponential.db ".backup backup-before-upgrade.db"   # SQLite, online backup
tar czf backup-var-and-settings.tgz var settings/override settings/siteaccess extension design
```

For SQLite use the file name your installation has (`[DatabaseSettings] Database` in
`settings/override/site.ini.append.php`); `.backup` is SQLite's online backup and is safe while the site runs, a plain
`cp` of a busy database file is not. Restore the backup on a scratch machine once: it is the only proof that it
works.

**Take the site offline for the database step.**

```bash
php bin/php/maintenance.php on --message="Upgrade in progress" --until=30m
php bin/php/maintenance.php status
php bin/php/maintenance.php off
```

While maintenance mode is on, every page request is answered with the maintenance page (HTTP 503, never cached);
images, styles and scripts are still served. `--allow-ip=` and `--allow-admin` let you in to check. See
[Maintenance mode](../features/6.0/maintenance-mode.md).

## 11.2 Which version do you run?

The code and the database each carry a version, and after a correct upgrade they agree.

| Where | How | Example |
|---|---|---|
| The code | `php bin/php/console --version` (reads `lib/version.php`) | `console (Exponential) 6.0.15stable` |
| The database | the rows `ezpublish-version` and `ezpublish-release` of table `ezsite_data` | `6.0.14`, `1` |
| The admin | **Setup > System information** | |

```bash
mysql -u USER -p DATABASE -e "SELECT name, value FROM ezsite_data WHERE name LIKE 'ezpublish-%';"
psql -U USER DATABASE -c "SELECT name, value FROM ezsite_data WHERE name LIKE 'ezpublish-%';"
sqlite3 var/storage/sqlite3/exponential.db "SELECT name, value FROM ezsite_data WHERE name LIKE 'ezpublish-%';"
```

The row names keep their historic spelling on purpose; they are identifiers, and every update file writes to them.

On a site that is current, the query prints (MySQL's layout):

```text
+--------------------+--------------+
| name               | value        |
+--------------------+--------------+
| ezpublish-release  | 1            |
| ezpublish-version  | 6.0.15stable |
+--------------------+--------------+
```

The 6.0.0 to 6.0.15 file writes `6.0.15stable`; the earlier files write a number such as `6.0.0` (the 5.3 to 5.4
file writes `5.4.0alpha1`, as it did upstream).
A version row that does not match the code means an update file is still missing, and the code may already use a
column the database does not have yet: find the step from the table below and apply what is missing before the site
is used.

| You run | Path | Section |
|---|---|---|
| 3.10 up to 5.3 | the old chain to 5.4, then to 6.0.0, then to today | [11.4](#114-from-310-to-53-the-old-chain), [11.5](#115-from-54-or-590-to-600), [11.6](#116-from-any-60x-to-today) |
| 5.4.0, or 5.90 (2017.08 and later) | to 6.0.0, then to today | [11.5](#115-from-54-or-590-to-600), [11.6](#116-from-any-60x-to-today) |
| 6.0.0 to 6.0.14, or an earlier checkout of the 6.0.15 line | to today | [11.6](#116-from-any-60x-to-today) |

This chapter is the update chain itself. For the practical side of moving a whole site, the migration chapters go
further: [14. from the 4.x line](14-migrating-from-4x.md), [15. from the 5.x legacy stack](15-migrating-from-5x-legacy.md),
[16. from eZ Platform and Ibexa](16-migrating-from-ez-platform-and-ibexa.md), and the lookup tables in
[17. Migration reference](17-migration-reference.md).

## 11.3 The update files

`update/database/<engine>/<version>/` holds one SQL file per step. Each file takes a database **from** one version
**to** the next, and the chain must be walked in order, every file once.

### By engine

| Engine | Directory | Steps available |
|---|---|---|
| MySQL or MariaDB | `update/database/mysql/` | 3.10 → 4.0 → 4.1 → ... → 5.4, then `6.0/dbupdate-5.4.0-6.0.0.sql`, then `6.0/dbupdate-6.0.0-6.0.15.sql` |
| PostgreSQL | `update/database/postgresql/` | the same chain; the 5.4 step is `6.0/dbupdate-5.4-to-6.0.sql`, then `6.0/dbupdate-6.0.0-6.0.15.sql` |
| SQLite | `update/database/sqlite/` | only `6.0/dbupdate-6.0.0-6.0.15.sql`: SQLite support starts with 6.0.1 |
| Oracle | `extension/ezoracle/update/database/` (in the `ezoracle` extension): `ezpublish/` for the kernel chain, `ezoracle/` for the driver's own tables | the kernel chain up to 5.3 |
| MongoDB | none | the MongoDB driver arrived in 6.0.14; the audit tables of 6.0.15 are created by `createaudittables.php` (below); the trash fields `trashed_by` and `trashed_via` need no update ([trash](../bc/6.0/trash.md#where-trashed-by-is-kept)) |
| SQL Server, Firebird, DuckDB, the MySQL and PostgreSQL protocol databases | none | new in 6.0.15: a site on them is installed at the 6.0.15 schema (`kernel/sql/sqlserver/`, `kernel/sql/firebird/`, `kernel/sql/duckdb/`; the protocol databases take the MySQL or PostgreSQL schema), so there is nothing to upgrade from 6.0.14 |

### The 4.0 to 5.4 chain (MySQL file names; PostgreSQL has the same names)

| From | To | File |
|---|---|---|
| 3.10 | 4.0 | `4.0/dbupdate-3.10.0-to-4.0.0.sql` |
| 4.0 | 4.1 | `4.1/dbupdate-4.0.0-to-4.1.0.sql` |
| 4.1 | 4.2 | `4.2/dbupdate-4.1.0-to-4.2.0.sql` |
| 4.2 | 4.3 | `4.3/dbupdate-4.2.0-to-4.3.0.sql` (+ `dbupdate-cluster-4.2.0-to-4.3.0.sql` on MySQL) |
| 4.3 | 4.4 | `4.4/dbupdate-4.3.0-to-4.4.0.sql` |
| 4.4 | 4.5 | `4.5/dbupdate-4.4.0-to-4.5.0.sql` |
| 4.5 | 4.6 | `4.6/dbupdate-4.5.0-to-4.6.0.sql` |
| 4.6 | 4.7 | `4.7/dbupdate-4.6.0-to-4.7.0.sql` (+ `dbupdate-cluster-4.6.0-to-4.7.0.sql` on MySQL) |
| 4.7 | 5.0 | `5.0/dbupdate-4.7.0-to-5.0.0.sql` |
| 5.0 | 5.1 | `5.1/dbupdate-5.0.0-to-5.1.0.sql` |
| 5.1 | 5.2 | `5.2/dbupdate-5.1.0-to-5.2.0.sql` (+ `dbupdate-cluster-5.1.0-to-5.2.0.sql` on MySQL) |
| 5.2 | 5.3 | `5.3/dbupdate-5.2.0-to-5.3.0.sql` |
| 5.3 | 5.4 | `5.4/dbupdate-5.3.0-to-5.4.0.sql` (+ `dbupdate-cluster-5.3.0-to-5.4.0.sql` on MySQL) |

### Rules

- **In order, each once.** If a statement fails because a column or table already exists, the file was applied
  before: stop and compare with the backup.
- **Cluster files.** If the installation stores files in the database cluster (DFS or the database file handler),
  also apply the `dbupdate-cluster-...` file of the same step (MySQL: 4.3, 4.7, 5.2, 5.4).
- **`unstable/` directories** hold the files of pre-releases (alpha, beta, rc). Do not apply them to a site that ran a
  final release.
- **`6.12/`, `7.2/` and `7.3/`** are not steps of this chain; never apply them as files. Their schema changes
  are in the 6.0 files: see [below](#the-612-72-and-73-directories).
- **A file that fails half way.** Restore the backup and apply the file again from the start; do not repair by hand
  and re-run.
- **Check the chain itself.** `php bin/php/console exp:checkdbfiles --no-verify-branches` verifies the update files
  against the upgrade path, every directory from 4.0 to 7.3 on every engine, and reports missing (`!`) or stray (`?`)
  files. Without `--no-verify-branches` it also tries to compare 4.3 to 5.4 with the retired SVN repository of the
  old vendor, which fails with one `C` line.

Apply a file with the client of the database:

```bash
mysql -u USER -p DATABASE < update/database/mysql/4.1/dbupdate-4.0.0-to-4.1.0.sql
psql -U USER -d DATABASE -f update/database/postgresql/4.1/dbupdate-4.0.0-to-4.1.0.sql
sqlite3 var/storage/sqlite3/exponential.db < update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql
```

### The 6.12, 7.2 and 7.3 directories

These three directories come from the upstream legacy kernel of 2016 to 2018, the code Exponential 6.0 is built on.
In those years its update files were numbered after the version of the Symfony kernel the legacy kernel ran beside,
not after a legacy release, and each file records that number in `ezsite_data`. Exponential kept them unchanged
apart from the `SET default_storage_engine` line. They are not steps between 5.4 and 6.0.

| File | Engines | From | What it does |
|---|---|---|---|
| `6.12/dbupdate-5.4.0-to-6.12.0.sql` | MySQL, PostgreSQL | February 2016, password security (EZP-24744) | records `6.12.0`; widens `ezuser.password_hash` to 255 |
| `7.2/dbupdate-6.13.0-to-7.2.0.sql` | PostgreSQL | June 2018, sequence names (EZP-28706) | records `7.2.0`; renames every sequence from `<table>_s` to `<table>_<column>_seq` and points each column default at the new name |
| `7.3/dbupdate-7.2.0-to-7.3.0.sql` | MySQL, PostgreSQL | October 2018, trash date (EZP-28881) | records `7.3.0`; adds `ezcontentobject_trash.trashed` |

**Do not apply them as files** to a database on the Exponential path. Each would replace the version row with a
number that is not an Exponential version, and `7.2/` starts from 6.13.0, a version no Exponential database has.

**Their schema changes are in the 6.0 files.** The 6.0 kernel was built after all three changes and uses their
schema; since October 2026 the 6.0 files give a database that comes from 5.4 (or 5.90) all of them, so nothing needs
to be run by hand:

- `ezuser.password_hash` widened to 255 ([11.5](#115-from-54-or-590-to-600), step 2).
- `ezcontentobject_trash.trashed`, without which moving content to the trash fails: MySQL and PostgreSQL, same
  definition as the `7.3/` file, added only when the column is missing.
- PostgreSQL only, the sequence names: the 6.0 kernel reads the last inserted id from `<table>_<column>_seq`, so on a
  database that still has the `<table>_s` sequences of 5.4 every insert that needs its new id fails. The same 88
  sequences as the `7.2/` file are renamed, each only when the old name exists and the new one is free, and each
  column default is pointed at the new name when it does not name it yet.

All three are in the 5.4 to 6.0.0 file and, for a site that reached 6.0 with an older copy of it, again in the 6.0.0
to 6.0.15 file. On a database that already has a change they leave it as it is, so they are harmless on a database
installed by Exponential 6.0 or one that ran those upstream releases (its version row reads `6.12.0`, `6.13.0`,
`7.2.0` or `7.3.0`); such a database continues with [11.6](#116-from-any-60x-to-today). SQLite needs none of them:
its schema has always had the column and it has no sequences.

### Per-database notes

| Engine | Note |
|---|---|
| MySQL or MariaDB | `6.0/dbupdate-5.4.0-6.0.0.sql`, like `6.12/`, `7.3/` and the old chain's files, starts with `SET default_storage_engine=InnoDB;`, which MySQL (from 5.5.3) and MariaDB accept: apply the files whole. Copies from before October 2026 started with `SET storage_engine=InnoDB;`, a spelling MySQL removed in 5.7.5 and MariaDB in 12.0; take the current files. `6.0/dbupdate-6.0.0-6.0.15.sql` has no such line, because each of its tables names its engine. |
| MySQL or MariaDB | Tables must be UTF-8; `php bin/php/ezconvertdbcharset.php` converts an old database. `php bin/php/ezconvertmysqltabletype.php --list` lists the table types and `--newtype=InnoDB` converts them. |
| PostgreSQL | The 5.4 step is `6.0/dbupdate-5.4-to-6.0.sql`: the version rows, the wider `password_hash`, the `trashed` column and the sequence renames ([above](#the-612-72-and-73-directories)). Its guarded steps are `DO` blocks, which need PostgreSQL 9.0 or newer. The `digest` function of `pgcrypto` must exist in the database. |
| SQLite | Each `ALTER TABLE` adds one column, because SQLite takes only one per statement, and SQLite has no `ADD COLUMN IF NOT EXISTS`: on a second run, every `ALTER TABLE` for a column that is already there fails ("duplicate column name"). Run the file once, after SQLite's online backup. |
| Oracle | The `ezoracle` extension carries its own update files up to 5.3; apply them with your Oracle client. The 6.0.15 audit tables come from `createaudittables.php`. |
| MongoDB | No SQL files. `createaudittables.php` creates the audit index collections through the driver's schema handler. The trash documents get `trashed_by` and `trashed_via` when written, and an older one reads as their defaults, so `movetrashrecords.php` runs as on the other engines. |
| The databases added in 6.0.15 | **No upgrade path has been tested on them yet**: the first one is from 6.0.15 to the next release. The upgrade tool xne tests whole upgrades (6.0.13 to 6.0.14 and 6.0.14 to 6.0.15) with exact rollbacks on SQLite, MySQL/MariaDB and PostgreSQL, and one full upgrade with an exact rollback each on MongoDB and Oracle; it does not yet upgrade the databases added in 6.0.15 ([Upgrading with xne](../guides/upgrading-with-xne.md#databases)). The safety copy of `exp:upgrade` dumps SQLite, MySQL/MariaDB, PostgreSQL and MongoDB; on SQL Server, Firebird and DuckDB make your own backup and run with `--no-backup`. On TiDB, Vitess and SingleStore the migrations take no exact database marker (they refuse `CHECKSUM TABLE`). DuckDB refuses to change a column's type, rename a table or drop a column on a table with an index; the shipped `update/database/` files are for MySQL, PostgreSQL and SQLite ([Choosing a database](../help/choosing-a-database.md)) |

## 11.4 From 3.10 to 5.3: the old chain

1. Put the new code in place (as in [11.6](#116-from-any-60x-to-today), step 1).
2. Apply the update files of the chain in [11.3](#113-the-update-files), from your version up to 5.4, each once.
3. Run the data repair scripts of every version you pass (below), from the installation root.
4. Read the release notes of each version you pass:
   [4.1](../bc/4.1/changes-4.1.0.txt), [4.2](../bc/4.2/changes-4.2.0.txt), [4.3](../bc/4.3/changes-4.3.0.txt),
   [4.4](../bc/4.4/changes-4.4.0.txt), [4.5](../bc/4.5/changes-4.5.0.txt), [4.6](../bc/4.6/changes-4.6.0.txt),
   [4.7](../bc/4.7/changes-4.7.0.txt), [5.0](../bc/5.0/changes-5.0.txt), [5.1](../bc/5.1/changes-5.1.txt),
   [5.2](../bc/5.2/changes-5.2.txt), [5.3](../bc/5.3/changes-5.3.txt), [5.4](../bc/5.4/changes-5.4.txt).
5. Read the notes of the 5.90 line, which prepared the move to PHP 7 and a longer password rule:
   [5.90 overview](../bc/5.90/README.md), [PHP 7](../bc/5.90/php7.md), [password length](../bc/5.90/password_length.md),
   [relation indexing](../bc/5.90/relation_indexing.md).
6. Continue with [11.5](#115-from-54-or-590-to-600).

### The data repair scripts

`update/common/scripts/<version>/` holds PHP scripts that repair or convert data for a step. Run the ones of the
versions you pass, from the installation root, after that version's SQL file, for example:

```bash
php update/common/scripts/4.1/updateimagesystem.php --help
php update/common/scripts/4.1/updateimagesystem.php
```

Read the first lines of a script, or its `--help`, before you run it. The scripts and what they say they do:

| Version | Script | Purpose |
|---|---|---|
| 4.0 | `updatebinaryfile.php`, `updatetipafriendpolicy.php`, `updatevatcountries.php` | binary file attributes, the tip-a-friend policy, VAT countries |
| 4.1 | `addlockstategroup.php`, `correctxmlalign.php`, `fixclassremoteid.php`, `fixezurlobjectlinks.php`, `fixnoderemoteid.php`, `fixobjectremoteid.php`, `initurlaliasmlid.php`, `updateimagesystem.php` | object states, XML alignment, remote ids, URL links, multi-language URL aliases, the image system |
| 4.2 | `fixorphanimages.php` | orphaned image files |
| 4.3 | `updatenodeassignment.php` | node assignments |
| 4.4, 4.5 | `updatesectionidentifier.php` | section identifiers |
| 4.6 | `removetrashedimages.php`, `updateordernumber.php` | images of trashed content, web shop order numbers |
| 5.0 | `deduplicatecontentstategrouplanguage.php`, `disablesuspicioususers.php`, `restorexmlrelations.php` | duplicate state group translations, disabling accounts whose login contains `<` or `>`, XML relations |
| 5.1 | `fiximagesoutsidevardir.php` | references to images outside `VarDir` |
| 5.2 | `cleanupdfscache.php` | cache records in the DFS storage table |
| 5.3 | `recreateimagesreferences.php`, `updatenodeassignmentparentremoteids.php` | missing image references, `parent_remote_id` of node assignments |
| 5.4 | `cleanuntranslatablerelations.php`, `cleanupfieldvaluerelations.php`, `fixremovedezurlobjectlinks.php`, `fixtrashedimagereferences.php` | stale relations, links and image references |
| 6.0 | `createaudittables.php`, `movetrashrecords.php` | the audit index tables of 6.0.15 (see [11.6](#116-from-any-60x-to-today)), who trashed what from `trashed.json` into the trash rows |
| any | `cleanup.php`, `updatecontentobjectname.php`, `updatenbxmlcontents.php` | general clean-up, object names, non-breaking space encoding in XML content |

A site that ran `5.3/updatenodeassignmentparentremoteids.php` or `updatenbxmlcontents.php` before should run it again.
Both used to page through their rows with a moving offset while changing the very rows they selected, so a run left
roughly half of them untouched. They now page by key and handle every row in one run; both exit with code 1 when reading the
rows fails instead of ending quietly. Running either script a second time is safe.

### Coming from a 5.x site on the Symfony stack

A 5.x site that ran the legacy kernel inside a Symfony project kept it in `ezpublish_legacy/`; the installer plugin
still installs it there when the project's `composer.json` sets `extra.symfony-app-dir`. The database and the legacy
settings, extensions and designs are those of the legacy installation, and the path above applies to them. To keep
running Exponential 6 inside a Symfony platform, see [Legacy bridge](../features/6.0/legacy-bridge.md) and the
[legacy bridge bundle specification](../specifications/6.0/legacy-bridge-bundle.md).

## 11.5 From 5.4 (or 5.90) to 6.0.0

1. **New code.** Either a fresh checkout or `composer create-project` of the new version, into which you copy your
   `settings/override/`, `settings/siteaccess/`, your own `extension/` directories and your own `design/` directories;
   or, when the site is a Composer project, change the constraint of `se7enxweb/exponential` in your `composer.json`
   and run `composer update se7enxweb/exponential`. Never let a tool replace your own settings or extensions.
2. **Record the version and bring the schema to what the 6.0 kernel uses.** The file records 6.0.0 and makes three
   schema changes a 5.4 database needs ([11.3](#the-612-72-and-73-directories)): it widens `ezuser.password_hash`
   from the `varchar(50)` of every 5.x schema to 255, the width of the kernel schema; it adds
   `ezcontentobject_trash.trashed`; and on PostgreSQL it renames the sequences to `<table>_<column>_seq`:

   ```bash
   mysql -u USER -p DATABASE < update/database/mysql/6.0/dbupdate-5.4.0-6.0.0.sql
   psql -U USER -d DATABASE -f update/database/postgresql/6.0/dbupdate-5.4-to-6.0.sql
   ```

   Apply the whole file: none of it is optional. With the default `[UserSettings] HashType=php_default` and
   `UpdateHash=true` every user's hash is rewritten at the first sign-in to a 60-character bcrypt hash, which a
   50-character column refuses or cuts, and the user cannot sign in again; without `trashed` moving content to the
   trash fails; with the old sequence names every insert that needs its new id fails on PostgreSQL. Each change leaves
   a database that already has it as it is, so the file can run again. Copies of the file from before October 2026
   only recorded the version; the 6.0.0 to 6.0.15 file of 11.6 makes the same changes, for a site that used one.
   Oracle (`ezoracle`) has no such file: run `ALTER TABLE ezuser MODIFY ( password_hash VARCHAR2(255) );` with your
   Oracle client, and add `trashed` (`ALTER TABLE ezcontentobject_trash ADD ( trashed INTEGER DEFAULT 0 NOT NULL );`)
   if the table lacks it. The MySQL file runs on every MySQL from 5.5.3 and on MariaDB (see the per-database notes
   above). Details: [Changelog 6.0.0](../../changelogs/6.0/6.0.0.md).
3. **PHP.** The current line runs on PHP 8.0 to 8.6 (`composer.json`: `^8.0`), Velocity included from its release 0.0.4.54. Releases 6.0.8 to
   6.0.14 required 8.1. A site on PHP 7.4 can run the current line again from 6.0.15, without support (6.0.8 to 6.0.14 need PHP 8.1). Check your own extensions for PHP 8
   problems: classes that extend `eZPersistentObject` or `eZDataType` are the usual cases. See
   [PHP 8 support](../bc/6.0/php8.md) and [PHP 8.0 support](../bc/6.0/php-8.0-support.md).
4. Continue with [11.6](#116-from-any-60x-to-today).

6.0.8 to 6.0.14 asked for 8.1 in `composer.json`; from 6.0.15 it accepts 8.0 again, so a server whose operating
system ships PHP 8.0 can take the current line under Apache, nginx or Velocity (Velocity from its release 0.0.4.54)
([PHP 8.0 support](../bc/6.0/php-8.0-support.md)). Composer enforces the range: on an older PHP, `composer install`
stops with "Your requirements could not be resolved to an installable set of packages" and names the PHP version,
before anything is changed.

## 11.6 From any 6.0.x to today

> **Note**
> **One command for the whole upgrade: xne.** On MariaDB / MySQL, PostgreSQL, SQLite, MongoDB and Oracle,
> `xne upgrade --root=<installation>` does steps 1 and 2 below in one run: it plans, makes a verified backup of the
> files and the database, writes the new release (a file patch, or a git fast-forward), runs `exp:upgrade`, checks the
> result and rolls everything back by itself when a step fails. `xne plan` shows first what it would change. See
> [Upgrading with xne](../guides/upgrading-with-xne.md). The steps below are what to do by hand, and what xne does for you.

### Step 1: put the new code in place

As in 11.5 step 1: a checkout of the tag or branch (`git fetch --tags`, `git checkout v6.0.<n>` or `main`) followed
by `composer install`, or `composer update se7enxweb/exponential` in a Composer project. Then regenerate the class
maps and clear the caches, in this order:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-all
```

Why the autoloads first: a new release can add or rename classes, and a class missing from the arrays is "not
found" even though its file is there. Why the caches next: INI, template and override caches hold what the old code
compiled.

The generator stops with exit status 1 on an option it does not know, so a mistyped option in an upgrade script is
noticed. When you regenerate the kernel array (`-k`), the directories in `.autoloadignore` are left out; the shipped
file excludes `vendor`, `var` and the `.claude` worktree folder. An installation that keeps other working copies of
the code inside its root (for example Git worktree folders) must add them there or pass `--exclude='<folder>'`;
otherwise kernel classes are mapped into those copies.

Then reload the PHP that serves the site: the PHP-FPM service of the site (`systemctl reload <service>`; on Plesk
`plesk-php<XY>-fpm`, not `php-fpm`) and, under Velocity, the server:

```bash
php bin/php/console exp:velocity deploy --dry-run
php bin/php/console exp:velocity deploy
```

`exp:velocity deploy` runs every step in the right order: the extension autoloads, the INI cache, the template,
override, translation and design caches, the engine archive when needed, the PHP-FPM reload
(`[DeploySettings] PhpFpmService`), the Velocity restart, then the content, HTTP and template-block caches and
Velocity's response cache. It prints PASS, FAIL or SKIP with the time of each and stops at the first failure. Add
`--kernel` when the upgrade added or renamed kernel classes (the release notes say so). The order matters: a cache
of rendered pages cleared before PHP runs the new code fills up again with pages of the old code. See
[chapter 8](08-serving-the-site.md#8314-deploying-a-change-expvelocity-deploy) and
[Velocity engines](../bc/6.0/velocity-engines.md).

**Compare your files with the new templates.** A release can change `.htaccess_root`, `.htaccess_root_static` and
`config.php-RECOMMENDED`; your `.htaccess` and `config.php` stay as they are:

```bash
php bin/php/console exp:setup:status                     # is .htaccess still a copy of a template?
php bin/php/console exp:setup:htaccess                   # the diff between your .htaccess and the new template
php bin/php/console exp:setup:htaccess --force --apply   # take the new rules (backup first), when the diff holds nothing of yours
php bin/php/console exp:config:list                      # settings new in config.php-RECOMMENDED show up as (not set)
```

Set the new settings you want with `exp:config:set <NAME> <value> --apply`; the settings you had keep their values.
See [Setting up .htaccess and config.php from the console](../guides/setup-files-from-the-console.md#12-after-an-upgrade).

**The request shield (6.0.15).** `config.php-RECOMMENDED` now loads the hook of `exp_request_shield`, which runs
request-shield before the kernel. Add the two lines to your `config.php`, above the HTTP cache's early exit:

```php
if ( is_file( __DIR__ . '/extension/exp_request_shield/bootstrap/hook.php' ) )
    require __DIR__ . '/extension/exp_request_shield/bootstrap/hook.php';
```

It enforces from the next request (under Velocity after a restart). See
[Request shield (BC)](../bc/6.0/request-shield.md).

**Image aliases made on demand (6.0.15).** Missing image aliases are made when the browser asks for them, not while
the page renders (`image.ini [AliasSettings] AliasGeneration=on-demand`, the default; `render` goes back). Take the new
rules for `index_image.php` from `.htaccess_root` (or the
[recipes](../examples/web-servers/image-aliases-on-demand.md) for nginx, LiteSpeed, Caddy and a cluster), allow the
script where root scripts are listed, and give images their own budget in the request shield. See
[Image aliases made on demand (BC)](../bc/6.0/image-aliases-on-demand.md).

**Pages that expire on time (6.0.15).** The template operator `cache_until` lets a template say until when its output
is true, and every cache honors it. Pages without a call and without `cache_ttl` are unchanged. `cache_ttl` keeps
working; the role-aware HTTP cache now keeps such pages only for the time that is left and serves no stale copy after
it, and their headers can carry `s-maxage`. Existing sites keep their (often empty) `[TimeZoneSettings] TimeZone`:
set it, as Setup > System information suggests. See
[Pages that expire on time (BC)](../bc/6.0/cache-until.md).

**The shortcut `./console` is shipped (6.0.15).** The root of the installation has a file `console` that runs
`bin/php/console`. An installation that made the shortcut by hand (`ln -s bin/php/console console`, or a copy) has an
untracked file where the update writes this one, and `git pull` refuses to overwrite it. `xne upgrade` recognizes
such a shortcut, keeps it in the upgrade's backup and writes the shipped file. Updating a Git checkout by hand, move the
link out of the way first (`mv console console.mine`), update, check that `./console list` works, then remove the old
link.

### Step 2: apply the database update

The file for the line is `update/database/<engine>/6.0/dbupdate-6.0.0-6.0.15.sql`, for MySQL, PostgreSQL and SQLite.
It records the version (`6.0.15stable`); on MySQL and PostgreSQL it makes the three changes of the 5.4 to 6.0.0 file
(the wider `ezuser.password_hash`, `ezcontentobject_trash.trashed` and, on PostgreSQL, the `<table>_<column>_seq`
sequence names) for a site that came from 5.x with a copy of that file from before October 2026, and leaves a
database that already has them as it is (SQLite needs none of them: [11.3](#the-612-72-and-73-directories)); and it
adds the tables and columns of the line: the PDF export footer
(`ezpdf_export.show_footer`, `footer_text`), OPML and podcast exports (`ezrss_export.opml_head`, `podcast_head`,
table `ezrss_export_opml_item`), the audit index (`expaudit_cursor`, `expaudit_event`, `expaudit_file`), bookmark
folders (`expbookmark_folder`, `ezcontentbrowsebookmark.folder_id`, `priority`), the e-mail preferences
(`expmail_category`, `expmail_consent_log`, `expmail_pending`, `expmail_preference`, `expmail_suppression`) and who
moved an object to the trash (`ezcontentobject_trash.trashed_by`, `trashed_via`; until they exist the kernel keeps
writing `<VarDir>/trash/trashed.json`, afterwards run `php update/common/scripts/6.0/movetrashrecords.php`, see
[the trash view](../bc/6.0/trash.md#where-trashed-by-is-kept)).

Apply it **once, whole, in order**.
The file is for one run only: a second run stops at the first column that is already there.
If the database already has a column, the statement fails and names it; skip only
that statement.

A site that came from 5.x and already applied an older copy of this file may still lack those three changes
(`SHOW COLUMNS FROM ezuser LIKE 'password_hash'` and `SHOW COLUMNS FROM ezcontentobject_trash LIKE 'trashed'`; on
PostgreSQL `\d ezuser`, `\d ezcontentobject_trash` and `\ds` in `psql`). Do not apply the file again: apply the current
5.4 to 6.0.0 file of your engine, which makes them and can run again, and then set the version row, which that file
sets to 6.0.0, back: `UPDATE ezsite_data SET value='6.0.15stable' WHERE name='ezpublish-version';`.

```bash
mysql -u USER -p DATABASE < update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql
```

Then create the audit index tables and index the audit files written so far (the audit trail is on by default from
6.0.15):

```bash
php update/common/scripts/6.0/createaudittables.php --dry-run
php update/common/scripts/6.0/createaudittables.php
```

The script works on every engine (MySQL/MariaDB, PostgreSQL, SQLite, Oracle and MongoDB, each through its schema
handler) and leaves existing tables alone, so it can be run again. `--dry-run` shows which tables are missing;
`--no-index` creates the tables only. If it stops with "The audit index classes are not in the autoload array", run
`php bin/php/ezpgenerateautoloads.php -k` first. See [Audit](../bc/6.0/audit.md).

Check the version row afterwards (the query in [11.2](#112-which-version-do-you-run)); expected `6.0.15stable`.

### Step 3: read the checklist of each period you pass

Read every release note between your version and today; each opens with what to check.

| From | Read |
|---|---|
| 6.0.0 | [6.0.1](../../changelogs/6.0/6.0.1.md): SQLite, replacing kernel modules from an extension |
| 6.0.1 | [6.0.2](../../changelogs/6.0/6.0.2.md): links in the online editor |
| 6.0.2 | [6.0.3](../../changelogs/6.0/6.0.3.md): datatype extensions joined the distribution |
| 6.0.3 | [6.0.4](../../changelogs/6.0/6.0.4.md): the responsive administration design |
| 6.0.4 | [6.0.5](../../changelogs/6.0/6.0.5.md): a failed 6.0.4 install, datatypes of extensions |
| 6.0.5 | [6.0.6](../../changelogs/6.0/6.0.6.md): `admin3` on phones and tablets |
| 6.0.6 | [6.0.7](../../changelogs/6.0/6.0.7.md): the last release for PHP 7.4 until 6.0.15 |
| 6.0.7 | [6.0.8](../../changelogs/6.0/6.0.8.md): **needs PHP 8.1**; and [PHP 8 support](../bc/6.0/php8.md) |
| 6.0.8 | [6.0.9](../../changelogs/6.0/6.0.9.md): PostgreSQL, REST access to content |
| 6.0.9 | [6.0.10](../../changelogs/6.0/6.0.10.md): the product name in templates, translations and overrides; [The product is called Exponential](../features/6.0/rebranding-to-exponential.md) |
| 6.0.10 | [6.0.11](../../changelogs/6.0/6.0.11.md): PHP 8.5, notification mail, page view counting |
| 6.0.11 | [6.0.12](../../changelogs/6.0/6.0.12.md): role-based template operators, several sites in one installation |
| 6.0.12 | [6.0.13](../../changelogs/6.0/6.0.13.md): **security fixes**, sort column checks; [Security hardening 6.0.13](../specifications/6.0/security-hardening-6.0.13.md), [Hardening](../bc/6.0/hardening.md) |
| 6.0.13 | [6.0.14](../../changelogs/6.0/6.0.14.md): MongoDB, the upgrade file check |
| 6.0.14 | [6.0.15](../../changelogs/6.0/6.0.15.md), then in order: [July and August 2026](../bc/6.0/behaviour-changes-2026-07-08.md), [16 to 30 September 2026](../bc/6.0/behaviour-changes-2026-09b.md) with [Security defaults](../specifications/6.0/security-defaults-2026-09.md), [1 and 2 October 2026](../bc/6.0/behaviour-changes-2026-10.md), [e-mail preferences and the mail gate](../bc/6.0/mail-preferences.md) |

The changes people meet most often when they reach 6.0.15:

- **Accounts without an `ezuser_setting` row cannot sign in** (16 August 2026): a user with no settings row used to
  count as enabled and now counts as disabled. Accounts made in the admin always have the row; accounts made by SQL,
  packages or migrations may not. The queries that find them are in the
  [August 2026 security specification](../specifications/6.0/security-hardening-2026-08.md#f-06-find-accounts-that-cannot-sign-in).
- **Overrides follow `Priority`** (12 July 2026): override blocks of `override.ini` are sorted by `Priority`, lowest
  first, and a block without it comes last. Review any `override.ini` where only some blocks have a `Priority`.
- **Security headers, `HttpOnly`/`SameSite` session cookies and a stricter upload check are on by default**
  (September and October 2026). `[Session] CookieSecure=auto` marks the session cookie `Secure` whenever the request
  came over HTTPS. If another host frames your admin, set the header deliberately.
- **Legacy extensions** were brought to one standard between 22 September and 2 October 2026:
  [Behaviour changes of the legacy extensions](../bc/6.0/extensions-behaviour-changes.md).
- **Static cache defaults** changed: [Static cache defaults](../bc/6.0/static-cache-defaults.md).
- **Static publishing** is new (November 2026): off until you switch it on; the upgrade step `6.0.15-static-publish-tables` makes the
  tables `exp_static_run` and `exp_static_page`. [Static publishing](../bc/6.0/static-publishing.md).
- **Velocity**, if you run it: [Velocity engine upgrade notes](../bc/6.0/velocity-engine-upgrade-notes.md) and
  [on-disk layout](../bc/6.0/velocity-ondisk-layout.md).

For the story by month, see the [chronicle](../history/2026/); for every single change, the
[ledger of the root repository](../history/ledger/exponential-root.md).

### Step 4: check your own extensions

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/console exp:checkclasses
```

`exp:checkclasses` loads every declared class and reports those PHP refuses to load, which is how a PHP 8
incompatibility in an extension shows. Extensions carry their own version in `ezinfo.php` and `extension.xml`, and the
admin's **Setup > Extensions** list shows it ([Extension list](../features/6.0/extension-list-and-downloads.md)). The
order in which extensions load changed in 2026: [Extension loading order](../features/6.0/extension-loading-order.md).
Composer-installed extensions are updated with their package: `composer update se7enxweb/<package>`, after reading
the package's notes in the [extensions' release notes](../../changelogs/extensions/README.md).
Since `se7enxweb/exponential-legacy-installer` 2.2.6 the extension package type is `exponential-extension`; the
original type `ezpublish-legacy-extension` keeps working, so your own extensions need no change
([composer.json for an extension](../help/extension-development/part-3-extension-developer/composer-json-for-extensions.md#the-type-exponential-extension-and-the-older-ezpublish-legacy-extension)).

Some classic extensions have their own upgrade scripts in `bin/php/`:

| Script | Upgrades |
|---|---|
| `php bin/php/ezwebinupgrade.php --to-version=<version>` | an existing `ezwebin` installation to the current package version |
| `php bin/php/ezflowupgrade.php --to-version=<version>` | the installed `ezflow` packages (`--package`, `--url`) |

Run them with `--help` first.

## 11.7 Verify the upgrade

```bash
php bin/php/ezcache.php --clear-all                                # ends without an error
php bin/php/console exp:checkdbfiles --no-verify-branches          # prints nothing: every update file is in place
php bin/php/console exp:checkclasses                               # no class PHP refuses to load
php bin/php/console exp:checkmanifest --all                        # the installed files against share/filelist.md5; exit status 0 when all match
php bin/php/console exp:expfetch                                   # the new version, PHP, engine and database at a glance; no error hint
```

`exp:expfetch` (the [system card](../features/6.0/system-card.md)) shows the version you upgraded to, the PHP
branch and its support date, the engine and the database in one screen, and ends with hints for what needs
attention (OPcache, a missing PHP extension, a stale help index, cron). Keep `./console exp:info --json --no-logo`
from before and after the upgrade and compare them to see every extension version that changed.

`exp:checkdbfiles` reports only problems, one line each: `!` for a file the upgrade path names but the disk lacks,
`?` for a file on disk the path does not know. No output (apart from the console's own `running ...` line) means the
update files are complete. Without `--no-verify-branches` it also tries to reach the retired SVN repository of the
old vendor and prints a `C` line for that; ignore it or add the option.

Then in the browser: the front page loads; you can log in to the admin; **Setup > System information** shows the new
version; a test item can be published and appears on the site. **Setup > Upgrade check** with **Check file
consistency** compares the installed files with the file manifest `share/filelist.md5` and lists the ones that differ
([File consistency check](../features/6.0/file-consistency-check.md)). Files you changed on purpose are expected
there.

Other tools that help after an upgrade:

| Command | When |
|---|---|
| `php bin/php/ezsqldiff.php --type=mysql --user=USER --password=PASS share/db_schema.dba <database>` | compare your database with the reference schema, which goes **first**. The output is the SQL that would turn the second argument (your database) into the first (the reference): a `CREATE TABLE` or `ADD` line names something an update step should have made, a `DROP TABLE` line a table only your database has (your own extensions' tables appear that way). Read it, do not run it. Exit code 0 when the schemas match, 1 when they differ (`--type` is `mysql` or `postgresql`). Chapters 14 to 16 use it the same way |
| `php bin/php/updateniceurls.php` | rebuild the URL aliases (`--update-nodes`) |
| `php bin/php/updatesearchindex.php` | reindex all content in the search engine |
| `php bin/php/cleanupversions.php --apply` | remove archived versions beyond the `VersionManagement` limits |

Last, clear the content cache and, under Velocity, its response cache, **after** the PHP-FPM reload or Velocity
restart, so that a page rendered by the old code is not served again:

```bash
php bin/php/ezcache.php --clear-tag=content
php bin/php/console exp:velocity cache clear --apply
```

## 11.8 If something goes wrong

| Symptom | What to do |
|---|---|
| A white page or HTTP 500 after the code change | Read `var/log/error.log`; run step 1 of 11.6 again; `vendor/` must match the new `composer.json`. |
| "The site is missing the software libraries it needs" (HTTP 503) | `vendor/` is missing: `composer install`; see [Repairing an installation](../bc/6.0/repair.md). |
| `Class ... not found` | `php bin/php/ezpgenerateautoloads.php -e`, then clear the caches. |
| An SQL file failed half way | Restore the backup and apply the file again from the start. |
| `SET storage_engine=InnoDB;` fails | An update file from before October 2026: the current files say `SET default_storage_engine=InnoDB;`. Take the current file, or skip that one line. |
| Someone cannot sign in | The `ezuser_setting` change of August 2026 (11.6, step 3). |
| A change does not show under Velocity | `exp:velocity restart` (or `deploy`), then `exp:velocity cache clear`. |

More in [chapter 12](12-troubleshooting.md).

A published release never changes; a fix always comes as the next version. To see what a version holds, open its
changelog: [6.0.0 to 6.0.15](../../changelogs/6.0/6.0.15.md).

**Demo mode (6.0.15).** Nothing changes on an upgraded site unless the environment variable `EXP_DEMO_MODE=1` is set, which is only for public demos. After upgrading a production server, check that no process of a real site has it (`grep -r EXP_DEMO_MODE` over the PHP-FPM pools, virtual hosts, `.htaccess` files, service units and crontabs). [Demo mode](../bc/6.0/demo-mode.md).

**Icon themes of extensions (6.0.15).** The shipped rewrite rules now serve `extension/<name>/icons/` (SVG, PNG and GIF images whose name has exactly one extension) as files. An upgrade never rewrites your own `.htaccess` or server configuration: if an extension of the site ships icons (`icon.ini [ExtensionSettings] IconExtensions[]`), copy the rule into it, before the front controller rule. Apache `.htaccess`: `RewriteRule ^extension/[^/]+/icons/[A-Za-z0-9_/-]+\.(svg|png|gif)$ - [L]`; a virtual host takes `^/extension/...`, nginx `location ~ ^/extension/[^/]+/icons/[A-Za-z0-9_/-]+\.(svg|png|gif)$ { try_files $uri =404; }`. Velocity and the generated FrankenPHP configuration have it after `exp:velocity deploy`. Every server: [Web server rules](../bc/6.0/ICONS.md#web-server-rules).

## References

In this repository:

- [Upgrading](../guides/upgrading.md): the step-by-step guide this chapter extends.
- [Setting up .htaccess and config.php from the console](../guides/setup-files-from-the-console.md): compare both files with the new templates.
- Release notes: [changelogs of 6.0](../../changelogs/6.0/6.0.15.md) ([6.0.0](../../changelogs/6.0/6.0.0.md) to
  [6.0.14](../../changelogs/6.0/6.0.14.md)), the [extensions' release notes](../../changelogs/extensions/README.md),
  [all changelogs](../../changelogs/README.md).
- Behaviour changes: [July and August 2026](../bc/6.0/behaviour-changes-2026-07-08.md),
  [16 to 30 September 2026](../bc/6.0/behaviour-changes-2026-09b.md),
  [1 and 2 October 2026](../bc/6.0/behaviour-changes-2026-10.md),
  [legacy extensions](../bc/6.0/extensions-behaviour-changes.md),
  [e-mail preferences](../bc/6.0/mail-preferences.md), [static cache defaults](../bc/6.0/static-cache-defaults.md),
  [Velocity engine upgrade notes](../bc/6.0/velocity-engine-upgrade-notes.md).
- PHP: [PHP 8 support](../bc/6.0/php8.md), [PHP 8.0 support](../bc/6.0/php-8.0-support.md),
  [5.90 and PHP 7](../bc/5.90/php7.md).
- Security: [Hardening of 6.0.13](../bc/6.0/hardening.md),
  [Security hardening 6.0.13](../specifications/6.0/security-hardening-6.0.13.md),
  [Security hardening August 2026](../specifications/6.0/security-hardening-2026-08.md),
  [Security defaults](../specifications/6.0/security-defaults-2026-09.md).
- [Audit](../bc/6.0/audit.md), [Maintenance mode](../features/6.0/maintenance-mode.md),
  [File consistency check](../features/6.0/file-consistency-check.md),
  [Repairing an installation](../bc/6.0/repair.md), [Velocity engines](../bc/6.0/velocity-engines.md).
- [Legacy bridge](../features/6.0/legacy-bridge.md).
- [Operating a site](../guides/operating-a-site.md): backups, caches and repairs.
- [History](../history/README.md): the [2026 chronicle](../history/2026/) and the
  [ledger](../history/ledger/exponential-root.md).
- Code: `update/database/`, `update/common/scripts/`, `bin/php/checkdbfiles.php`, `bin/php/checkclasses.php`,
  `bin/php/ezsqldiff.php`, `lib/version.php`.

External:

- PHP migration guides: [8.0](https://www.php.net/manual/en/migration80.php),
  [8.1](https://www.php.net/manual/en/migration81.php), [8.2](https://www.php.net/manual/en/migration82.php),
  [8.3](https://www.php.net/manual/en/migration83.php), [8.4](https://www.php.net/manual/en/migration84.php),
  [8.5](https://www.php.net/manual/en/migration85.php).
- Database backups: [mysqldump](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html),
  [pg_dump](https://www.postgresql.org/docs/current/app-pgdump.html),
  [SQLite backup command](https://sqlite.org/cli.html),
  [PostgreSQL pgcrypto](https://www.postgresql.org/docs/current/pgcrypto.html).
- The storage engine variable: [MariaDB server system variables](https://mariadb.com/docs/server/server-management/variables-and-modes/server-system-variables)
  (`storage_engine`: deprecated in 5.5, removed in 12.0; `default_storage_engine`).
- Composer: [update](https://getcomposer.org/doc/03-cli.md#update-u-upgrade).
- GitHub: [se7enxweb/exponential releases](https://github.com/se7enxweb/exponential/releases).

[Contents](README.md) · Previous: [10. After installing](10-after-installing.md) · Next: [12. Troubleshooting](12-troubleshooting.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../help/partners/partners-start-here.md) and [How to apply](../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
