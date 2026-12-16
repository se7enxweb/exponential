---
title: setup.ini [DatabaseChoice_cosmosdbvcore]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_cosmosdbvcore] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers"
keywords: Einstellung, setup.ini, DatabaseChoice_cosmosdbvcore, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_cosmosdbvcore]

Der Block `[DatabaseChoice_cosmosdbvcore]` von `settings/setup.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `compatible`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Group=compatible
*/ ?>
```

## Level

Standard: `service`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Level=service
*/ ?>
```

## Extension

Standard: `mongodb, mongodb/mongodb`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Extension=mongodb, mongodb/mongodb
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Cluster=several
*/ ?>
```

## Versions

Standard: `vCore`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Versions=vCore
*/ ?>
```

## Tested

Standard: `-`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Tested=-
*/ ?>
```

## Covers

Standard: `Azure Cosmos DB for MongoDB vCore`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_cosmosdbvcore]
Covers=Azure Cosmos DB for MongoDB vCore
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
