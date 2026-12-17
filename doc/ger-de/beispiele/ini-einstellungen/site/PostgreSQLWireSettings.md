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

> Datenbanken des PostgreSQL-Wire-Protokolls (expPostgreSQLWireDB): DatabaseImplementation=cockroachdb, yugabytedb,  
> spanner, neon, supabase oder aurorapostgresql. Server, Port, User, Password und Database kommen aus \[DatabaseSettings\]. Jede  
> Datenbank hat ein Profil mit Standardwerten (expPostgreSQLWireProfile); eine leer gelassene Einstellung behält den Wert des Profils.  
> Anleitung: doc/eng-us/features/6.0/postgresql-wire-databases.md  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## SSLMode

> disable, allow, prefer, require, verify-ca oder verify-full; leer: das des Profils (require für Neon, Supabase, Aurora)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
SSLMode=
*/ ?>
```

## SSLRootCert

> Die CA-Datei für verify-ca und verify-full (Aurora: das globale RDS-Bundle)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
SSLRootCert=
*/ ?>
```

## ConnectTimeout

> Sekunden, die libpq auf einen Verbindungsversuch wartet  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ConnectTimeout=
*/ ?>
```

## ConnectAttempts

> Verbindungsversuche (eine aufwachende Neon-Compute, ein Aurora-Failover) und die Wartezeit vor dem zweiten (ms, verdoppelt)  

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

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Serialisierungsfehler (40001) oder einem  
> Deadlock (40P01) erneut gesendet wird, und die Wartezeit vor der ersten Wiederholung (ms, jedes Mal länger)  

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

> enabled: Eine Anweisung außerhalb einer Transaktion, deren Verbindung verloren ging, läuft erneut auf einer neuen Verbindung  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## Pooler

> auto (aus Host und Port: der -pooler-Host von Neon, der Port 6543 von Supabase), none, session oder transaction.  
> Hinter einem Pooler im Transaktionsmodus wird keine Sitzungsanweisung gesendet, und INSERTs nennen ihre neue ID (RETURNING).  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Pooler=auto
*/ ?>
```

## Isolation

> default (die des Profils: READ COMMITTED bei CockroachDB), read committed, repeatable read oder serializable  

Standard: `default`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Isolation=default
*/ ?>
```

## ApplicationName

> Der Programmname, den der Server zeigt (pg\_stat\_activity)  

Standard: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
ApplicationName=Exponential
*/ ?>
```

## Endpoint

> Neon: die Endpunkt-ID, für einen Client, dessen libpq kein SNI sendet (options=endpoint=<id>)  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Endpoint=
*/ ?>
```

## Options

> Weitere Startoptionen von libpq (-c name=value ...); hinter einem Transaktions-Pooler nicht gesendet  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[PostgreSQLWireSettings]
Options=
*/ ?>
```

## SessionStatements

> Weitere Anweisungen, die nach jedem Verbindungsaufbau gesendet werden  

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
