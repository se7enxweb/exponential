---
title: setup.ini [DatabaseChoice_rqlite]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_rqlite] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, Transactions"
keywords: Einstellung, setup.ini, DatabaseChoice_rqlite, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, Transactions
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_rqlite]

Der Block `[DatabaseChoice_rqlite]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Level=ci
*/ ?>
```

## Extension

Standard: `curl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Extension=curl
*/ ?>
```

## Cluster

Standard: `shared`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Cluster=shared
*/ ?>
```

## Versions

Standard: `8.43`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Versions=8.43
*/ ?>
```

## Tested

Standard: `8.43.0, 3 nodes: installed through a follower, front page, admin, create and publish read back on another node (12/12); live tests 7/7`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Tested=8.43.0, 3 nodes: installed through a follower, front page, admin, create and publish read back on another node (12/12); live tests 7/7
*/ ?>
```

## Covers

Standard: `rqlite`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Covers=rqlite
*/ ?>
```

## Transactions

Standard: `none`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_rqlite]
Transactions=none
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
