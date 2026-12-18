---
title: PostgreSQL notes for the Nexus dual kernel
audience: dxp-developer, developer, dba
category: dxp-development
order: 4
summary: Running Exponential Platform Nexus 1.3.0.12 with both kernels on PostgreSQL - the versions tested, the connection, how the database translator 1.0.2 takes new row ids from the Platform's sequences and uses PostgreSQL's own md5(), and the checks to run after an install.
keywords: PostgreSQL, Postgres, pgsql, pdo_pgsql, serial, sequence, pg_get_serial_sequence, lastSerialID, md5, pgcrypto, database translator, 1.0.2, Nexus, dual kernel, PostgreSQL 16
type: help
---
# PostgreSQL notes for the Nexus dual kernel

Exponential Platform Nexus 1.3.0.12 runs both kernels on PostgreSQL. The project's CI installs the demo on
**PostgreSQL 16** with PHP 8.4, 8.5 and 8.6 and checks that each kernel reads what the other wrote. This page lists
what is particular to PostgreSQL.

[Nexus dual kernel: start here](README.md)

## Contents

1. [Requirements and connection](#requirements-and-connection)
2. [New row ids come from the Platform's sequences](#new-row-ids-come-from-the-platforms-sequences)
3. [md5() without pgcrypto](#md5-without-pgcrypto)
4. [Checks after an install](#checks-after-an-install)
5. [Related pages](#related-pages)

## Requirements and connection

- PHP extensions `pdo_pgsql` (Platform kernel) and `pgsql` (Exponential 6 kernel).
- The database translator **1.0.2** or newer. Nexus 1.3.0.12 installs it.
- One connection for both kernels, in `.env.local`:

```bash
DATABASE_URL="postgresql://nexus:secret@127.0.0.1:5432/nexus?serverVersion=16&charset=utf8"
```

The database user needs to create tables and sequences for the install, as for any Platform install.

## New row ids come from the Platform's sequences

When the Exponential 6 kernel inserts a row, it asks the database for the new id (`lastSerialID()`). On
PostgreSQL the Platform's tables take their ids from the sequences that belong to the `ibexa_*` tables. Since
version 1.0.2 the translator asks PostgreSQL for the sequence of the Platform table the row went to
(`pg_get_serial_sequence()`), so a content object the Exponential 6 kernel creates gets the id the Platform expects,
and its versions, attributes and locations are written with it.

The method `QueryTranslatorSQLRewriter::platformTableName()` returns the Platform table that serves a legacy table;
use it in your own code when you need the same answer.

## md5() without pgcrypto

The Exponential 6 kernel uses `md5()` in SQL, for example for URL alias lookups. Since 1.0.2 the translator uses
PostgreSQL's built-in `md5()` function, so the database does not need the `pgcrypto` extension.

## Checks after an install

1. Open `/legacy_site/` and sign in at `/legacy_admin/user/login`.
2. Publish a test object in `/legacy_admin/` and open it in the Admin UI: it must show with its fields.
3. Create an object in the Admin UI and open it in `/legacy_admin/`.
4. Open a page of the legacy front end by its URL alias (this uses `md5()`).

If step 2 ends with the object missing, check the translator version
(`composer show se7enxweb/sevenx_exponential_platform_v5_database_translator`): it must be 1.0.2 or newer.

## Related pages

- [The database translator](the-database-translator.md)
- [Installing Nexus with both kernels](installing-nexus-with-both-kernels.md)
- [Databases: MySQL, PostgreSQL and SQLite](../databases-mysql-postgresql-sqlite.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
