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

> Microsoft Access (DatabaseImplementation=msaccess, expMSAccessDB): Database ist die .accdb- oder .mdb-Datei. Windows mit  
> der Access Database Engine (x64) von Microsoft liest und schreibt. Unter Linux werden Access-Dateien von exp:access:import gelesen  
> (MDBTools). Nicht für eine Website: Verwenden Sie es, um Daten zu importieren, oder für eine kleine Datentabellen-Verbindung unter Windows.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Driver

> leer: Microsoft Access Driver (\*.mdb, \*.accdb) unter Windows, sonst MDBTools  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
Driver=
*/ ?>
```

## ExtendedAnsiSQL

> ANSI-92-Modus (DEFAULT und DECIMAL in CREATE TABLE, BAND und BOR); nur der Treiber von ACE  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
ExtendedAnsiSQL=enabled
*/ ?>
```

## ReadOnly

> enabled: die Datei schreibgeschützt öffnen  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MSAccessSettings]
ReadOnly=disabled
*/ ?>
```

## Exclusive

> enabled: kein anderer Prozess darf die Datei öffnen  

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

> auto (zuerst die odbc-Erweiterung: nur SQLTables listet die Tabellen von Access), odbc oder pdo\_odbc  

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
