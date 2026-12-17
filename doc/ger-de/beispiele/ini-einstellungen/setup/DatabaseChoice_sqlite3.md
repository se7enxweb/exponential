---
title: setup.ini [DatabaseChoice_sqlite3]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoice_sqlite3] in setup.ini: Group, Level, Extension, Cluster, Versions, Tested, Covers"
keywords: Einstellung, setup.ini, DatabaseChoice_sqlite3, INI, setting, Group, Level, Extension, Cluster, Versions, Tested, Covers
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoice_sqlite3]

Der Block `[DatabaseChoice_sqlite3]` von `settings/setup.ini`, mit 7 Einstellung(en).

> \[DatabaseChoice\_<type>\], einer je Typ des Assistenten:  
>  Group      eine aus GroupList  
>  Level      default, recommended, ci, supported, service, sameengine oder experimental  
>  Extension  die PHP-Erweiterung(en), die der Treiber verwendet; none, wenn der Treiber  
>             keine PHP-Erweiterung braucht (angezeigt als "none (plain PHP)"); leer oder - zeigt  
>             nichts  
>  Cluster    several (ein DFS-Cluster aus beliebig vielen Webservern), one (ein DFS-  
>             Cluster auf einem Rechner), shared (Webserver teilen sich die Datenbank,  
>             kein DFS-Backend) oder none (ein Webserver)  
>  Versions   die unterstützten Versionen  
>  Tested     die getesteten Versionen (CI oder live gemessen)  
>  Covers     die öffentlichen Namen, für die diese Wahl geprüft ist  
>  SameEngine die Dienste, die dieselbe Engine betreiben, nicht getrennt getestet  
>  Transactions none, wenn die Datenbank keine interaktiven Transaktionen hat  

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Group

Standard: `recommended`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Group=recommended
*/ ?>
```

## Level

Standard: `default`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Level=default
*/ ?>
```

## Extension

Standard: `sqlite3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Extension=sqlite3
*/ ?>
```

## Cluster

Standard: `one`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Cluster=one
*/ ?>
```

## Versions

Standard: `3.33+`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Versions=3.33+
*/ ?>
```

## Tested

Standard: `PHP 8.1-8.5 (driver)`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Tested=PHP 8.1-8.5 (driver)
*/ ?>
```

## Covers

Standard: `SQLite 3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoice_sqlite3]
Covers=SQLite 3
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
