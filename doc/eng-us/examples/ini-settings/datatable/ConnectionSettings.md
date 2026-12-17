---
title: datatable.ini [ConnectionSettings]
audience: developer, admin
category: examples
summary: "The settings of [ConnectionSettings] in datatable.ini: Engines, SQLiteDirectories, AllowedHosts, ConnectTimeout"
keywords: datatable.ini, ConnectionSettings, INI, setting, Engines, SQLiteDirectories, AllowedHosts, ConnectTimeout
type: generated
generated: exp:help:examples
---
# datatable.ini [ConnectionSettings]

The block `[ConnectionSettings]` of `settings/datatable.ini`, with 4 setting(s).

Never edit `settings/datatable.ini` itself: an update replaces it. Put the settings you change in an override, which wins over the shipped file:

- `settings/override/datatable.ini.append.php` for every siteaccess,
- `settings/siteaccess/<siteaccess>/datatable.ini.append.php` for one siteaccess,
- `extension/<extension>/settings/datatable.ini.append.php` in an extension (read when the extension is active).

## Engines

> The engines that may be used for a connection (sqlite, mysql, postgresql, oracle, sqlserver, mongodb, odbc, msaccess,  
> firebird, duckdb, cockroachdb, yugabytedb, spanner, neon, supabase, aurorapostgresql, alloydb, timescaledb, citus,  
> questdb, materialize, risingwave, cratedb, db2, informix, cassandra,  
> scylladb, libsql, turso, couchbase, couchdb, neo4j, neptune, arangodb, surrealdb, hana, ase). firebird: Firebird 4 and 5 over pdo\_firebird of PHP 8.4 or later. duckdb: a DuckDB file in  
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
> neo4j, neptune, arangodb, surrealdb: the graph databases Neo4j (Cypher), Amazon Neptune (openCypher; not tested, AWS  
> only), ArangoDB (AQL) and SurrealDB (SurrealQL) over HTTP, the SQL answered as for couchdb (options ssl, ssl\_ca;  
> surrealdb: namespace); see the graph databases page.  
> monetdb: a MonetDB server over its own protocol (no PHP extension; option schema). clickhouse: a ClickHouse server over  
> HTTP (curl or PHP's HTTP stream; options secure and verify\_tls): no transactions and no enforced keys, for analytics  
> tables written in chunks.  
> snowflake, bigquery, databricks, teradata, openedge, filemaker, exasol, ingres: those platforms through their vendors'  
> ODBC drivers (expODBCDB with the platform as its dialect; options odbc\_driver, odbc\_dsn, connection\_string, layer):  
> data tables and exp:odbc:import, not site databases. See the ODBC platforms page.  
> redis, valkey, riak, rethinkdb, ravendb: import sources, never opened as a database of data tables. A connection of  
> these engines names the store for its import command (exp:redis:import --source=<identifier>, exp:valkey:import,  
> exp:riak:import, exp:rethinkdb:import, exp:ravendb:import). Database is the logical database number (redis, valkey),  
> the bucket type (riak) or the database (rethinkdb, ravendb); options TLS, SSLCA, VerifyTLS, and for RavenDB the  
> client certificate SSLCert and SSLKey (PEM files). See the page "Key-value imports".  
> dynamodb, firestore, datastore and cosmosdb: Amazon DynamoDB (Database the region, User the access key id), Google  
> Firestore (Database project or project/database), Google Cloud Datastore (Database project or project/namespace) and  
> Azure Cosmos DB for NoSQL (Server the account, Database the database id) over their HTTP APIs (curl); import sources  
> only, read by exp:dynamodb:import, exp:firestore:import, exp:datastore:import and exp:cosmosdb:import (options tls,  
> ssl\_ca, verify\_tls); see the cloud document database import page.  

Default: a list of 56: `sqlite`, `mysql`, `postgresql`, `oracle`, `sqlserver`, `mongodb`, `odbc`, `msaccess`, `firebird`, `duckdb`, `cockroachdb`, `yugabytedb` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
# an empty "Engines[]" first replaces the shipped list; without it the items are added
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
# ... 36 more in the shipped file
*/ ?>
```

## SQLiteDirectories

> The directories a SQLite connection's file may be in, relative to the installation; the file is created there  
> when it does not exist yet. A path outside them is refused.  

Default: a list of 1: `var/datatable`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
# an empty "SQLiteDirectories[]" first replaces the shipped list; without it the items are added
SQLiteDirectories[]
SQLiteDirectories[]=var/datatable
*/ ?>
```

## AllowedHosts

> Hosts a server connection may reach, besides any when the list is empty (host names or addresses; \* for any)  

Default: an empty list.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
# an empty "AllowedHosts[]" first replaces the shipped list; without it the items are added
AllowedHosts[]
*/ ?>
```

## ConnectTimeout

> Seconds a connection test waits for the server  

Default: `5`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/datatable.ini.append.php
[ConnectionSettings]
ConnectTimeout=5
*/ ?>
```

## Related

- [All blocks of datatable.ini](README.md)
- [All INI files](../README.md)
- [The settings page](../../../guides/settings-page.md)

---

Generated by `./console exp:help:examples` from `settings/datatable.ini`. Do not edit this page: change the source and generate again ([how](../../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../../help/free-documentation.md).
