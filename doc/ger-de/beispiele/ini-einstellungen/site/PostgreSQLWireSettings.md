---
title: site.ini [PostgreSQLWireSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [PostgreSQLWireSettings] in site.ini: SSLMode, SSLRootCert, ConnectTimeout, ConnectAttempts, ConnectWait, SerializationRetries, RetryWait, ReconnectOnLoss ..."
keywords: Einstellung, site.ini, PostgreSQLWireSettings, INI, setting, SSLMode, SSLRootCert, ConnectTimeout, ConnectAttempts, ConnectWait, SerializationRetries, RetryWait, ReconnectOnLoss, Pooler, Isolation, ApplicationName, Endpoint, Options, SessionStatements
type: generated
generated: exp:help:examples
---
# site.ini [PostgreSQLWireSettings]

Der Block `[PostgreSQLWireSettings]` von `settings/site.ini`, mit 14 Einstellung(en).

> Databases of the PostgreSQL wire protocol (expPostgreSQLWireDB): DatabaseImplementation=cockroachdb, yugabytedb,  
> spanner, neon, supabase or aurorapostgresql. Server, Port, User, Password and Database come from \[DatabaseSettings\]. Each  
> database has a profile of defaults (expPostgreSQLWireProfile); a setting left empty keeps the profile's value.  
> Guide: doc/eng-us/features/6.0/postgresql-wire-databases.md  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## SSLMode

> disable, allow, prefer, require, verify-ca or verify-full; empty: the profile's (require for Neon, Supabase, Aurora)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
SSLMode=
*/ ?>
```

## SSLRootCert

> The CA file for verify-ca and verify-full (Aurora: the RDS global bundle)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
SSLRootCert=
*/ ?>
```

## ConnectTimeout

> Seconds libpq waits for one connection attempt  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ConnectTimeout=
*/ ?>
```

## ConnectAttempts

> Attempts to connect (a Neon compute waking up, an Aurora failover) and the wait before the second (ms, doubled)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ConnectAttempts=
*/ ?>
```

## ConnectWait

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ConnectWait=
*/ ?>
```

## SerializationRetries

> How often a single statement outside a transaction is sent again after a serialization failure (40001) or a  
> deadlock (40P01), and the wait before the first retry (ms, longer each time)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
SerializationRetries=
*/ ?>
```

## RetryWait

Standard: `20`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
RetryWait=20
*/ ?>
```

## ReconnectOnLoss

> enabled: a statement outside a transaction whose connection was lost runs again on a new connection  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## Pooler

> auto (from the host and port: Neon's -pooler host, Supabase's port 6543), none, session or transaction.  
> Behind a pooler in transaction mode no session statement is sent and INSERTs name their new id (RETURNING).  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Pooler=auto
*/ ?>
```

## Isolation

> default (the profile's: READ COMMITTED on CockroachDB), read committed, repeatable read or serializable  

Standard: `default`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Isolation=default
*/ ?>
```

## ApplicationName

> The program name the server shows (pg\_stat\_activity)  

Standard: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ApplicationName=Exponential
*/ ?>
```

## Endpoint

> Neon: the endpoint id, for a client whose libpq sends no SNI (options=endpoint=<id>)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Endpoint=
*/ ?>
```

## Options

> More libpq startup options (-c name=value ...); not sent behind a transaction pooler  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Options=
*/ ?>
```

## SessionStatements

> More statements sent after every connect  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
# ein leeres "SessionStatements[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SessionStatements[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
