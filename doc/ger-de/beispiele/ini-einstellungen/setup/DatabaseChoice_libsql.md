---
title: setup.ini [DatabaseChoice_libsql]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_libsql] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers"
keywords: Einstellung, setup.ini, DatabaseChoice_libsql, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_libsql]

Der Block `[DatabaseChoice_libsql]` von `settings/setup.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Group=tested
*/ ?>
```

## Level

Standard: `ci`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Level=ci
*/ ?>
```

## Extension

Standard: `curl`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Extension=curl
*/ ?>
```

## Cluster

Standard: `shared`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Cluster=shared
*/ ?>
```

## Versions

Standard: `sqld 0.22+`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Versions=sqld 0.22+
*/ ?>
```

## Tested

Standard: `sqld 0.24.33`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Tested=sqld 0.24.33
*/ ?>
```

## Covers

Standard: `libSQL server (sqld)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_libsql]
Covers=libSQL server (sqld)
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
