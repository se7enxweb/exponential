---
title: setup.ini [DatabaseChoice_pgsql]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_pgsql] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine"
keywords: Einstellung, setup.ini, DatabaseChoice_pgsql, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_pgsql]

Der Block `[DatabaseChoice_pgsql]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `recommended`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Group=recommended
*/ ?>
```

## Level

Standard: `recommended`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Level=recommended
*/ ?>
```

## Extension

Standard: `pgsql`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Extension=pgsql
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Cluster=several
*/ ?>
```

## Versions

Standard: `13-19`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Versions=13-19
*/ ?>
```

## Tested

Standard: `13, 15, 18, 19 (site); 13-19 (DFS)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Tested=13, 15, 18, 19 (site); 13-19 (DFS)
*/ ?>
```

## Covers

Standard: `PostgreSQL, AlloyDB Omni, TimescaleDB, Citus`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
Covers=PostgreSQL, AlloyDB Omni, TimescaleDB, Citus
*/ ?>
```

## SameEngine

Standard: `Azure Cosmos DB for PostgreSQL, Amazon RDS for PostgreSQL, Azure Database for PostgreSQL, Google Cloud SQL for PostgreSQL`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_pgsql]
SameEngine=Azure Cosmos DB for PostgreSQL, Amazon RDS for PostgreSQL, Azure Database for PostgreSQL, Google Cloud SQL for PostgreSQL
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
