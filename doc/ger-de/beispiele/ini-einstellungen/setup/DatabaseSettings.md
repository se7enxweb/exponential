---
title: setup.ini [DatabaseSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseSettings] in setup.ini: DefaultType, DefaultServer, DefaultPort, DefaultName, DefaultUser, DefaultPassword, DefaultPort_pgsql, DefaultUser_pgsql ..."
keywords: Einstellung, setup.ini, DatabaseSettings, INI, setting, DefaultType, DefaultServer, DefaultPort, DefaultName, DefaultUser, DefaultPassword, DefaultPort_pgsql, DefaultUser_pgsql, DefaultPort_sqlserver, DefaultUser_sqlserver, DefaultPort_tidb, DefaultPort_cockroachdb, DefaultPort_yugabytedb, DefaultUser_yugabytedb, DefaultName_duckdb, DefaultServer_duckdb, DefaultUser_duckdb, DefaultServer_libsql, DefaultPort_libsql, DefaultUser_libsql, DefaultName_libsql, DefaultMode_libsql, DefaultFile_libsql, DefaultServer_turso, DefaultPort_turso, DefaultUser_turso, DefaultName_turso, DefaultPort_hana, DefaultUser_hana, DefaultPort_monetdb
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseSettings]

Der Block `[DatabaseSettings]` von `settings/setup.ini`, mit 34 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## DefaultType

> Das Datenbanksystem, das der Setup-Assistent zuerst aufführt und vorauswählt.  
> Eines von sqlite3, mysqli, pgsql, mongodb. SQLite braucht keinen Datenbankserver;  
> fehlt die PHP-Erweiterung sqlite3, weicht der Assistent auf das  
> erste verfügbare System aus und sagt das.  

Standard: `sqlite3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultType=sqlite3
*/ ?>
```

## DefaultServer

Standard: `localhost`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer=localhost
*/ ?>
```

## DefaultPort

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort=
*/ ?>
```

## DefaultName

Standard: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName=exponential
*/ ?>
```

## DefaultUser

Standard: `root`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser=root
*/ ?>
```

## DefaultPassword

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPassword=
*/ ?>
```

## DefaultPort_pgsql

> Default<Setting>\_<type> ersetzt auf der Datenbankseite den Wert oben für  
> dieses System: Ein PostgreSQL-Server hat keinen Benutzer root und lauscht auf 5432.  

Standard: `5432`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_pgsql=5432
*/ ?>
```

## DefaultUser_pgsql

Standard: `postgres`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_pgsql=postgres
*/ ?>
```

## DefaultPort_sqlserver

Standard: `1433`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_sqlserver=1433
*/ ?>
```

## DefaultUser_sqlserver

Standard: `sa`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_sqlserver=sa
*/ ?>
```

## DefaultPort_tidb

Standard: `4000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_tidb=4000
*/ ?>
```

## DefaultPort_cockroachdb

Standard: `26257`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_cockroachdb=26257
*/ ?>
```

## DefaultPort_yugabytedb

Standard: `5433`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_yugabytedb=5433
*/ ?>
```

## DefaultUser_yugabytedb

Standard: `yugabyte`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_yugabytedb=yugabyte
*/ ?>
```

## DefaultName_duckdb

> DuckDB is one file in var/storage/duckdb: no server, user or password  

Standard: `exponential.duckdb`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_duckdb=exponential.duckdb
*/ ?>
```

## DefaultServer_duckdb

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_duckdb=
*/ ?>
```

## DefaultUser_duckdb

Standard: leer.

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

Standard: `127.0.0.1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_libsql=127.0.0.1
*/ ?>
```

## DefaultPort_libsql

Standard: `8080`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_libsql=8080
*/ ?>
```

## DefaultUser_libsql

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_libsql=
*/ ?>
```

## DefaultName_libsql

Standard: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_libsql=exponential
*/ ?>
```

## DefaultMode_libsql

Standard: `remote`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultMode_libsql=remote
*/ ?>
```

## DefaultFile_libsql

Standard: `exponential-libsql.db`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultFile_libsql=exponential-libsql.db
*/ ?>
```

## DefaultServer_turso

> Turso: always remote, HTTPS on 443, a database token  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultServer_turso=
*/ ?>
```

## DefaultPort_turso

Standard: `443`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_turso=443
*/ ?>
```

## DefaultUser_turso

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_turso=
*/ ?>
```

## DefaultName_turso

Standard: `exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultName_turso=exponential
*/ ?>
```

## DefaultPort_hana

> SAP HANA: the SQL port of the tenant database (3<instance>41: 39041 for HANA  
> express, 443 for HANA Cloud); the database is the schema the site's tables go in  

Standard: `39041`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_hana=39041
*/ ?>
```

## DefaultUser_hana

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultUser_hana=
*/ ?>
```

## DefaultPort_monetdb

> MonetDB: monetdbd on port 50000, its default user monetdb  

Standard: `50000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DefaultPort_monetdb=50000
*/ ?>
```

## DefaultUser_monetdb

Standard: `monetdb`.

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

Standard: `kernel_schema.sql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
SQLSchema=kernel_schema.sql
*/ ?>
```

## CleanSQLData

Standard: `cleandata.sql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
CleanSQLData=cleandata.sql
*/ ?>
```

## DemoSQLData

Standard: `demodata.sql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseSettings]
DemoSQLData=demodata.sql
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
