---
title: The v5 database translator
audience: dxp-developer, developer, dba
category: dxp-development
order: 3
summary: How the Exponential 6 kernel works on a Platform 5 database in Nexus 1.3.0.12 - the extension sevenx_exponential_platform_v5_database_translator rewrites the kernel's ez* table SQL to the Platform's ibexa_* tables and maps result rows back, for MySQL, MariaDB, PostgreSQL and SQLite, so both kernels share one database.
keywords: database translator, sevenx_exponential_platform_v5_database_translator, ibexa_ tables, ez tables, ImplementationAlias, QueryTranslatorSQLRewriter, QueryTranslatorDriverMySQLiDB, QueryTranslatorDriverPostgreSQLDB, QueryTranslatorDriverSQLite3DB, shared database, dual kernel, Nexus, 1.0.2
type: help
---
# The v5 database translator

The Platform 5 schema names its tables `ibexa_*` (`ibexa_content`, `ibexa_content_type`, ...). The Exponential 6
kernel writes its SQL with the `ez*` names (`ezcontentobject`, `ezcontentclass`, ...). The extension
**`sevenx_exponential_platform_v5_database_translator`** (`se7enxweb/sevenx_exponential_platform_v5_database_translator`,
version **1.0.2** in Nexus 1.3.0.12) sits between the two, so both kernels work on one database.

[Nexus dual kernel: start here](README.md) · Repository:
<https://github.com/se7enxweb/sevenx_exponential_platform_v5_database_translator>

## Contents

1. [How it works](#how-it-works)
2. [What it rewrites](#what-it-rewrites)
3. [How it is switched on](#how-it-is-switched-on)
4. [Versions](#versions)
5. [Good to know](#good-to-know)
6. [Related pages](#related-pages)

## How it works

The extension subclasses the three database handlers of the Exponential 6 kernel (`eZMySQLiDB`, `eZPostgreSQLDB` and
`eZSQLite3DB`). Every statement is rewritten just before it goes to the database, and every result row is mapped
just after it comes back. The kernel itself is unmodified: its own queries, and those of the extensions, run as
written.

| Class | Role |
|---|---|
| `QueryTranslatorSQLRewriter` | the shared rewriter: table and column maps, `rewriteSQL()` and `remapResultRow()` |
| `QueryTranslatorDriverMySQLiDB` | MySQL and MariaDB |
| `QueryTranslatorDriverPostgreSQLDB` | PostgreSQL |
| `QueryTranslatorDriverSQLite3DB` | SQLite |

## What it rewrites

Outbound, on the SQL text:

1. **Table names**: `ezcontentobject` to `ibexa_content`, `ezcontentclass` to `ibexa_content_type` and the others,
   the longest name first so a prefix never matches early.
2. **Column names** that are the same everywhere: `contentclass_id` to `content_type_id`,
   `contentclassattribute_id` to `content_type_field_definition_id`, `contentclass_version` to
   `content_type_status`.
3. **`version` to `status`** on the content type tables, qualified (`table.version`) or, when the query only touches
   content type tables, unqualified.
4. **Datatype identifiers** in quoted literals: `'ezstring'` to `'ibexa_string'` and the others, so
   `WHERE data_type_string = 'ezstring'` finds the Platform's rows.

Inbound, on each result row: the legacy column name is added next to the new one (the kernel often reads
`SELECT *` results by the old names), and datatype identifiers are mapped back, so the kernel's datatype registry
finds its classes.

## How it is switched on

The Exponential 6 kernel picks its database handler from `[DatabaseSettings] ImplementationAlias[]`. The
extension's own `settings/site.ini.append.php` points the aliases of MySQL, PostgreSQL and SQLite at its classes:

```ini
[DatabaseSettings]
ImplementationAlias[ezmysqli]=QueryTranslatorDriverMySQLiDB
ImplementationAlias[sqlite3]=QueryTranslatorDriverSQLite3DB
ImplementationAlias[ezpostgresql]=QueryTranslatorDriverPostgreSQLDB
...
```

The extension must be **the first** in `ActiveExtensions[]` (Nexus does this in `src/LegacySettings/override/site.ini.append.php`),
so the aliases are set before any other extension opens a connection.

## Versions

| Version | Released | What it brought |
|---|---|---|
| `v1.0.0` | 2026-12-03 | the first release, a community project |
| `v1.0.1` | 18 December 2026 (today) | officially supported for Exponential 6 |
| `v1.0.2` | 18 December 2026 (today) | PostgreSQL: new row ids from the Platform table's sequence, `md5()` without pgcrypto; `QueryTranslatorSQLRewriter::platformTableName()` |

MySQL, MariaDB and SQLite behave the same in 1.0.1 and 1.0.2. The PostgreSQL changes are described in
[PostgreSQL notes](postgresql-notes.md).

## Good to know

- **One schema, the Platform's.** The database is created by the Platform's installer
  (`exponential:install exponential-media`) and keeps the Platform's table names; the translator adapts the
  Exponential 6 kernel to it, not the other way round.
- **Your own SQL.** Extensions that write SQL with the legacy names work, because their SQL passes the same rewriter.
  SQL that already uses `ibexa_*` names passes unchanged.
- **Caches.** Both kernels cache content. After writing with one kernel from a script, clear the other's caches if
  it must see the change at once.

## Related pages

- [PostgreSQL notes](postgresql-notes.md)
- [Siteaccesses and legacy settings](siteaccesses-and-legacy-settings.md)
- [Migrating from eZ Platform and Ibexa, 16.6.4 The database, step by step](../../../install/16-migrating-from-ez-platform-and-ibexa.md#1664-the-database-step-by-step)
- [Databases: MySQL, PostgreSQL and SQLite](../databases-mysql-postgresql-sqlite.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
