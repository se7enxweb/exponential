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

> SAP Adaptive Server Enterprise (DatabaseImplementation=ase, expASEDB): ASE 15.7 and 16.0 through FreeTDS (pdo\_dblib at  
> TDS 5.0) or PDO\_ODBC (FreeTDS's or SAP's ASE ODBC driver). Server, Port (5000), Database, User and Password come from  
> \[DatabaseSettings\]. The server's default character set should be utf8 and its logical page 16 KB (index keys of  
> text). NOT TESTED against an ASE server: see the driver's documentation.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> auto (pdo\_dblib, then pdo\_odbc), pdo\_dblib or pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
Layer=auto
*/ ?>
```

## ODBCDriver

> The ODBC driver of PDO\_ODBC: FreeTDS (TDS\_Version=5.0) or SAP's "Adaptive Server Enterprise"  

Standard: `FreeTDS`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
ODBCDriver=FreeTDS
*/ ?>
```

## ApplicationName

> The program name the server shows (sp\_who)  

Standard: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
ApplicationName=Exponential
*/ ?>
```

## LoginTimeout

> Seconds to wait for the login  

Standard: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
LoginTimeout=15
*/ ?>
```

## LockTimeout

> Milliseconds to wait for a lock (set lock wait, in whole seconds); -1: the server's setting  

Standard: `-1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
LockTimeout=-1
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock (1205)  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[ASESettings]
InListChunkSize=1000
*/ ?>
```

## EmptyStringSpace

> enabled: a value of exactly one space is read as '' (ASE stores an empty string as one space)  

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
