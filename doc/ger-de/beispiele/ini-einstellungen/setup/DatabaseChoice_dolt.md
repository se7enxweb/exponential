---
title: setup.ini [DatabaseChoice_dolt]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_dolt] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine"
keywords: Einstellung, setup.ini, DatabaseChoice_dolt, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_dolt]

Der Block `[DatabaseChoice_dolt]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Level=ci
*/ ?>
```

## Extension

Standard: `mysqli`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Extension=mysqli
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Cluster=several
*/ ?>
```

## Versions

Standard: `Dolt (MySQL 8.0 protocol)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Versions=Dolt (MySQL 8.0 protocol)
*/ ?>
```

## Tested

Standard: `Dolt 2.7`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Tested=Dolt 2.7
*/ ?>
```

## Covers

Standard: `Dolt`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
Covers=Dolt
*/ ?>
```

## SameEngine

Standard: `DoltHub hosted Dolt`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_dolt]
SameEngine=DoltHub hosted Dolt
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
