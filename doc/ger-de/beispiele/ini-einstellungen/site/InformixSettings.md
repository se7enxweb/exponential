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

> IBM Informix 14.10 and 15 (DatabaseImplementation=informix, expInformixDB) over ibm\_db2 through the server's DRDA  
> listener (drsoctcp, port 9089 in IBM's container); pdo\_ibm cannot read Informix's CLOBs. Server, Port, User,  
> Password and Database come from \[DatabaseSettings\]. The database must exist, with logging and a UTF-8 locale, in a  
> dbspace of 16 KB pages, and the server needs a default sbspace (SBSPACENAME) for the CLOBs of the long texts  
> (DB\_LOCALE=en\_us.utf8 dbaccess: CREATE DATABASE exp IN <dbspace of 16 KB pages> WITH LOG).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> auto (ibm\_db2, else pdo\_ibm), ibm\_db2, pdo\_ibm or pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
Layer=auto
*/ ?>
```

## Driver

> The ODBC driver's name for Layer=pdo\_odbc  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
Driver=
*/ ?>
```

## Security

> SSL for an encrypted connection; empty: none  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
Security=
*/ ?>
```

## ConnectionOptions

> More keywords of the connection string (KEY=value;KEY=value)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
ConnectionOptions=
*/ ?>
```

## StatementConcentrator

> enabled: ask for the statement concentrator (StmtConcentrator=WITHLITERALS); Informix gains little from it  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
StatementConcentrator=disabled
*/ ?>
```

## LockWait

> Seconds a statement waits for a lock (SET LOCK MODE TO WAIT; Informix does not wait at all by default)  

Standard: `30`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
LockWait=30
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[InformixSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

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
