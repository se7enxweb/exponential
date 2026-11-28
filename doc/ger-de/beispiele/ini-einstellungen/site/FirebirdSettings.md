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

> Firebird 4.0 and 5.0 (DatabaseImplementation=firebird, expFirebirdDB) over pdo\_firebird of PHP 8.4 or later.  
> Server, Port, User, Password and Database come from \[DatabaseSettings\]; Database is an alias of the server's  
> databases.conf or the path of the database file on the server. The database must exist (isql: CREATE DATABASE  
> '...' PAGE\_SIZE 16384 DEFAULT CHARACTER SET UTF8): Firebird creates databases outside a connection.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Role

> The SQL role of the connection; empty: none  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
Role=
*/ ?>
```

## Charset

> The connection character set; UTF8 is the one Exponential's text needs  

Standard: `UTF8`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
Charset=UTF8
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after an update conflict or a deadlock  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[FirebirdSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement() (Firebird 4 takes 1,500)  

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
