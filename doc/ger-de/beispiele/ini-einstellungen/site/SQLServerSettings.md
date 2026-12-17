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

> Microsoft SQL Server (DatabaseImplementation=sqlserver, expSQLServerDB): SQL Server 2017, 2019, 2022, 2025 und  
> Azure SQL. Server, Port, User, Password und Database kommen aus \[DatabaseSettings\]; Lesereplikate aus seinen  
> UseSlaveServer-Einstellungen (ein Always-On-Listener mit ApplicationIntent=ReadOnly).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Layer

> Die PHP-Schicht: auto (die erste von sqlsrv, pdo\_sqlsrv, pdo\_odbc, pdo\_dblib, die PHP hat) oder eine davon  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
Layer=auto
*/ ?>
```

## ODBCDriver

> Der ODBC-Treiber, den PDO\_ODBC verwendet  

Standard: `ODBC Driver 18 for SQL Server`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ODBCDriver=ODBC Driver 18 for SQL Server
*/ ?>
```

## Encrypt

> yes, no oder strict (TDS 8.0, SQL Server 2022 und neuer). ODBC Driver 18 verschlüsselt standardmäßig.  

Standard: `yes`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
Encrypt=yes
*/ ?>
```

## TrustServerCertificate

> enabled nur für einen Server mit selbstsigniertem Zertifikat in einem Netzwerk, dem Sie vertrauen  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
TrustServerCertificate=disabled
*/ ?>
```

## MultiSubnetFailover

> enabled für einen Always-On-Listener über mehrere Subnetze (schnellerer Failover)  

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

> Sekunden, die auf eine Anmeldung gewartet wird  

Standard: `15`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LoginTimeout=15
*/ ?>
```

## ConnectRetryCount

> Die Idle Connection Resiliency von ODBC; 0: aus, der Treiber öffnet eine verlorene Verbindung selbst erneut  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ConnectRetryCount=0
*/ ?>
```

## ConnectionPooling

> enabled: sqlsrv und pdo\_sqlsrv behalten eine geschlossene Verbindung für das nächste Öffnen im selben Prozess. Standardmäßig aus: Ein  
> Prozess, der nach dem Schließen einer Verbindung forkt (Velocity, Cluster-Skripte), würde einen Socket zwischen seinen Kindern teilen.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ConnectionPooling=disabled
*/ ?>
```

## LockTimeout

> Millisekunden, die eine Anweisung vor dem Fehler 1222 auf eine Sperre wartet; -1 wartet ohne Ende  

Standard: `-1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LockTimeout=-1
*/ ?>
```

## LiteralMode

> bind: String-Literale von Abfragen und Datenänderungen gehen als NVARCHAR-Parameter; prefix: als N''-Literale  

Standard: `bind`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
LiteralMode=bind
*/ ?>
```

## DeadlockRetries

> Wie oft eine einzelne Anweisung außerhalb einer Transaktion nach einem Deadlock (1205) oder einem vorübergehenden Fehler erneut gesendet wird  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Millisekunden vor der ersten Wiederholung (verdoppelt, verdreifacht ... für die nächsten)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet (persistente Velocity-Worker)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## ApplicationName

> Der Programmname, den der Server zeigt (sys.dm\_exec\_sessions)  

Standard: `Exponential`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
ApplicationName=Exponential
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste von generateSQLINStatement()  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[SQLServerSettings]
InListChunkSize=1000
*/ ?>
```

## DatabaseCollation

> Die Kollation einer von createDatabase() angelegten Datenbank, z. B. Latin1\_General\_100\_CI\_AS\_SC\_UTF8; leer: die des Servers  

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
