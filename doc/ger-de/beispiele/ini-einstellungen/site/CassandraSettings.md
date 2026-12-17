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

> Apache Cassandra und ScyllaDB (DatabaseImplementation=cassandra oder scylladb, expCassandraDB): eine Datentabellen-Verbindung  
> (datatable.ini, Engine cassandra oder scylladb) und eine Importquelle (exp:cassandra:import), keine Website-Datenbank. Server  
> ist ein Host oder eine kommagetrennte Liste (host, host:port); Database ist der Keyspace. Der Treiber braucht PHP 8.1 oder neuer  
> und die Bibliothek mroosz/php-cassandra (composer require mroosz/php-cassandra). Siehe die Dokumentation des Cassandra- und ScyllaDB-Treibers  
> für das, was er beantwortet und was er ablehnt.  

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Consistency

> Die Konsistenz von Lese- und Schreibvorgängen (ONE, LOCAL\_ONE, QUORUM, LOCAL\_QUORUM, ALL ...); die der Zähler neuer IDs  
> (Lightweight Transactions): LOCAL\_SERIAL oder SERIAL  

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

> Ein vom Treiber angelegter Keyspace (createDatabase(), AutoCreateKeyspace): SimpleStrategy mit ReplicationFactor oder  
> NetworkTopologyStrategy mit DataCenters=dc1:3,dc2:3  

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

> ScyllaDB: enabled legt Keyspaces mit Tablets an (ScyllaDB 2025.1 führt darauf keine Lightweight Transactions aus, die die  
> neuen IDs brauchen)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
Tablets=disabled
*/ ?>
```

## AutoCreateKeyspace

> enabled: ein Keyspace, der nicht existiert, wird beim Öffnen der Verbindung angelegt  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
AutoCreateKeyspace=disabled
*/ ?>
```

## TLS

> TLS zu den Knoten; TLSCAFile: die CA der Zertifikate der Knoten; TLSVerifyPeer=disabled akzeptiert jedes Zertifikat  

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

> Sekunden für den Verbindungsaufbau und je Anfrage  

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

> enabled: LZ4-Kompression des Protokolls (braucht die lz4-Erweiterung von PHP)  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
Compression=disabled
*/ ?>
```

## ProtocolVersion

> Die Version des nativen Protokolls: 4 (Cassandra 3 bis 5, ScyllaDB) oder 5 (Cassandra 4 und 5; die Bibliothek kann darüber keine  
> Anweisung von mehr als 128 KiB senden)  

Standard: `4`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ProtocolVersion=4
*/ ?>
```

## PageSize

> Zeilen pro Seite, die der Server sendet  

Standard: `5000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
PageSize=5000
*/ ?>
```

## ScanLimit

> Die meisten Zeilen, die eine Anweisung lesen darf, um in PHP zu tun, was CQL nicht kann (OR, LIKE, ORDER BY, OFFSET, ein Filter auf einer Spalte  
> ohne Index ...); eine Anweisung, die mehr lesen würde, wird abgelehnt, nie aus einem Teil der Tabelle beantwortet  

Standard: `100000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
ScanLimit=100000
*/ ?>
```

## AllowFiltering

> enabled: Vergleiche von Spalten, die kein Schlüssel sind, gehen mit ALLOW FILTERING an den Server (er liest die Tabelle dort,  
> statt jede Zeile zu senden); disabled: Sie werden in PHP ausgeführt  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
AllowFiltering=enabled
*/ ?>
```

## InsertCheck

> Ein INSERT, dessen Schlüssel schon existiert: read (ein Nachschlagen vor dem Schreiben, das Duplikat wird wie in SQL abgelehnt), lwt (INSERT  
> ... IF NOT EXISTS, exakt, wenn mehrere denselben Schlüssel schreiben), none (das Verhalten von Cassandra selbst: Die Zeile wird überschrieben)  

Standard: `read`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
InsertCheck=read
*/ ?>
```

## InListChunkSize

> Werte pro IN-Liste, die an den Server gesendet wird  

Standard: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
InListChunkSize=100
*/ ?>
```

## JournalLimit

> Die Schreibvorgänge einer Transaktion, die rollback() rückgängig machen kann (ausgleichende Schreibvorgänge)  

Standard: `10000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[CassandraSettings]
JournalLimit=10000
*/ ?>
```

## ReconnectOnLoss

> enabled: eine verlorene Verbindung außerhalb einer Transaktion wird erneut geöffnet  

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
