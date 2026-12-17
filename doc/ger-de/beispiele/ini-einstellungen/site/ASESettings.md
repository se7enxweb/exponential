---
title: site.ini [ASESettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ASESettings] in site.ini: Layer, ODBCDriver, ApplicationName, LoginTimeout, LockTimeout, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss ..."
keywords: Einstellung, site.ini, ASESettings, INI, setting, Layer, ODBCDriver, ApplicationName, LoginTimeout, LockTimeout, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize, EmptyStringSpace
type: generated
generated: exp:help:examples
---
# site.ini [ASESettings]

Der Block `[ASESettings]` von `settings/site.ini`, mit 10 Einstellung(en).

> SAP Adaptive Server Enterprise (DatabaseImplementation=ase, expASEDB): ASE 15.7 und 16.0 über FreeTDS (pdo\_dblib mit  
> TDS 5.0) oder PDO\_ODBC (der ASE-ODBC-Treiber von FreeTDS oder SAP). Server, Port (5000), Database, User und Password kommen aus  
> \[DatabaseSettings\]. Der Standardzeichensatz des Servers sollte utf8 sein und seine logische Seite 16 KB (Indexschlüssel aus  
> Text). NICHT GETESTET gegen einen ASE-Server: siehe die Dokumentation des Treibers.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> auto (pdo\_dblib, dann pdo\_odbc), pdo\_dblib oder pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
Layer=auto
*/ ?>
```

## ODBCDriver

> Der ODBC-Treiber von PDO\_ODBC: FreeTDS (TDS\_Version=5.0) oder "Adaptive Server Enterprise" von SAP  

Standard: `FreeTDS`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
ODBCDriver=FreeTDS
*/ ?>
```

## ApplicationName

> Der Programmname, den der Server zeigt (sp\_who)  

Standard: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
ApplicationName=Exponential
*/ ?>
```

## LoginTimeout

> Sekunden, die auf die Anmeldung gewartet wird  

Standard: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
LoginTimeout=15
*/ ?>
```

## LockTimeout

> Millisekunden, die auf eine Sperre gewartet wird (set lock wait, in ganzen Sekunden); -1: die Einstellung des Servers  

Standard: `-1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
LockTimeout=-1
*/ ?>
```

## DeadlockRetries

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Deadlock (1205) erneut gesendet wird  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Millisekunden vor der ersten Wiederholung  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste von generateSQLINStatement()  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
InListChunkSize=1000
*/ ?>
```

## EmptyStringSpace

> enabled: ein Wert aus genau einem Leerzeichen wird als '' gelesen (ASE speichert eine leere Zeichenkette als ein Leerzeichen)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
EmptyStringSpace=enabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
