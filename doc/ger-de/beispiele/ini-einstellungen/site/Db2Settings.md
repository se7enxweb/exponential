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

> IBM Db2 for Linux, UNIX and Windows 11.5 and 12.1 (DatabaseImplementation=db2, expDb2DB) over pdo\_ibm or ibm\_db2,  
> or PDO\_ODBC with an ODBC driver of 64-bit lengths. Server, Port (50000), User, Password and Database come from  
> \[DatabaseSettings\]; without Server, Database is an alias catalogued in the client. The database must exist with  
> pages of 32 KB and a user temporary tablespace (db2: CREATE DATABASE EXP USING CODESET UTF-8 TERRITORY US  
> PAGESIZE 32 K; CREATE USER TEMPORARY TABLESPACE USERTEMP PAGESIZE 32 K): Db2 creates databases outside a connection.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> auto (pdo\_ibm, else ibm\_db2), pdo\_ibm, ibm\_db2 or pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Layer=auto
*/ ?>
```

## Driver

> The ODBC driver's name for Layer=pdo\_odbc (e.g. IBM DB2 ODBC DRIVER, or the path of libdb2o.so)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Driver=
*/ ?>
```

## Schema

> The schema of the site's tables (SET SCHEMA on every connection); empty: the user's own  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Schema=
*/ ?>
```

## Security

> SSL for an encrypted connection; empty: none  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
Security=
*/ ?>
```

## ConnectionOptions

> More keywords of the connection string (KEY=value;KEY=value)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
ConnectionOptions=
*/ ?>
```

## StatementConcentrator

> enabled: Db2's statement concentrator (StmtConcentrator=WITHLITERALS) compiles statements that differ only in their  
> literals once; the kernel writes its values as literals, and without it every statement is compiled anew  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
StatementConcentrator=enabled
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[Db2Settings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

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
