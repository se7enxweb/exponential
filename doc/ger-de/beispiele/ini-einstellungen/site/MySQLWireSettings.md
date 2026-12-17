---
title: site.ini [MySQLWireSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MySQLWireSettings] in site.ini: Profile, VerifyServer, IsolationLevel, TableLocks, NamedLockTimeout, TiDBAutoIdCache, SSL, SSLCA ..."
keywords: Einstellung, site.ini, MySQLWireSettings, INI, setting, Profile, VerifyServer, IsolationLevel, TableLocks, NamedLockTimeout, TiDBAutoIdCache, SSL, SSLCA, SSLCert, SSLKey, FailoverCheck, FailoverRetries, FailoverWait
type: generated
generated: exp:help:examples
---
# site.ini [MySQLWireSettings]

Der Block `[MySQLWireSettings]` von `settings/site.ini`, mit 13 Einstellung(en).

> Datenbanken, die das MySQL-Protokoll sprechen (expMySQLWireDB, doc/eng-us/features/6.0/mysql-wire-databases.md):  
> DatabaseImplementation=tidb (expTiDBDB), vitess oder planetscale (expVitessDB), singlestore (expSingleStoreDB),  
> xpand (expXpandDB), aurora (expAuroraMySQLDB), percona (expPerconaDB), pxc (expPerconaXtraDBClusterDB),  
> dolt (expDoltDB), oceanbase (expOceanBaseDB); für Datentabellen starrocks (expStarRocksDB), doris (expDorisDB),  
> manticore (expManticoreDB). Server, Port, User, Password und Database kommen aus  
> \[DatabaseSettings\]; jeder Treiber ist der MySQL-Treiber mit dem Profil seiner Datenbank.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Profile

> leer: das eigene Profil des Treibers; tidb, vitess, singlestore, xpand, aurora, percona, pxc, dolt, oceanbase, starrocks,  
> doris, manticore, mysql oder mariadb  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
Profile=
*/ ?>
```

## VerifyServer

> warning: Jede Verbindung fragt den Server, was er ist, und warnt, wenn er nicht die Datenbank des Profils ist  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
VerifyServer=disabled
*/ ?>
```

## IsolationLevel

> READ COMMITTED, REPEATABLE READ ..., wie die Datenbank es führt (TiDB: diese beiden; SingleStore: nur READ COMMITTED);  
> leer: der Standard des Servers  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
IsolationLevel=
*/ ?>
```

## TableLocks

> auto (die des Profils), native (LOCK TABLES), named (GET\_LOCK, wo LOCK TABLES nichts tut: TiDB, Xpand), none  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
TableLocks=auto
*/ ?>
```

## NamedLockTimeout

> Sekunden, die auf eine benannte Tabellensperre gewartet wird  

Standard: `30`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
NamedLockTimeout=30
*/ ?>
```

## TiDBAutoIdCache

> TiDB: AUTO\_ID\_CACHE der Tabellen, die der Installer anlegt; 1 vergibt IDs in der Reihenfolge von MySQL, 0 belässt den Cache von TiDB  

Standard: `1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
TiDBAutoIdCache=1
*/ ?>
```

## SSL

> disabled, enabled (TLS, das Zertifikat wird nicht geprüft) oder verify (gegen SSLCA geprüft, sonst gegen die CAs des Systems).  
> PlanetScale, TiDB Cloud, SingleStore Helios und Aurora mit require\_secure\_transport brauchen TLS.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
SSL=disabled
*/ ?>
```

## SSLCA

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
SSLCA=
*/ ?>
```

## SSLCert

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
SSLCert=
*/ ?>
```

## SSLKey

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
SSLKey=
*/ ?>
```

## FailoverCheck

> Aurora: Mit einem Primärserver, der sich nach dem Verbinden als schreibgeschützt herausstellt (ein Failover, den die Cluster-Adresse noch nicht zeigt), wird  
> erneut verbunden; auto: eingeschaltet für die Profile mit Failover (aurora)  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
FailoverCheck=auto
*/ ?>
```

## FailoverRetries

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
FailoverRetries=5
*/ ?>
```

## FailoverWait

Standard: `1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[MySQLWireSettings]
FailoverWait=1
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
