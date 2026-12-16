---
title: setup.ini [DatabaseChoice_tidb]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_tidb] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine"
keywords: Einstellung, setup.ini, DatabaseChoice_tidb, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_tidb]

Der Block `[DatabaseChoice_tidb]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Level=ci
*/ ?>
```

## Extension

Standard: `mysqli`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Extension=mysqli
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Cluster=several
*/ ?>
```

## Versions

Standard: `6.5+`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Versions=6.5+
*/ ?>
```

## Tested

Standard: `8.5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Tested=8.5
*/ ?>
```

## Covers

Standard: `TiDB`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
Covers=TiDB
*/ ?>
```

## SameEngine

Standard: `TiDB Cloud`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_tidb]
SameEngine=TiDB Cloud
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
