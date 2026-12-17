---
title: setup.ini [DatabaseChoice_oci8]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_oci8] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine"
keywords: Einstellung, setup.ini, DatabaseChoice_oci8, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers, SameEngine
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_oci8]

Der Block `[DatabaseChoice_oci8]` von `settings/setup.ini`, mit 8 Einstellung(en).

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `tested`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Group=tested
*/ ?>
```

## Level

Standard: `supported`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Level=supported
*/ ?>
```

## Extension

Standard: `oci8 (ezoracle)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Extension=oci8 (ezoracle)
*/ ?>
```

## Cluster

Standard: `several`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Cluster=several
*/ ?>
```

## Versions

Standard: `19c+`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Versions=19c+
*/ ?>
```

## Tested

Standard: `Oracle Free 23 (DFS)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Tested=Oracle Free 23 (DFS)
*/ ?>
```

## Covers

Standard: `Oracle Database`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
Covers=Oracle Database
*/ ?>
```

## SameEngine

Standard: `Oracle Autonomous Database`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_oci8]
SameEngine=Oracle Autonomous Database
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
