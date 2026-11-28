---
title: site.ini [SQLServerSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [SQLServerSettings] in site.ini: Layer, ODBCDriver, Encrypt, TrustServerCertificate, MultiSubnetFailover, ApplicationIntent, ReplicaApplicationIntent, LoginTimeout ..."
keywords: Einstellung, site.ini, SQLServerSettings, INI, setting, Layer, ODBCDriver, Encrypt, TrustServerCertificate, MultiSubnetFailover, ApplicationIntent, ReplicaApplicationIntent, LoginTimeout, ConnectRetryCount, ConnectionPooling, LockTimeout, LiteralMode, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, ApplicationName, InListChunkSize, DatabaseCollation
type: generated
generated: exp:help:examples
---
# site.ini [SQLServerSettings]

Der Block `[SQLServerSettings]` von `settings/site.ini`, mit 18 Einstellung(en).

> Microsoft SQL Server (DatabaseImplementation=sqlserver, expSQLServerDB): SQL Server 2017, 2019, 2022, 2025 and  
> Azure SQL. Server, Port, User, Password and Database come from \[DatabaseSettings\]; read replicas from its  
> UseSlaveServer settings (an Always On listener with ApplicationIntent=ReadOnly).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> The PHP layer: auto (the first of sqlsrv, pdo\_sqlsrv, pdo\_odbc, pdo\_dblib PHP has), or one of them  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
Layer=auto
*/ ?>
```

## ODBCDriver

> The ODBC driver PDO\_ODBC uses  

Standard: `ODBC Driver 18 for SQL Server`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ODBCDriver=ODBC Driver 18 for SQL Server
*/ ?>
```

## Encrypt

> yes, no, or strict (TDS 8.0, SQL Server 2022 and later). ODBC Driver 18 encrypts by default.  

Standard: `yes`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
Encrypt=yes
*/ ?>
```

## TrustServerCertificate

> enabled only for a server with a self-signed certificate on a network you trust  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
TrustServerCertificate=disabled
*/ ?>
```

## MultiSubnetFailover

> enabled for an Always On listener spanning several subnets (faster failover)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
MultiSubnetFailover=disabled
*/ ?>
```

## ApplicationIntent

Standard: `ReadWrite`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ApplicationIntent=ReadWrite
*/ ?>
```

## ReplicaApplicationIntent

Standard: `ReadOnly`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ReplicaApplicationIntent=ReadOnly
*/ ?>
```

## LoginTimeout

> Seconds to wait for a login  

Standard: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LoginTimeout=15
*/ ?>
```

## ConnectRetryCount

> ODBC's idle connection resiliency; 0: off, the driver opens a lost connection again itself  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ConnectRetryCount=0
*/ ?>
```

## ConnectionPooling

> enabled: sqlsrv and pdo\_sqlsrv keep a closed connection for the next open in the same process. Off by default: a  
> process that forks after closing one (Velocity, cluster scripts) would share one socket between its children.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ConnectionPooling=disabled
*/ ?>
```

## LockTimeout

> Milliseconds a statement waits for a lock before error 1222; -1 waits without end  

Standard: `-1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LockTimeout=-1
*/ ?>
```

## LiteralMode

> bind: string literals of queries and data changes go as NVARCHAR parameters; prefix: as N'' literals  

Standard: `bind`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LiteralMode=bind
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock (1205) or a transient error  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## ApplicationName

> The program name the server shows (sys.dm\_exec\_sessions)  

Standard: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ApplicationName=Exponential
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
InListChunkSize=1000
*/ ?>
```

## DatabaseCollation

> The collation of a database createDatabase() makes, e.g. Latin1\_General\_100\_CI\_AS\_SC\_UTF8; empty: the server's  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DatabaseCollation=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
