---
title: datatable.ini [ConnectionSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ConnectionSettings] in datatable.ini: Engines, SQLiteDirectories, AllowedHosts, ConnectTimeout"
keywords: Einstellung, datatable.ini, ConnectionSettings, INI, setting, Engines, SQLiteDirectories, AllowedHosts, ConnectTimeout
type: generated
generated: exp:help:examples
---
# datatable.ini [ConnectionSettings]

Der Block `[ConnectionSettings]` von `settings/datatable.ini`, mit 4 Einstellung(en).

Bearbeiten Sie `settings/datatable.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/datatable.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/datatable.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/datatable.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Engines

> Die Engines, die für eine Verbindung verwendet werden dürfen (sqlite, mysql, postgresql, oracle, sqlserver, mongodb, odbc, msaccess,  
> firebird, duckdb, cockroachdb, yugabytedb, spanner, neon, supabase, aurorapostgresql, alloydb, timescaledb, citus,  
> questdb, materialize, risingwave, cratedb, db2, informix, cassandra,  
> scylladb, libsql, turso, couchbase, couchdb, neo4j, neptune, arangodb, surrealdb, hana, ase). firebird: Firebird 4 und 5 über pdo\_firebird von PHP 8.4 oder neuer. duckdb: eine DuckDB-Datei in  
> einem der SQLiteDirectories (.duckdb, .ddb oder .db), über die FFI-Erweiterung von PHP. db2: IBM Db2 11.5 und 12.1,  
> informix: IBM Informix 14.10 und 15 über seinen DRDA-Listener, beide über pdo\_ibm oder ibm\_db2. libsql: ein libSQL-Server  
> (sqld), turso: die Cloud von Turso, SQLite über HTTP mit der curl-Erweiterung von PHP (Optionen url und tls; das Passwort ist  
> das Auth-Token). hana: SAP HANA über den HANA-ODBC-Treiber  
> von SAP (die Datenbank ist ein Schema; Optionen odbc\_driver, layer, tenant, encrypt, connection\_string). ase: SAP ASE  
> (Sybase) über pdo\_dblib von FreeTDS oder ODBC (Optionen layer, odbc\_driver); nicht gegen einen Server getestet.  
> odbc erreicht jede Datenbank über ihren ODBC-Treiber, der SQL-Dialekt steht in den Optionen der Verbindung (dialect=sqlserver,  
> postgresql, mysql, sqlite, oracle oder generic; odbc\_driver, connection\_string, layer); msaccess ist eine Access-Datei in  
> einem der SQLiteDirectories (Windows mit dem Access-Treiber von Microsoft; unter Linux stattdessen exp:access:import verwenden).  
> cockroachdb, yugabytedb, spanner (PostgreSQL-Dialekt, über PGAdapter), neon, supabase und aurorapostgresql sind Datenbanken des  
> PostgreSQL-Wire-Protokolls (die pgsql-Erweiterung von PHP; Optionen sslmode und pooler). alloydb (AlloyDB Omni), timescaledb und  
> citus (auch Azure Cosmos DB for PostgreSQL) sind PostgreSQL mit einer eigenen Erweiterung; questdb, materialize, risingwave  
> und cratedb sind Analyse- und Streaming-Datenbanken des Protokolls ohne Sequenzen: Eine neue Zeile nennt ihre eigene ID.  
> cassandra und scylladb: Apache Cassandra und ScyllaDB über CQL (PHP 8.1 und die Bibliothek mroosz/php-cassandra; Database  
> ist der Keyspace; Optionen ssl, ssl\_ca, consistency); siehe die Treiberseite zu Cassandra und ScyllaDB für das, was sie beantworten.  
> couchbase: ein Scope eines Couchbase-Buckets über SQL++ des Query-Dienstes (Database bucket.scope; Optionen ssl, ssl\_ca,  
> scan\_consistency); couchdb: eine CouchDB-Datenbank über ihre HTTP-API, das SQL wird auf einer SQLite-Kopie im Speicher beantwortet  
> (Optionen ssl, ssl\_ca). Beide brauchen die curl-Erweiterung von PHP; siehe die Treiberseiten zu Couchbase und CouchDB.  
> neo4j, neptune, arangodb, surrealdb: die Graphdatenbanken Neo4j (Cypher), Amazon Neptune (openCypher; nicht getestet, nur  
> AWS), ArangoDB (AQL) und SurrealDB (SurrealQL) über HTTP, das SQL wird wie bei couchdb beantwortet (Optionen ssl, ssl\_ca;  
> surrealdb: namespace); siehe die Seite zu den Graphdatenbanken.  
> monetdb: ein MonetDB-Server über sein eigenes Protokoll (keine PHP-Erweiterung; Option schema). clickhouse: ein ClickHouse-Server über  
> HTTP (curl oder der HTTP-Stream von PHP; Optionen secure und verify\_tls): keine Transaktionen und keine erzwungenen Schlüssel, für Analyse-  
> tabellen, die in Blöcken geschrieben werden.  
> snowflake, bigquery, databricks, teradata, openedge, filemaker, exasol, ingres: diese Plattformen über die ODBC-Treiber  
> ihrer Hersteller (expODBCDB mit der Plattform als Dialekt; Optionen odbc\_driver, odbc\_dsn, connection\_string, layer):  
> Datentabellen und exp:odbc:import, keine Website-Datenbanken. Siehe die Seite zu den ODBC-Plattformen.  
> redis, valkey, riak, rethinkdb, ravendb: Importquellen, nie als Datenbank von Datentabellen geöffnet. Eine Verbindung  
> dieser Engines nennt den Speicher für ihren Importbefehl (exp:redis:import --source=<identifier>, exp:valkey:import,  
> exp:riak:import, exp:rethinkdb:import, exp:ravendb:import). Database ist die Nummer der logischen Datenbank (redis, valkey),  
> der Bucket-Typ (riak) oder die Datenbank (rethinkdb, ravendb); Optionen TLS, SSLCA, VerifyTLS und für RavenDB das  
> Client-Zertifikat SSLCert und SSLKey (PEM-Dateien). Siehe die Seite "Key-value imports".  
> dynamodb, firestore, datastore und cosmosdb: Amazon DynamoDB (Database die Region, User die Access-Key-ID), Google  
> Firestore (Database project oder project/database), Google Cloud Datastore (Database project oder project/namespace) und  
> Azure Cosmos DB for NoSQL (Server das Konto, Database die Datenbank-ID) über ihre HTTP-APIs (curl); nur  
> Importquellen, gelesen von exp:dynamodb:import, exp:firestore:import, exp:datastore:import und exp:cosmosdb:import (Optionen tls,  
> ssl\_ca, verify\_tls); siehe die Seite zum Import aus Cloud-Dokumentdatenbanken.  

Standard: eine Liste mit 56: `sqlite`, `mysql`, `postgresql`, `oracle`, `sqlserver`, `mongodb`, `odbc`, `msaccess`, `firebird`, `duckdb`, `cockroachdb`, `yugabytedb` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
# ein leeres "Engines[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Engines[]
Engines[]=sqlite
Engines[]=mysql
Engines[]=postgresql
Engines[]=oracle
Engines[]=sqlserver
Engines[]=mongodb
Engines[]=odbc
Engines[]=msaccess
Engines[]=firebird
Engines[]=duckdb
Engines[]=cockroachdb
Engines[]=yugabytedb
Engines[]=spanner
Engines[]=neon
Engines[]=supabase
Engines[]=aurorapostgresql
Engines[]=alloydb
Engines[]=timescaledb
Engines[]=citus
Engines[]=questdb
# ... 36 weitere in der ausgelieferten Datei
*/ ?>
```

## SQLiteDirectories

> Die Verzeichnisse, in denen die Datei einer SQLite-Verbindung liegen darf, relativ zur Installation; die Datei wird dort angelegt,  
> wenn sie noch nicht existiert. Ein Pfad außerhalb davon wird abgelehnt.  

Standard: eine Liste mit 1: `var/datatable`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
# ein leeres "SQLiteDirectories[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SQLiteDirectories[]
SQLiteDirectories[]=var/datatable
*/ ?>
```

## AllowedHosts

> Hosts, die eine Server-Verbindung erreichen darf; ist die Liste leer, jeder (Hostnamen oder Adressen; \* für jeden)  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
# ein leeres "AllowedHosts[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
AllowedHosts[]
*/ ?>
```

## ConnectTimeout

> Sekunden, die ein Verbindungstest auf den Server wartet  

Standard: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
ConnectTimeout=5
*/ ?>
```

## Siehe auch

- [Alle Blöcke von datatable.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/datatable.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
