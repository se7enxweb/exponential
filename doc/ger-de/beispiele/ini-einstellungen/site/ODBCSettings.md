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

> Jede Datenbank über ODBC (DatabaseImplementation=odbc, expODBCDB): Server, Port, User, Password und Database kommen  
> aus \[DatabaseSettings\]; das SQL, das der Treiber selbst schreibt, folgt dem Dialekt. Gedacht für Datentabellen-Verbindungen  
> und Engines ohne eigenen Treiber; eine Website läuft auf den nativen Treibern.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Dialect

> sqlserver, postgresql, mysql (MySQL und MariaDB), sqlite, oracle, msaccess oder generic  

Standard: `generic`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
Dialect=generic
*/ ?>
```

## Driver

> Der Name des ODBC-Treibers (odbcinst.ini unter Linux, der ODBC-Administrator unter Windows); leer: der übliche des Dialekts  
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

> Ein Datenquellenname aus odbc.ini statt Driver und der Servereinstellungen  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
DataSourceName=
*/ ?>
```

## ConnectionString

> Weitere keyword=value-Paare, durch ; getrennt, z. B. Encrypt=yes;TrustServerCertificate=yes  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ODBCSettings]
ConnectionString=
*/ ?>
```

## Layer

> auto (zuerst PDO\_ODBC), pdo\_odbc oder odbc (die odbc-Erweiterung von PHP)  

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
