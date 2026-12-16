---
title: setup.ini [DatabaseChoice_mysqli]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_mysqli] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine"
keywords: Einstellung, setup.ini, DatabaseChoice_mysqli, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_mysqli]

Der Block `[DatabaseChoice_mysqli]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Level=ci
*/ ?>
```

## Extension

Standard: `mysqli`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Extension=mysqli
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Cluster=several
*/ ?>
```

## Versions

Standard: `MariaDB, MySQL 8.0+`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Versions=MariaDB, MySQL 8.0+
*/ ?>
```

## Tested

Standard: `MySQL 8.0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Tested=MySQL 8.0
*/ ?>
```

## Covers

Standard: `MariaDB, MySQL, Percona Server`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
Covers=MariaDB, MySQL, Percona Server
*/ ?>
```

## SameEngine

Standard: `Amazon RDS for MySQL and MariaDB, Azure Database for MySQL, Google Cloud SQL for MySQL, Galera Cluster, Percona XtraDB Cluster`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_mysqli]
SameEngine=Amazon RDS for MySQL and MariaDB, Azure Database for MySQL, Google Cloud SQL for MySQL, Galera Cluster, Percona XtraDB Cluster
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
