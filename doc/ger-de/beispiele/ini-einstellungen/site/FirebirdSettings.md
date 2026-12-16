---
title: site.ini [FirebirdSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [FirebirdSettings] in site.ini: Role, Charset, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize"
keywords: Einstellung, site.ini, FirebirdSettings, INI, setting, Role, Charset, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize
type: generated
generated: exp:help:examples
---
# site.ini [FirebirdSettings]

Der Block `[FirebirdSettings]` von `settings/site.ini`, mit 6 Einstellung(en).

> Firebird 4.0 und 5.0 (DatabaseImplementation=firebird, expFirebirdDB) über pdo\_firebird von PHP 8.4 oder neuer.  
> Server, Port, User, Password und Database kommen aus \[DatabaseSettings\]; Database ist ein Alias aus der databases.conf  
> des Servers oder der Pfad der Datenbankdatei auf dem Server. Die Datenbank muss existieren (isql: CREATE DATABASE  
> '...' PAGE\_SIZE 16384 DEFAULT CHARACTER SET UTF8): Firebird legt Datenbanken außerhalb einer Verbindung an.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Role

> Die SQL-Rolle der Verbindung; leer: keine  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
Role=
*/ ?>
```

## Charset

> Der Zeichensatz der Verbindung; UTF8 ist der, den der Text von Exponential braucht  

Standard: `UTF8`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
Charset=UTF8
*/ ?>
```

## DeadlockRetries

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Update-Konflikt oder einem Deadlock erneut gesendet wird  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Millisekunden vor der ersten Wiederholung (verdoppelt, verdreifacht ... für die nächsten)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet (persistente Velocity-Worker)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste von generateSQLINStatement() (Firebird 4 nimmt 1,500)  

Standard: `1500`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
InListChunkSize=1500
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
