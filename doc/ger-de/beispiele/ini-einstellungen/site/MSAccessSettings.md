---
title: site.ini [MSAccessSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MSAccessSettings] in site.ini: Driver, ExtendedAnsiSQL, ReadOnly, Exclusive, ConnectionString, Layer"
keywords: Einstellung, site.ini, MSAccessSettings, INI, setting, Driver, ExtendedAnsiSQL, ReadOnly, Exclusive, ConnectionString, Layer
type: generated
generated: exp:help:examples
---
# site.ini [MSAccessSettings]

Der Block `[MSAccessSettings]` von `settings/site.ini`, mit 6 Einstellung(en).

> Microsoft Access (DatabaseImplementation=msaccess, expMSAccessDB): Database is the .accdb or .mdb file. Windows with  
> Microsoft's Access Database Engine (x64) reads and writes. On Linux Access files are read by exp:access:import  
> (MDBTools). Not for a site: use it to import data or for a small data table connection on Windows.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Driver

> empty: Microsoft Access Driver (\*.mdb, \*.accdb) on Windows, MDBTools elsewhere  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
Driver=
*/ ?>
```

## ExtendedAnsiSQL

> ANSI-92 mode (DEFAULT and DECIMAL in CREATE TABLE, BAND and BOR); ACE's driver only  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
ExtendedAnsiSQL=enabled
*/ ?>
```

## ReadOnly

> enabled: open the file read only  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
ReadOnly=disabled
*/ ?>
```

## Exclusive

> enabled: no other process may open the file  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
Exclusive=disabled
*/ ?>
```

## ConnectionString

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
ConnectionString=
*/ ?>
```

## Layer

> auto (the odbc extension first: only SQLTables lists Access's tables), odbc or pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
Layer=auto
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
