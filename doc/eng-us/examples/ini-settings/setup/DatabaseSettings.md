---
title: setup.ini [DatabaseSettings]
audience: developer, admin
category: examples
summary: "The settings of [DatabaseSettings] in setup.ini: DefaultType, DefaultServer, DefaultPort, DefaultName, DefaultUser, DefaultPassword, DefaultPort_pgsql, DefaultUser_pgsql ..."
keywords: setup.ini, DatabaseSettings, INI, setting, DefaultType, DefaultServer, DefaultPort, DefaultName, DefaultUser, DefaultPassword, DefaultPort_pgsql, DefaultUser_pgsql, DefaultPort_sqlserver, DefaultUser_sqlserver, DefaultPort_tidb, DefaultPort_cockroachdb, DefaultPort_yugabytedb, DefaultUser_yugabytedb, DefaultName_duckdb, DefaultServer_duckdb, DefaultUser_duckdb, DefaultServer_libsql, DefaultPort_libsql, DefaultUser_libsql, DefaultName_libsql, DefaultMode_libsql, DefaultFile_libsql, DefaultServer_turso, DefaultPort_turso, DefaultUser_turso, DefaultName_turso, DefaultServer_rqlite, DefaultPort_rqlite, DefaultUser_rqlite
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseSettings]

The block `[DatabaseSettings]` of `settings/setup.ini`, with 42 setting(s).

Never edit `settings/setup.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/setup.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in an extension (read when the extension is active).

## DefaultType

> The database system the setup wizard lists first and preselects.  
> One of sqlite3, mysqli, pgsql, mongodb. SQLite needs no database server;  
> when the PHP sqlite3 extension is missing the wizard falls back to the  
> first available system and says so.  

Default: `sqlite3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultType=sqlite3
*/ ?>
```

## DefaultServer

Default: `localhost`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer=localhost
*/ ?>
```

## DefaultPort

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort=
*/ ?>
```

## DefaultName

Default: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName=exponential
*/ ?>
```

## DefaultUser

Default: `root`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser=root
*/ ?>
```

## DefaultPassword

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPassword=
*/ ?>
```

## DefaultPort_pgsql

> Default<Setting>\_<type> replaces the value above on the database page for  
> that system: a PostgreSQL server has no user root and listens on 5432.  

Default: `5432`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_pgsql=5432
*/ ?>
```

## DefaultUser_pgsql

Default: `postgres`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_pgsql=postgres
*/ ?>
```

## DefaultPort_sqlserver

Default: `1433`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_sqlserver=1433
*/ ?>
```

## DefaultUser_sqlserver

Default: `sa`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_sqlserver=sa
*/ ?>
```

## DefaultPort_tidb

Default: `4000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_tidb=4000
*/ ?>
```

## DefaultPort_cockroachdb

Default: `26257`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_cockroachdb=26257
*/ ?>
```

## DefaultPort_yugabytedb

Default: `5433`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_yugabytedb=5433
*/ ?>
```

## DefaultUser_yugabytedb

Default: `yugabyte`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_yugabytedb=yugabyte
*/ ?>
```

## DefaultName_duckdb

> DuckDB is one file in var/storage/duckdb: no server, user or password  

Default: `exponential.duckdb`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_duckdb=exponential.duckdb
*/ ?>
```

## DefaultServer_duckdb

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_duckdb=
*/ ?>
```

## DefaultUser_duckdb

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_duckdb=
*/ ?>
```

## DefaultServer_libsql

> libSQL: a server (sqld) on port 8080 with no user (the password is its auth token),  
> or in the embedded file mode a file in var/storage/sqlite3 (DefaultFile\_libsql);  
> DefaultMode\_libsql is the mode the page preselects (remote or file)  

Default: `127.0.0.1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_libsql=127.0.0.1
*/ ?>
```

## DefaultPort_libsql

Default: `8080`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_libsql=8080
*/ ?>
```

## DefaultUser_libsql

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_libsql=
*/ ?>
```

## DefaultName_libsql

Default: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_libsql=exponential
*/ ?>
```

## DefaultMode_libsql

Default: `remote`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultMode_libsql=remote
*/ ?>
```

## DefaultFile_libsql

Default: `exponential-libsql.db`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultFile_libsql=exponential-libsql.db
*/ ?>
```

## DefaultServer_turso

> Turso: always remote, HTTPS on 443, a database token  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_turso=
*/ ?>
```

## DefaultPort_turso

Default: `443`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_turso=443
*/ ?>
```

## DefaultUser_turso

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_turso=
*/ ?>
```

## DefaultName_turso

Default: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_turso=exponential
*/ ?>
```

## DefaultServer_rqlite

> rqlite: any node of the cluster, HTTP on 4001; User and Password are its basic auth  

Default: `127.0.0.1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_rqlite=127.0.0.1
*/ ?>
```

## DefaultPort_rqlite

Default: `4001`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_rqlite=4001
*/ ?>
```

## DefaultUser_rqlite

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_rqlite=
*/ ?>
```

## DefaultName_rqlite

Default: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_rqlite=exponential
*/ ?>
```

## DefaultServer_d1

> Cloudflare D1: Server is the account id, the database name its id, the password an API token  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_d1=
*/ ?>
```

## DefaultPort_d1

Default: `443`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_d1=443
*/ ?>
```

## DefaultUser_d1

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_d1=
*/ ?>
```

## DefaultName_d1

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_d1=
*/ ?>
```

## DefaultPort_hana

> SAP HANA: the SQL port of the tenant database (3<instance>41: 39041 for HANA  
> express, 443 for HANA Cloud); the database is the schema the site's tables go in  

Default: `39041`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_hana=39041
*/ ?>
```

## DefaultUser_hana

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_hana=
*/ ?>
```

## DefaultPort_monetdb

> MonetDB: monetdbd on port 50000, its default user monetdb  

Default: `50000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_monetdb=50000
*/ ?>
```

## DefaultUser_monetdb

Default: `monetdb`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_monetdb=monetdb
*/ ?>
```

## SQLSchema

> CleanSQL=kernel\_clean.sql  
> DemoSQL=demokernel.sql  

Default: `kernel_schema.sql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
SQLSchema=kernel_schema.sql
*/ ?>
```

## CleanSQLData

Default: `cleandata.sql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
CleanSQLData=cleandata.sql
*/ ?>
```

## DemoSQLData

Default: `demodata.sql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DemoSQLData=demodata.sql
*/ ?>
```

## Related

- [All blocks of setup.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/setup.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
