---
title: site.ini [HANASettings]
audience: developer, admin
category: examples
summary: "The settings of [HANASettings] in site.ini: Driver, Layer, TenantDatabase, Encrypt, ValidateCertificate, ConnectionString, CreateSchema, DeadlockRetries ..."
keywords: site.ini, HANASettings, INI, setting, Driver, Layer, TenantDatabase, Encrypt, ValidateCertificate, ConnectionString, CreateSchema, DeadlockRetries, DeadlockRetryWait, ReconnectOnLoss, InListChunkSize, BindLiterals, TableType
type: generated
generated: exp:help:examples
---
# site.ini [HANASettings]

The block `[HANASettings]` of `settings/site.ini`, with 13 setting(s).

> SAP HANA (DatabaseImplementation=hana, expHANADB): SAP HANA 2.0 SPS 05 or later (the express edition included) and  
> SAP HANA Cloud, over SAP's HANA ODBC driver (HDBODBC of the SAP HANA client) through PHP's odbc extension or  
> PDO\_ODBC. Server and Port are the tenant database's SQL port (3<instance>41: 39041 for HANA express, 30041 for  
> instance 00; 443 for HANA Cloud); Database is the schema the site's tables are in; User and Password a user that  
> may create tables there (and the schema, with CreateSchema).  

Never edit `settings/site.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/site.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in an extension (read when the extension is active).

## Driver

> The ODBC driver: its name in odbcinst.ini (HDBODBC, as SAP's client installer registers it) or the path of  
> libodbcHDB.so (libodbcHDB.dylib, libodbcHDB.dll)  

Default: `HDBODBC`.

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

Default: `auto`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Layer=auto
*/ ?>
```

## TenantDatabase

> The tenant database to connect to through the system database's port (DATABASENAME); empty: the port's own  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
TenantDatabase=
*/ ?>
```

## Encrypt

> enabled: an encrypted connection (ENCRYPT=TRUE; always on for HANA Cloud)  

Default: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
Encrypt=disabled
*/ ?>
```

## ValidateCertificate

> enabled: the server's certificate is checked (sslValidateCertificate)  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ValidateCertificate=enabled
*/ ?>
```

## ConnectionString

> More keyword=value pairs of the HANA ODBC driver, ; separated  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ConnectionString=
*/ ?>
```

## CreateSchema

> enabled: a schema named by Database that does not exist is made at the first connection  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
CreateSchema=enabled
*/ ?>
```

## DeadlockRetries

> How often a single statement outside a transaction is sent again after a deadlock  

Default: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
DeadlockRetries=3
*/ ?>
```

## DeadlockRetryWait

> Milliseconds before the first retry (doubled, tripled ... for the next)  

Default: `50`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
DeadlockRetryWait=50
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again (persistent Velocity workers)  

Default: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
ReconnectOnLoss=enabled
*/ ?>
```

## InListChunkSize

> Values per IN list of generateSQLINStatement()  

Default: `5000`.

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

Default: `enabled`.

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

Default: `column`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[HANASettings]
TableType=column
*/ ?>
```

## Related

- [All blocks of site.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/site.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
