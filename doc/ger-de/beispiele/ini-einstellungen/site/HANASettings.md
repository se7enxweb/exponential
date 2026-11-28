---
title: site.ini [HANASettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [HANASettings] in site.ini: Driver, Layer, TenantDatabase, Encrypt, ValidateCertificate, ConnectionString, CreateSchema, DeadlockRetries ..."
keywords: Einstellung, site.ini, HANASettings, INI, setting, Driver, Layer, TenantDatabase, Encrypt, ValidateCertificate, ConnectionString, CreateSchema, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize, BindLiterals, TableType
type: generated
generated: exp:help:examples
---
# site.ini [HANASettings]

Der Block `[HANASettings]` von `settings/site.ini`, mit 13 Einstellung(en).

> SAP HANA (DatabaseImplementation=hana, expHANADB): SAP HANA 2.0 SPS 05 or later (the express edition included) and  
> SAP HANA Cloud, over SAP's HANA ODBC driver (HDBODBC of the SAP HANA client) through PHP's odbc extension or  
> PDO\_ODBC. Server and Port are the tenant database's SQL port (3<instance>41: 39041 for HANA express, 30041 for  
> instance 00; 443 for HANA Cloud); Database is the schema the site's tables are in; User and Password a user that  
> may create tables there (and the schema, with CreateSchema).  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Driver

> The ODBC driver: its name in odbcinst.ini (HDBODBC, as SAP's client installer registers it) or the path of  
> libodbcHDB.so (libodbcHDB.dylib, libodbcHDB.dll)  

Standard: `HDBODBC`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Driver=HDBODBC
*/ ?>
```

## Layer

> auto (the odbc extension first: PDO\_ODBC sends no statement with ":", which the triggers of auto\_increment  
> columns have), odbc or pdo\_odbc  

Standard: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Layer=auto
*/ ?>
```

## TenantDatabase

> The tenant database to connect to through the system database's port (DATABASENAME); empty: the port's own  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
TenantDatabase=
*/ ?>
```

## Encrypt

> enabled: an encrypted connection (ENCRYPT=TRUE; always on for HANA Cloud)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Encrypt=disabled
*/ ?>
```

## ValidateCertificate

> enabled: the server's certificate is checked (sslValidateCertificate)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ValidateCertificate=enabled
*/ ?>
```

## ConnectionString

> More keyword=value pairs of the HANA ODBC driver, ; separated  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ConnectionString=
*/ ?>
```

## CreateSchema

> enabled: a schema named by Database that does not exist is made at the first connection  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
CreateSchema=enabled
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock  

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Standard: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

Standard: `5000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
InListChunkSize=5000
*/ ?>
```

## BindLiterals

> enabled: the literal values of a statement are sent as parameters, so HANA compiles each statement once for all  
> its values (a new statement text costs HANA about 20 ms to compile)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
BindLiterals=enabled
*/ ?>
```

## TableType

> The store of the tables the schema handler makes: column (HANA's default) or row (faster single-row writes, such as  
> the search index's, and kept in memory whole)  

Standard: `column`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
TableType=column
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
