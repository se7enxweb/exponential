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

> The PHP extensions of the databases the wizard can install a site on; one is  
> enough. mysqli also gives the databases of the MySQL protocol (TiDB, Vitess,  
> SingleStore, Xpand, Aurora MySQL), pgsql those of the PostgreSQL protocol  
> (CockroachDB, YugabyteDB, Neon, Supabase, Aurora PostgreSQL, AlloyDB, TimescaleDB,  
> Citus), sqlsrv or  
> pdo\_sqlsrv SQL Server, pdo\_firebird Firebird, pdo\_ibm or ibm\_db2 Db2 and  
> Informix, and ffi DuckDB (with ffi.enable=true: preload, PHP's default,  
> allows FFI on the command line only, and libduckdb, see \[DuckDBSettings\]),  
> pdo\_odbc or odbc a site over ODBC (SQL Server, PostgreSQL, MariaDB/MySQL, Db2),  
> and curl libSQL and Turso (expLibSQLDB over HTTP; its embedded file mode needs  
> sqlite3 as well). pdo\_odbc or odbc also give SAP HANA when SAP's HANA ODBC  
> driver (\[HANASettings\] Driver of site.ini, HDBODBC) is in unixODBC's  
> odbcinst.ini. MonetDB needs no extension (expMonetDBDB speaks its protocol in  
> PHP) and is listed last whenever PHP may open a socket.  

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
