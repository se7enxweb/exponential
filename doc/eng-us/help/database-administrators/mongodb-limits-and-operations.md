---
title: "MongoDB: limits and operations"
audience: dba
category: database-administration
order: 18
summary: What the MongoDB adapter of Exponential cannot do yet, how to find untranslated SQL in the logs, how upgrades work without SQL update files, backups with mongodump, the migration scripts in bin/mongodb, and what to monitor on a MongoDB site.
keywords: MongoDB, limits, MONGO TODO, adapter, untranslated SQL, eztags, ezflow, shop, URL alias, upgrade check, collections, createaudittables, mongodump, mongorestore, export_mysql.sh, mysql2ndjson.py, import_all.sh, validate_ndjson.sh, fixup_ndjson.py
type: help
---
# MongoDB: limits and operations

This page is for database administrators who decide whether MongoDB fits a site, or who already run one. It answers:
what the adapter does not support, how to recognize a feature that silently returns nothing, how upgrades and schema
checks work without SQL, how to back up, and how a MySQL site is moved to MongoDB. Sources:
[MongoDB as the database](../../features/6.0/mongodb-database-support.md),
[9.5 MongoDB](../../install/09-databases.md#95-mongodb) and section 26 of the
[porting reference](../../bc/6.0/MONGODB_KERNEL_SUPPORT_EXPANSION.md).

## Contents

1. [How the adapter works](#how-the-adapter-works)
2. [Transactions](#transactions)
3. [Known limits](#known-limits)
4. [Finding untranslated SQL](#finding-untranslated-sql)
5. [Upgrades without SQL files](#upgrades-without-sql-files)
6. [Backups](#backups)
7. [Moving a MySQL site to MongoDB](#moving-a-mysql-site-to-mongodb)
8. [Performance](#performance)
9. [Checklist](#checklist)

## How the adapter works

`expMongoDB` never runs real SQL. It parses the kernel's SQL-shaped calls and turns them into `find`, `aggregate`,
insert, upsert and delete operations on collections named like the kernel's tables (`ezcontentobject`,
`ezcontentobject_tree` and so on). Its schema handler is `expMongoSchema` (`settings/dbschema.ini`, type `mongo`).
`eZDB::instance()->databaseName()` returns `mongo`.

## Transactions

Exponential saves content in many steps between `begin()` and `commit()`. Since 6.0.15 these are real MongoDB
transactions where the server has them: a publication that is interrupted or refused leaves nothing behind.

**You get transactions only on a replica set (one member is enough), from MongoDB 4.4.**

| Server | Transactions |
|---|---|
| Replica set, one member is enough (MongoDB 4.4 or later) | yes |
| Sharded cluster (MongoDB 4.4 or later) | yes, not tested |
| Standalone server | no: every change is stored at once, as before 6.0.15. The site works; Setup > System information and `./console exp:system:info` say "The database runs without transactions" |
| FerretDB, Amazon DocumentDB, Azure Cosmos DB | no; `[MongoWireSettings] Transactions=enabled` uses them where the server offers them, which is not tested |

**Making a standalone server a replica set of one member.** Take a backup first. Set the name in `mongod.conf`:

```yaml
replication:
  replSetName: rs0
```

With `security.authorization: enabled`, MongoDB also asks for a `security.keyFile`. Restart `mongod`, run
`rs.initiate()` once in `mongosh`, and restart PHP-FPM or Velocity, which ask the server once per process. The data and
the settings of the site stay as they are.

**How it behaves:**

- Two editors who publish at the same time do not stop each other. When the server ends a transaction because of
  another one, the driver waits up to 30 seconds and makes the changes again.
- It does so only while the documents to change are unchanged. When someone else changed one of them, nothing is stored
  and the editor gets the error page and saves again.
- MongoDB ends a transaction after 60 seconds (`transactionLifetimeLimitSeconds`). The driver makes the changes again;
  only a transaction whose changes alone take longer than the limit fails. Raise the limit for very large imports.
- **A refused write now ends the request.** When the server refuses a write inside a transaction (a duplicate key),
  everything since `begin()` is rolled back and the visitor gets the error page, as on MySQL. Before, and still on a
  standalone server, the driver logs it and returns `false`, and the rest is stored. Test your extensions on a staging copy
  before you change a standalone server into a replica set.
- Ids (`ezsequence`) are given out outside the transaction: a rollback leaves a gap, never a duplicate.
- Making or dropping an index or a collection stores the open transaction first, as on MySQL.
- `[MongoWireSettings] Transactions=disabled` in `site.ini` returns to storing every change at once.

## Known limits

Since Exponential 6.0.15 a SELECT the adapter cannot turn into MongoDB operations (joins, `GROUP BY` with `HAVING`,
`UNION`, derived tables, sub-selects) is answered by the **SQL fallback**: the collections the statement names are
copied into an in-memory SQLite database, typed by the `.dba` schema, and the statement runs there, so it returns
what MySQL, PostgreSQL and SQLite return. The copy is kept until the next write through the adapter or for two
seconds. Settings in `site.ini [DatabaseSettings]`:

| Setting | Default | What it does |
|---|---|---|
| `MongoSQLFallback` | `enabled` | `disabled` restores the behavior of 6.0.14: an empty result and a `MONGO TODO` warning |
| `MongoSQLFallbackMaxRows` | `200000` | a collection with more documents is not copied; the statement is refused as before |
| `MongoSQLFallbackLifetime` | `2` | seconds a copy keeps answering when no write came in between |

The fallback needs PHP's `sqlite3` extension (bundled with PHP). It costs a read of every document of the
collections involved, so the kernel's frequent paths keep their own MongoDB pipelines; the fallback serves the
admin views, reports, cronjobs and extensions that send SQL of their own.

What remains:

- A SELECT over a collection larger than `MongoSQLFallbackMaxRows`, and a write that needs SQL (an `UPDATE` or
  `DELETE` with a join or a sub-select the adapter cannot read), are refused and logged. An empty result is not an
  answer: code that decides access with its own SQL must read it as "no", never as "nothing restricts this".
- The SQL query cache does not apply.
- There are no SQL update files.
- Errors: `errorNumber()` reports MongoDB's codes (`11000` for a duplicate key); outside a transaction the driver answers
  `false` and throws nothing ([Database error codes and messages](error-codes-and-messages.md)).

Measured on 18 November 2026 with the same site package installed on SQLite, MongoDB and Oracle: the front end and
the admin pages, content creation, publishing, moving with URL aliases, roles, tags, search, the cronjob parts and
the trash give the same results on MongoDB as on SQLite; the details are in
[Database support](../database-support.md#engine-parity-measured). Earlier limits of this page (deep URL alias
regeneration after a move, empty role and policy lists, cronjobs, `eztags`) no longer apply.

Test every extension and every workflow your site uses on a staging copy before you go live.

## Finding untranslated SQL

Search the logs for the marker the adapter writes:

```bash
grep -rn "MONGO TODO" var/log/ | tail -20
grep -rn "sqlFallback\|refused" var/log/error.log | tail -20
```

A `MONGO TODO` warning appears only with `MongoSQLFallback=disabled`; with the fallback on, a statement it could not
answer is logged as an error that starts with `expMongoDB::sqlFallback` (too many documents, or SQL that SQLite
does not accept). Each hit names a statement that returned an empty result instead of data. A page that shows "nothing found" where
other engines show content usually has a hit here. Report kernel statements on the
[software tracker](https://github.com/se7enxweb/exponential/issues); fix your own extensions' SQL
([Reviewing extension SQL for every engine](portable-sql-for-extensions.md)).

## Upgrades without SQL files

MongoDB has no `update/database/` directory. What replaces it:

- **Setup > Upgrade check**, "Check database consistency", compares collections instead of tables: missing
  collections grouped by feature, collections not in the schema, and the `mongosh` commands that create the missing
  ones ([The upgrade check](../../guides/upgrade-check.md#6-run-the-database-consistency-check)).
- `php update/common/scripts/6.0/createaudittables.php` creates the audit index collections of 6.0.15 through the
  schema handler (`--dry-run` first).
- The trash documents get `trashed_by` and `trashed_via` when written; older ones read as their defaults, so
  `movetrashrecords.php` runs as on the other engines.
- `./console exp:upgrade` has the step `6.0.15-mongodb-corrections`: it corrects a unique index that refused addresses in
  a second language, unique indexes that allowed only one row without a value (`ezcontentobject.remote_id`), counters that were lower than the ids in use (an imported database), and texts such as `2024` that
  the setup had stored as numbers. Without `--apply` it only shows what it would do. A text that lost zeros on the way
  (`007` stored as 7) becomes `7`; correct such a value by hand.
- Run `bin/mongodb/create_indexes.js` again after an upgrade.

See [11.3 The update files](../../install/11-upgrading.md#113-the-update-files).

## Backups

```bash
mongodump --uri="mongodb://exponential@localhost:27017/exponential" --out=/backup/$(date +%F)
mongorestore --uri="mongodb://exponential@localhost:27017/exponential" --drop /backup/2026-10-05
```

The tools ask for the password when the URI has none. Replica sets, oplog-based point-in-time backups and snapshots
are MongoDB's own features and work as with any client. Back up `var/storage` and `settings/override` with the
database ([Backups per engine](backups-per-engine.md)).

## Moving a MySQL site to MongoDB

The scripts in `bin/mongodb/` move an existing MySQL site:

| Script | Role |
|---|---|
| `export_mysql.sh` | dumps every Exponential table from MySQL to NDJSON (the password comes from `MYSQL_PASSWORD`) |
| `mysql2ndjson.py` | the converter `export_mysql.sh` calls |
| `fixup_ndjson.py` | post-processes the files: empty (null) fields left out, known integer fields cast; the text "NULL" in a text field stays |
| `validate_ndjson.sh` | checks that each file is valid JSON, one object per line; exit 1 on errors |
| `import_all.sh` | imports the files into MongoDB in dependency order |

The procedure is section 18 of the [porting reference](../../bc/6.0/MONGODB_KERNEL_SUPPORT_EXPANSION.md). Plan a
maintenance window, then create the indexes and run the cronjobs ([Moving a site to another engine](moving-between-engines.md)).

## Performance

Performance follows the number of statements per page, because each kernel call becomes one or more MongoDB
operations. The indexes from `create_indexes.js` are the first lever; the caches in front of the database are the
second ([Performance and scaling](performance-and-scaling.md)).

## Checklist

- [ ] Every extension and workflow tested on staging; no `MONGO TODO` in the logs after a full click-through.
- [ ] `eztags`, shop checkout and `ezflow` not needed, or tested.
- [ ] Indexes created after install and after each upgrade.
- [ ] Upgrade check run after each upgrade; missing collections created.
- [ ] `mongodump` backups scheduled and a restore tested.

## Related pages

- [Setting up MongoDB](mongodb-setup.md)
- [Choosing an engine](choosing-an-engine.md)
- [MongoDB for hosts](../hosting/basics/mongodb-for-hosts.md)
- [Free documentation](../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../partners/partners-start-here.md) and [How to apply](../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
