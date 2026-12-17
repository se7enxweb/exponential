---
title: site.ini [InformixSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [InformixSettings] in site.ini: Layer, Driver, Security, ConnectionOptions, StatementConcentrator, LockWait, DeadlockRetries, DeadlockRetryWait ..."
keywords: Einstellung, site.ini, InformixSettings, INI, setting, Layer, Driver, Security, ConnectionOptions, StatementConcentrator, LockWait, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize
type: generated
generated: exp:help:examples
---
# site.ini [InformixSettings]

Der Block `[InformixSettings]` von `settings/site.ini`, mit 10 Einstellung(en).

> IBM Informix 14.10 und 15 (DatabaseImplementation=informix, expInformixDB) über ibm\_db2 durch den DRDA-Listener  
> des Servers (drsoctcp, Port 9089 im Container von IBM); pdo\_ibm kann die CLOBs von Informix nicht lesen. Server, Port, User,  
> Password und Database kommen aus \[DatabaseSettings\]. Die Datenbank muss existieren, mit Logging und einer UTF-8-Locale, in einem  
> Dbspace mit Seiten von 16 KB, und der Server braucht einen Standard-Sbspace (SBSPACENAME) für die CLOBs der langen Texte  
> (DB\_LOCALE=en\_us.utf8 dbaccess: CREATE DATABASE exp IN <dbspace of 16 KB pages> WITH LOG).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> auto (ibm\_db2, sonst pdo\_ibm), ibm\_db2, pdo\_ibm oder pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
Layer=auto
*/ ?>
```

## Driver

> Der Name des ODBC-Treibers für Layer=pdo\_odbc  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
Driver=
*/ ?>
```

## Security

> SSL für eine verschlüsselte Verbindung; leer: keine  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
Security=
*/ ?>
```

## ConnectionOptions

> Weitere Schlüsselwörter des Verbindungsstrings (KEY=value;KEY=value)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
ConnectionOptions=
*/ ?>
```

## StatementConcentrator

> enabled: nach dem Statement Concentrator fragen (StmtConcentrator=WITHLITERALS); Informix gewinnt wenig dadurch  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
StatementConcentrator=disabled
*/ ?>
```

## LockWait

> Sekunden, die eine Anweisung auf eine Sperre wartet (SET LOCK MODE TO WAIT; Informix wartet standardmäßig gar nicht)  

Standard: `30`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
LockWait=30
*/ ?>
```

## DeadlockRetries

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Deadlock erneut gesendet wird  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Millisekunden vor der ersten Wiederholung (verdoppelt, verdreifacht ... für die nächsten)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet (persistente Velocity-Worker)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste von generateSQLINStatement()  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
InListChunkSize=1000
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
