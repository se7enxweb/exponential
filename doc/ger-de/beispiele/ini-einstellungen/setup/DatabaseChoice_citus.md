---
title: setup.ini [DatabaseChoice_citus]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_citus] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine"
keywords: Einstellung, setup.ini, DatabaseChoice_citus, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_citus]

Der Block `[DatabaseChoice_citus]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Level=ci
*/ ?>
```

## Extension

Standard: `pgsql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Extension=pgsql
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Cluster=several
*/ ?>
```

## Versions

Standard: `Citus (PostgreSQL 13+)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Versions=Citus (PostgreSQL 13+)
*/ ?>
```

## Tested

Standard: `Citus coordinator`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Tested=Citus coordinator
*/ ?>
```

## Covers

Standard: `Citus`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
Covers=Citus
*/ ?>
```

## SameEngine

Standard: `Azure Cosmos DB for PostgreSQL`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_citus]
SameEngine=Azure Cosmos DB for PostgreSQL
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
