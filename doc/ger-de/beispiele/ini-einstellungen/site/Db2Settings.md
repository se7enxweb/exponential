---
title: site.ini [Db2Settings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [Db2Settings] in site.ini: Layer, Driver, Schema, Security, ConnectionOptions, StatementConcentrator, DeadlockRetries, DeadlockRetryWait ..."
keywords: Einstellung, site.ini, Db2Settings, INI, setting, Layer, Driver, Schema, Security, ConnectionOptions, StatementConcentrator, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize
type: generated
generated: exp:help:examples
---
# site.ini [Db2Settings]

Der Block `[Db2Settings]` von `settings/site.ini`, mit 10 Einstellung(en).

> IBM Db2 für Linux, UNIX und Windows 11.5 und 12.1 (DatabaseImplementation=db2, expDb2DB) über pdo\_ibm oder ibm\_db2  
> oder PDO\_ODBC mit einem ODBC-Treiber mit 64-Bit-Längen. Server, Port (50000), User, Password und Database kommen aus  
> \[DatabaseSettings\]; ohne Server ist Database ein im Client katalogisierter Alias. Die Datenbank muss existieren, mit  
> Seiten von 32 KB und einem temporären Benutzer-Tablespace (db2: CREATE DATABASE EXP USING CODESET UTF-8 TERRITORY US  
> PAGESIZE 32 K; CREATE USER TEMPORARY TABLESPACE USERTEMP PAGESIZE 32 K): Db2 legt Datenbanken außerhalb einer Verbindung an.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> auto (pdo\_ibm, sonst ibm\_db2), pdo\_ibm, ibm\_db2 oder pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Layer=auto
*/ ?>
```

## Driver

> Der Name des ODBC-Treibers für Layer=pdo\_odbc (z. B. IBM DB2 ODBC DRIVER oder der Pfad von libdb2o.so)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Driver=
*/ ?>
```

## Schema

> Das Schema der Tabellen der Website (SET SCHEMA bei jeder Verbindung); leer: das eigene des Benutzers  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Schema=
*/ ?>
```

## Security

> SSL für eine verschlüsselte Verbindung; leer: keine  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Security=
*/ ?>
```

## ConnectionOptions

> Weitere Schlüsselwörter des Verbindungsstrings (KEY=value;KEY=value)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
ConnectionOptions=
*/ ?>
```

## StatementConcentrator

> enabled: Der Statement Concentrator von Db2 (StmtConcentrator=WITHLITERALS) kompiliert Anweisungen, die sich nur in ihren  
> Literalen unterscheiden, einmal; der Kernel schreibt seine Werte als Literale, und ohne ihn wird jede Anweisung neu kompiliert  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
StatementConcentrator=enabled
*/ ?>
```

## DeadlockRetries

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Deadlock erneut gesendet wird  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Millisekunden vor der ersten Wiederholung (verdoppelt, verdreifacht ... für die nächsten)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet (persistente Velocity-Worker)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste von generateSQLINStatement()  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
InListChunkSize=1000
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
