---
title: file.ini [eZDFSClusteringSettings]
audience: developer, admin
category: examples
summary: "The settings of [eZDFSClusteringSettings] in file.ini: MountPointPath, DBBackend, DFSBackend, DBHost, DBPort, DBSocket, DBName, DBUser ..."
keywords: file.ini, eZDFSClusteringSettings, INI, setting, MountPointPath, DBBackend, DFSBackend, DBHost, DBPort, DBSocket, DBName, DBUser, DBPassword, DBConnectRetries, DBExecuteRetries, MaxCopyRetries
type: generated
generated: exp:help:examples
---
# file.ini [eZDFSClusteringSettings]

The block `[eZDFSClusteringSettings]` of `settings/file.ini`, with 12 setting(s).

> DFS Cluster Handler settings  

Never edit `settings/file.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/file.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/file.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/file.ini.append.php` in an extension (read when the extension is active).

## MountPointPath

> Path to the NFS mount point  
> Can be relative to the Exponential root, or absolute  

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
MountPointPath=
*/ ?>
```

## DBBackend

> Database backend  
> Available options:  
> - MySQLi: eZDFSFileHandlerMySQLiBackend  
> - PostgreSQL 13 and later: expDFSFileHandlerPostgresqlBackend (in the kernel; the earlier name  
>   eZDFSFileHandlerPostgresqlBackend works too). Set DBPort=5432 and create the tables with  
>   kernel/sql/postgresql/cluster\_dfs\_schema.sql. Optional: DBLockTimeout=<seconds> (default 10), how long  
>   a statement waits for a row lock before the transaction is retried (DBExecuteRetries).  
>   Optional: DBCacheSynchronousCommit=local|off|remote\_write|on|inherit (default local), the synchronous\_commit  
>   of a transaction that writes only the cache table: with a synchronous standby, cache writes then do not wait  
>   for it; a transaction that also writes the storage table always commits with the server's setting.  
>   DBPersistentConnection=enabled keeps one connection per PHP worker between requests (PDO persistent), which  
>   saves the login round trips of every request when the database is on another machine; count the workers of  
>   every node against the server's max\_connections first.  
> - SQLite 3.24 and later, one machine only (a one-node cluster, tests): expDFSFileHandlerSQLiteBackend (in the  
>   kernel). DBName is the database file (an absolute path, or a name in var/storage/sqlite3); create the tables with  
>   kernel/sql/sqlite/cluster\_dfs\_schema.sql. DBHost, DBPort, DBSocket, DBUser and DBPassword are not used.  
>   Optional: DBLockTimeout=<seconds> (default 10), how long a write waits for the database's lock.  
> - MongoDB 5.0 and later, one server or a replica set: expDFSFileHandlerMongoDBBackend (in the kernel, only the PHP  
>   extension mongodb). DBHost and DBPort, or DBSocket, or a whole mongodb:// or mongodb+srv:// connection string in  
>   DBHost (a replica set); DBName is the database (DBUser is authenticated against it). Create the collections with  
>   exp:cluster:enable or expDFSFileHandlerMongoDBBackend::createSchema() (kernel/sql/mongodb/cluster\_dfs\_schema.json).  
>   Optional: DBLockTimeout=<seconds> (default 10), how long finding a server may take.  
> - Oracle 12.1 and later: expDFSFileHandlerOracleBackend (in the kernel, only the PHP extension oci8). DBName is the  
>   connect string (Easy Connect host:port/service, a TNS alias or a descriptor); DBHost, DBPort and DBSocket are not  
>   used. Create the tables with kernel/sql/oracle/cluster\_dfs\_schema.sql (the ezoracle extension's old  
>   eZDFSFileHandlerOracleBackend table: cluster\_dfs\_schema\_upgrade.sql). Optional: DBLockTimeout=<seconds> (default  
>   10), how long a change waits for a row lock; DBPersistentConnection=enabled for oci\_pconnect().  

Default: `eZDFSFileHandlerMySQLiBackend`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBBackend=eZDFSFileHandlerMySQLiBackend
*/ ?>
```

## DFSBackend

> File backend, where the files themselves are kept (the metadata stays in DBBackend's database)  
> - eZDFSFileHandlerDFSBackend (default): the NFS share or local directory of MountPointPath  
> - expDFSFileHandlerS3Backend: an Amazon S3 bucket or an S3-compatible store (MinIO, STACKIT, Open Telekom Cloud OBS,  
>   Google Cloud Storage XML API), configured in \[eZDFSS3Settings\] below; MountPointPath is not used. Needs the  
>   Composer package aws/aws-sdk-php. Check with exp:cluster:s3:check, copy an existing share with  
>   exp:cluster:s3:migrate (doc/eng-us/features/6.0/dfs-s3-backend.md).  

Default: `eZDFSFileHandlerDFSBackend`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DFSBackend=eZDFSFileHandlerDFSBackend
*/ ?>
```

## DBHost

Default: `dbhost`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBHost=dbhost
*/ ?>
```

## DBPort

Default: `3306`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBPort=3306
*/ ?>
```

## DBSocket

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBSocket=
*/ ?>
```

## DBName

Default: `cluster`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBName=cluster
*/ ?>
```

## DBUser

Default: `root`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBUser=root
*/ ?>
```

## DBPassword

Default: empty.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBPassword=
*/ ?>
```

## DBConnectRetries

Default: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBConnectRetries=3
*/ ?>
```

## DBExecuteRetries

Default: `20`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBExecuteRetries=20
*/ ?>
```

## MaxCopyRetries

> Max number of times a dfs file is tried to be copied.  
> Increase this value if you find files like expiryXYZtmp.php with 0 byte size  

Default: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
MaxCopyRetries=5
*/ ?>
```

## Related

- [All blocks of file.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/file.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
