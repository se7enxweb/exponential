---
title: site.ini [ODBCSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ODBCSettings] in site.ini: Dialect, Driver, DataSourceName, ConnectionString, Layer"
keywords: Einstellung, site.ini, ODBCSettings, INI, setting, Dialect, Driver, DataSourceName, ConnectionString, Layer
type: generated
generated: exp:help:examples
---
# site.ini [ODBCSettings]

Der Block `[ODBCSettings]` von `settings/site.ini`, mit 5 Einstellung(en).

> Any database through ODBC (DatabaseImplementation=odbc, expODBCDB): Server, Port, User, Password and Database come  
> from \[DatabaseSettings\]; the SQL the driver writes itself follows the dialect. Meant for data table connections  
> and engines without a driver of their own; a site runs on the native drivers.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Dialect

> sqlserver, postgresql, mysql (MySQL and MariaDB), sqlite, oracle, msaccess or generic  

Standard: `generic`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
Dialect=generic
*/ ?>
```

## Driver

> The ODBC driver's name (odbcinst.ini on Linux, the ODBC administrator on Windows); empty: the dialect's usual one  
> (ODBC Driver 18 for SQL Server, PostgreSQL Unicode, MariaDB Unicode, SQLite3 ...)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
Driver=
*/ ?>
```

## DataSourceName

> A data source name of odbc.ini instead of Driver and the server settings  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
DataSourceName=
*/ ?>
```

## ConnectionString

> More keyword=value pairs, ; separated, e.g. Encrypt=yes;TrustServerCertificate=yes  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
ConnectionString=
*/ ?>
```

## Layer

> auto (PDO\_ODBC first), pdo\_odbc, or odbc (PHP's odbc extension)  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
Layer=auto
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
