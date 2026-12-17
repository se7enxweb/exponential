---
title: setup.ini [DatabaseChoice_odbc_sqlserver]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_odbc_sqlserver] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers"
keywords: Einstellung, setup.ini, DatabaseChoice_odbc_sqlserver, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_odbc_sqlserver]

Der Block `[DatabaseChoice_odbc_sqlserver]` von `settings/setup.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Level=ci
*/ ?>
```

## Extension

Standard: `pdo_odbc, odbc`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Extension=pdo_odbc, odbc
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Cluster=several
*/ ?>
```

## Versions

Standard: `2017-2025, Azure SQL`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Versions=2017-2025, Azure SQL
*/ ?>
```

## Tested

Standard: `SQL Server 2022 (ODBC); LocalDB`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Tested=SQL Server 2022 (ODBC); LocalDB
*/ ?>
```

## Covers

Standard: `Microsoft SQL Server, Azure SQL (ODBC Driver 18)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_odbc_sqlserver]
Covers=Microsoft SQL Server, Azure SQL (ODBC Driver 18)
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
