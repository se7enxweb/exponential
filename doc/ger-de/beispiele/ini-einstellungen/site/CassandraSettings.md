---
title: site.ini [CassandraSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [CassandraSettings] in site.ini: Consistency, SerialConsistency, ReplicationStrategy, ReplicationFactor, DataCenters, Tablets, AutoCreateKeyspace, TLS ..."
keywords: Einstellung, site.ini, CassandraSettings, INI, setting, Consistency, SerialConsistency, ReplicationStrategy, ReplicationFactor, DataCenters, Tablets, AutoCreateKeyspace, TLS, TLSCAFile, TLSVerifyPeer, ConnectTimeout, RequestTimeout, Compression, ProtocolVersion, PageSize, ScanLimit, AllowFiltering, InsertCheck, InListChunkSize, JournalLimit, ReconnectOnLoss
type: generated
generated: exp:help:examples
---
# site.ini [CassandraSettings]

Der Block `[CassandraSettings]` von `settings/site.ini`, mit 21 Einstellung(en).

> Apache Cassandra and ScyllaDB (DatabaseImplementation=cassandra or scylladb, expCassandraDB): a data table connection  
> (datatable.ini, engine cassandra or scylladb) and an import source (exp:cassandra:import), not a site database. Server  
> is one host or a comma-separated list (host, host:port); Database is the keyspace. The driver needs PHP 8.1 or later  
> and the library mroosz/php-cassandra (composer require mroosz/php-cassandra). See the Cassandra and ScyllaDB driver  
> documentation for what it answers and what it refuses.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Consistency

> The consistency of reads and writes (ONE, LOCAL\_ONE, QUORUM, LOCAL\_QUORUM, ALL ...); of the counters of new ids  
> (lightweight transactions): LOCAL\_SERIAL or SERIAL  

Standard: `LOCAL_QUORUM`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
Consistency=LOCAL_QUORUM
*/ ?>
```

## SerialConsistency

Standard: `LOCAL_SERIAL`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
SerialConsistency=LOCAL_SERIAL
*/ ?>
```

## ReplicationStrategy

> A keyspace made by the driver (createDatabase(), AutoCreateKeyspace): SimpleStrategy with ReplicationFactor, or  
> NetworkTopologyStrategy with DataCenters=dc1:3,dc2:3  

Standard: `SimpleStrategy`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ReplicationStrategy=SimpleStrategy
*/ ?>
```

## ReplicationFactor

Standard: `1`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ReplicationFactor=1
*/ ?>
```

## DataCenters

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
DataCenters=
*/ ?>
```

## Tablets

> ScyllaDB: enabled makes keyspaces with tablets (ScyllaDB 2025.1 does no lightweight transactions on them, which the  
> new ids need)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
Tablets=disabled
*/ ?>
```

## AutoCreateKeyspace

> enabled: a keyspace that does not exist is made when the connection opens  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
AutoCreateKeyspace=disabled
*/ ?>
```

## TLS

> TLS to the nodes; TLSCAFile: the CA of the nodes' certificates; TLSVerifyPeer=disabled accepts any certificate  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
TLS=disabled
*/ ?>
```

## TLSCAFile

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
TLSCAFile=
*/ ?>
```

## TLSVerifyPeer

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
TLSVerifyPeer=enabled
*/ ?>
```

## ConnectTimeout

> Seconds to connect, and per request  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ConnectTimeout=5
*/ ?>
```

## RequestTimeout

Standard: `30`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
RequestTimeout=30
*/ ?>
```

## Compression

> enabled: LZ4 compression of the protocol (needs PHP's lz4 extension)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
Compression=disabled
*/ ?>
```

## ProtocolVersion

> The version of the native protocol: 4 (Cassandra 3 to 5, ScyllaDB), or 5 (Cassandra 4 and 5; the library cannot send a  
> statement of more than 128 KiB on it)  

Standard: `4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ProtocolVersion=4
*/ ?>
```

## PageSize

> Rows per page the server sends  

Standard: `5000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
PageSize=5000
*/ ?>
```

## ScanLimit

> The most rows a statement may read to do in PHP what CQL cannot (OR, LIKE, ORDER BY, OFFSET, a filter on a column  
> without an index ...); a statement that would read more is refused, never answered from a part of the table  

Standard: `100000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ScanLimit=100000
*/ ?>
```

## AllowFiltering

> enabled: comparisons of columns that are no key go to the server with ALLOW FILTERING (it reads the table there  
> instead of sending every row); disabled: they are done in PHP  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
AllowFiltering=enabled
*/ ?>
```

## InsertCheck

> An INSERT whose key exists already: read (a lookup before the write, the duplicate refused as SQL does), lwt (INSERT  
> ... IF NOT EXISTS, exact when several write the same key), none (Cassandra's own: the row is written over)  

Standard: `read`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
InsertCheck=read
*/ ?>
```

## InListChunkSize

> Values per IN list sent to the server  

Standard: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
InListChunkSize=100
*/ ?>
```

## JournalLimit

> The writes of a transaction that rollback() can undo (compensating writes)  

Standard: `10000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
JournalLimit=10000
*/ ?>
```

## ReconnectOnLoss

> enabled: a lost connection outside a transaction is opened again  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ReconnectOnLoss=enabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
