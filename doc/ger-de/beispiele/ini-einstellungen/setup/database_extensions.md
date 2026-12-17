---
title: setup.ini [database_extensions]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [database_extensions] in setup.ini: Extensions, Require"
keywords: Einstellung, setup.ini, database_extensions, INI, setting, Extensions, Require
type: generated
generated: exp:help:examples
---
# setup.ini [database_extensions]

Der Block `[database_extensions]` von `settings/setup.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Extensions

> Die PHP-Erweiterungen der Datenbanken, auf denen der Assistent eine Website installieren kann; eine  
> genügt. mysqli ergibt auch die Datenbanken des MySQL-Protokolls (TiDB, Vitess,  
> SingleStore, Xpand, Aurora MySQL), pgsql die des PostgreSQL-Protokolls  
> (CockroachDB, YugabyteDB, Neon, Supabase, Aurora PostgreSQL, AlloyDB, TimescaleDB,  
> Citus), sqlsrv oder  
> pdo\_sqlsrv SQL Server, pdo\_firebird Firebird, pdo\_ibm oder ibm\_db2 Db2 und  
> Informix und ffi DuckDB (mit ffi.enable=true: preload, der Standard von PHP,  
> erlaubt FFI nur auf der Befehlszeile, und libduckdb, siehe \[DuckDBSettings\]),  
> pdo\_odbc oder odbc eine Website über ODBC (SQL Server, PostgreSQL, MariaDB/MySQL, Db2)  
> und curl libSQL und Turso (expLibSQLDB über HTTP; sein eingebetteter Dateimodus braucht  
> zusätzlich sqlite3). pdo\_odbc oder odbc ergeben auch SAP HANA, wenn der HANA-ODBC-Treiber  
> von SAP (\[HANASettings\] Driver aus site.ini, HDBODBC) in der odbcinst.ini von unixODBC  
> steht. MonetDB braucht keine Erweiterung (expMonetDBDB spricht sein Protokoll in  
> PHP) und wird zuletzt aufgeführt, sofern PHP einen Socket öffnen darf.  

Standard: `sqlite3;mysqli;pgsql;mongodb;oci8;sqlsrv;pdo_sqlsrv;pdo_firebird;pdo_ibm;ibm_db2;ffi;pdo_odbc;odbc;curl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[database_extensions]
Extensions=sqlite3;mysqli;pgsql;mongodb;oci8;sqlsrv;pdo_sqlsrv;pdo_firebird;pdo_ibm;ibm_db2;ffi;pdo_odbc;odbc;curl
*/ ?>
```

## Require

Standard: `one`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[database_extensions]
Require=one
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
