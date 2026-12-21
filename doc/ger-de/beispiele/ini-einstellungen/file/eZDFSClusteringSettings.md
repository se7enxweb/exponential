---
title: file.ini [eZDFSClusteringSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [eZDFSClusteringSettings] in file.ini: MountPointPath, DBBackend, DFSBackend, DBHost, DBPort, DBSocket, DBName, DBUser ..."
keywords: Einstellung, file.ini, eZDFSClusteringSettings, INI, setting, MountPointPath, DBBackend, DFSBackend, DBHost, DBPort, DBSocket, DBName, DBUser, DBPassword, DBConnectRetries, DBExecuteRetries, MaxCopyRetries
type: generated
generated: exp:help:examples
---
# file.ini [eZDFSClusteringSettings]

Der Block `[eZDFSClusteringSettings]` von `settings/file.ini`, mit 12 Einstellung(en).

> Einstellungen des DFS-Cluster-Handlers  

Bearbeiten Sie `settings/file.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/file.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/file.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/file.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## MountPointPath

> Pfad zum NFS-Mountpunkt  
> Kann relativ zum Wurzelverzeichnis von Exponential oder absolut sein  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
MountPointPath=
*/ ?>
```

## DBBackend

> Datenbank-Backend  
> Verfügbare Optionen:  
> - MySQLi: eZDFSFileHandlerMySQLiBackend  
> - PostgreSQL 13 und neuer: expDFSFileHandlerPostgresqlBackend (im Kernel; der frühere Name  
>   eZDFSFileHandlerPostgresqlBackend funktioniert auch). DBPort=5432 setzen und die Tabellen mit  
>   kernel/sql/postgresql/cluster\_dfs\_schema.sql anlegen. Optional: DBLockTimeout=<seconds> (Standard 10), wie lange  
>   eine Anweisung auf eine Zeilensperre wartet, bevor die Transaktion wiederholt wird (DBExecuteRetries).  
>   Optional: DBCacheSynchronousCommit=local|off|remote\_write|on|inherit (Standard local), das synchronous\_commit  
>   einer Transaktion, die nur die Cache-Tabelle schreibt: Mit einem synchronen Standby warten Cache-Schreibvorgänge dann nicht  
>   auf ihn; eine Transaktion, die auch die Storage-Tabelle schreibt, committet immer mit der Einstellung des Servers.  
>   DBPersistentConnection=enabled behält eine Verbindung je PHP-Worker zwischen Anfragen (PDO persistent), was  
>   die Anmelde-Roundtrips jeder Anfrage spart, wenn die Datenbank auf einem anderen Rechner liegt; zählen Sie die Worker  
>   jedes Knotens vorher gegen max\_connections des Servers.  
> - SQLite 3.24 und neuer, nur ein Rechner (ein Cluster mit einem Knoten, Tests): expDFSFileHandlerSQLiteBackend (im  
>   Kernel). DBName ist die Datenbankdatei (ein absoluter Pfad oder ein Name in var/storage/sqlite3); die Tabellen mit  
>   kernel/sql/sqlite/cluster\_dfs\_schema.sql anlegen. DBHost, DBPort, DBSocket, DBUser und DBPassword werden nicht verwendet.  
>   Optional: DBLockTimeout=<seconds> (Standard 10), wie lange ein Schreibvorgang auf die Sperre der Datenbank wartet.  
> - MongoDB 5.0 und neuer, ein Server oder ein Replica Set: expDFSFileHandlerMongoDBBackend (im Kernel, nur die PHP-  
>   Erweiterung mongodb). DBHost und DBPort oder DBSocket oder ein ganzer Verbindungsstring mongodb:// oder mongodb+srv:// in  
>   DBHost (ein Replica Set); DBName ist die Datenbank (DBUser wird gegen sie authentifiziert). Die Sammlungen mit  
>   exp:cluster:enable oder expDFSFileHandlerMongoDBBackend::createSchema() anlegen (kernel/sql/mongodb/cluster\_dfs\_schema.json).  
>   Optional: DBLockTimeout=<seconds> (Standard 10), wie lange das Finden eines Servers dauern darf.  
> - Oracle 12.1 und neuer: expDFSFileHandlerOracleBackend (im Kernel, nur die PHP-Erweiterung oci8). DBName ist der  
>   Verbindungsstring (Easy Connect host:port/service, ein TNS-Alias oder ein Deskriptor); DBHost, DBPort und DBSocket werden nicht  
>   verwendet. Die Tabellen mit kernel/sql/oracle/cluster\_dfs\_schema.sql anlegen (die alte Tabelle  
>   eZDFSFileHandlerOracleBackend der Erweiterung ezoracle: cluster\_dfs\_schema\_upgrade.sql). Optional: DBLockTimeout=<seconds> (Standard  
>   10), wie lange eine Änderung auf eine Zeilensperre wartet; DBPersistentConnection=enabled für oci\_pconnect().  

Standard: `eZDFSFileHandlerMySQLiBackend`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBBackend=eZDFSFileHandlerMySQLiBackend
*/ ?>
```

## DFSBackend

> Datei-Backend, in dem die Dateien selbst liegen (die Metadaten bleiben in der Datenbank von DBBackend)  
> - eZDFSFileHandlerDFSBackend (Standard): die NFS-Freigabe oder das lokale Verzeichnis von MountPointPath  
> - expDFSFileHandlerS3Backend: ein Amazon-S3-Bucket oder ein S3-kompatibler Speicher (MinIO, STACKIT, Open Telekom Cloud OBS,  
>   Google Cloud Storage XML API), konfiguriert in \[eZDFSS3Settings\] unten; MountPointPath wird nicht verwendet. Braucht das  
>   Composer-Paket aws/aws-sdk-php. Prüfen mit exp:cluster:s3:check, eine vorhandene Freigabe kopieren mit  
>   exp:cluster:s3:migrate (doc/eng-us/features/6.0/dfs-s3-backend.md).  

Standard: `eZDFSFileHandlerDFSBackend`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DFSBackend=eZDFSFileHandlerDFSBackend
*/ ?>
```

## DBHost

Standard: `dbhost`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBHost=dbhost
*/ ?>
```

## DBPort

Standard: `3306`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBPort=3306
*/ ?>
```

## DBSocket

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBSocket=
*/ ?>
```

## DBName

Standard: `cluster`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBName=cluster
*/ ?>
```

## DBUser

Standard: `root`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBUser=root
*/ ?>
```

## DBPassword

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBPassword=
*/ ?>
```

## DBConnectRetries

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBConnectRetries=3
*/ ?>
```

## DBExecuteRetries

Standard: `20`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
DBExecuteRetries=20
*/ ?>
```

## MaxCopyRetries

> Wie oft höchstens versucht wird, eine DFS-Datei zu kopieren.  
> Erhöhen Sie diesen Wert, wenn Sie Dateien wie expiryXYZtmp.php mit 0 Byte Größe finden  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[eZDFSClusteringSettings]
MaxCopyRetries=5
*/ ?>
```

## Siehe auch

- [Alle Blöcke von file.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/file.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
