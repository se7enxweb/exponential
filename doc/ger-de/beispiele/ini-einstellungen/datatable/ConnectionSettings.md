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

> The engines that may be used for a connection (sqlite, mysql, postgresql, oracle, sqlserver, mongodb, odbc, msaccess,  
> firebird, duckdb, cockroachdb, yugabytedb, spanner, neon, supabase, aurorapostgresql, alloydb, timescaledb, citus,  
> questdb, materialize, risingwave, cratedb, db2, informix, cassandra,  
> scylladb, libsql, turso, couchbase, couchdb, hana, ase). firebird: Firebird 4 and 5 over pdo\_firebird of PHP 8.4 or later. duckdb: a DuckDB file in  
> one of the SQLiteDirectories (.duckdb, .ddb or .db), through PHP's FFI extension. db2: IBM Db2 11.5 and 12.1,  
> informix: IBM Informix 14.10 and 15 through its DRDA listener, both over pdo\_ibm or ibm\_db2. libsql: a libSQL server  
> (sqld), turso: Turso's cloud, SQLite over HTTP with PHP's curl extension (options url and tls; the password is  
> the auth token). hana: SAP HANA through SAP's HANA ODBC  
> driver (the database is a schema; options odbc\_driver, layer, tenant, encrypt, connection\_string). ase: SAP ASE  
> (Sybase) through FreeTDS's pdo\_dblib or ODBC (options layer, odbc\_driver); not tested against a server.  
> odbc reaches any database through its ODBC driver, the SQL dialect in the connection's options (dialect=sqlserver,  
> postgresql, mysql, sqlite, oracle or generic; odbc\_driver, connection\_string, layer); msaccess is an Access file in  
> one of the SQLiteDirectories (Windows with Microsoft's Access driver; on Linux use exp:access:import instead).  
> cockroachdb, yugabytedb, spanner (PostgreSQL dialect, through PGAdapter), neon, supabase and aurorapostgresql are databases of the  
> PostgreSQL wire protocol (PHP's pgsql extension; options sslmode and pooler). alloydb (AlloyDB Omni), timescaledb and  
> citus (also Azure Cosmos DB for PostgreSQL) are PostgreSQL with an extension of its own; questdb, materialize, risingwave  
> and cratedb are analytical and streaming databases of the protocol without sequences: a new row names its own id.  
> cassandra and scylladb: Apache Cassandra and ScyllaDB through CQL (PHP 8.1 and the library mroosz/php-cassandra; Database  
> is the keyspace; options ssl, ssl\_ca, consistency); see the Cassandra and ScyllaDB driver page for what they answer.  
> couchbase: a scope of a Couchbase bucket through the Query service's SQL++ (Database bucket.scope; options ssl, ssl\_ca,  
> scan\_consistency); couchdb: a CouchDB database through its HTTP API, the SQL answered on an in-memory SQLite copy  
> (options ssl, ssl\_ca). Both need PHP's curl extension; see the Couchbase and CouchDB driver pages.  
> monetdb: a MonetDB server over its own protocol (no PHP extension; option schema). clickhouse: a ClickHouse server over  
> HTTP (curl or PHP's HTTP stream; options secure and verify\_tls): no transactions and no enforced keys, for analytics  
> tables written in chunks.  

Standard: eine Liste mit 35: `sqlite`, `mysql`, `postgresql`, `oracle`, `sqlserver`, `mongodb`, `odbc`, `msaccess`, `firebird`, `duckdb`, `cockroachdb`, `yugabytedb` ....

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
# ... 15 weitere in der ausgelieferten Datei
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
