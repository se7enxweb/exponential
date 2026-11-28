---
title: site.ini [SQLServerSettings]
audience: developer, admin
category: examples
summary: "The settings of [SQLServerSettings] in site.ini: Layer, ODBCDriver, Encrypt, TrustServerCertificate, MultiSubnetFailover, ApplicationIntent, ReplicaApplicationIntent, LoginTimeout ..."
keywords: site.ini, SQLServerSettings, INI, setting, Layer, ODBCDriver, Encrypt, TrustServerCertificate, MultiSubnetFailover, ApplicationIntent, ReplicaApplicationIntent, LoginTimeout, ConnectRetryCount, ConnectionPooling, LockTimeout, LiteralMode, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, ApplicationName, InListChunkSize, DatabaseCollation
type: generated
generated: exp:help:examples
---
# site.ini [SQLServerSettings]

The block `[SQLServerSettings]` of `settings/site.ini`, with 18 setting(s).

> Microsoft SQL Server (DatabaseImplementation=sqlserver, expSQLServerDB): SQL Server 2017, 2019, 2022, 2025 and  
> Azure SQL. Server, Port, User, Password and Database come from \[DatabaseSettings\]; read replicas from its  
> UseSlaveServer settings (an Always On listener with ApplicationIntent=ReadOnly).  

Never edit `settings/site.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/site.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in an extension (read when the extension is active).

## Layer

> The PHP layer: auto (the first of sqlsrv, pdo\_sqlsrv, pdo\_odbc, pdo\_dblib PHP has), or one of them  

Default: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
Layer=auto
*/ ?>
```

## ODBCDriver

> The ODBC driver PDO\_ODBC uses  

Default: `ODBC Driver 18 for SQL Server`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ODBCDriver=ODBC Driver 18 for SQL Server
*/ ?>
```

## Encrypt

> yes, no, or strict (TDS 8.0, SQL Server 2022 and later). ODBC Driver 18 encrypts by default.  

Default: `yes`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
Encrypt=yes
*/ ?>
```

## TrustServerCertificate

> enabled only for a server with a self-signed certificate on a network you trust  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
TrustServerCertificate=disabled
*/ ?>
```

## MultiSubnetFailover

> enabled for an Always On listener spanning several subnets (faster failover)  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
MultiSubnetFailover=disabled
*/ ?>
```

## ApplicationIntent

Default: `ReadWrite`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ApplicationIntent=ReadWrite
*/ ?>
```

## ReplicaApplicationIntent

Default: `ReadOnly`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ReplicaApplicationIntent=ReadOnly
*/ ?>
```

## LoginTimeout

> Seconds to wait for a login  

Default: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LoginTimeout=15
*/ ?>
```

## ConnectRetryCount

> ODBC's idle connection resiliency; 0: off, the driver opens a lost connection again itself  

Default: `0`.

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

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ConnectionPooling=disabled
*/ ?>
```

## LockTimeout

> Milliseconds a statement waits for a lock before error 1222; -1 waits without end  

Default: `-1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LockTimeout=-1
*/ ?>
```

## LiteralMode

> bind: string literals of queries and data changes go as NVARCHAR parameters; prefix: as N'' literals  

Default: `bind`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LiteralMode=bind
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock (1205) or a transient error  

Default: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Default: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## ApplicationName

> The program name the server shows (sys.dm\_exec\_sessions)  

Default: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ApplicationName=Exponential
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

Default: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
InListChunkSize=1000
*/ ?>
```

## DatabaseCollation

> The collation of a database createDatabase() makes, e.g. Latin1\_General\_100\_CI\_AS\_SC\_UTF8; empty: the server's  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DatabaseCollation=
*/ ?>
```

## Related

- [All blocks of site.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/site.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
