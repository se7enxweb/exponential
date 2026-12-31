---
title: Database support
audience: admin, developer
category: install-upgrade
order: 10
summary: Exponential 6.0.15 supports seven primary databases (SQLite 3, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL, Microsoft SQL Server with Azure SQL) and 27 supported site databases in all, plus 11 experimental site databases and 36 data table connections and import sources (74 products); with an outline, the support level of every database at a glance, each database in the official order, the wire-compatible products, configuration, versions, PHP extensions, installers, xne upgrades, clustering, backup and restore, CI coverage, known limits and the planned databases.
keywords: database, databases, supported databases, support matrix, support levels, planned databases, AlloyDB, TimescaleDB, Citus, Percona, Dolt, OceanBase, SQLCipher, LiteFS, rqlite, Cloudflare D1, DocumentDB, Cosmos DB, FerretDB, Snowflake, BigQuery, Databricks, Teradata, DynamoDB, Firestore, Neo4j, SurrealDB, Odoo, Firebird, pdo_firebird, DuckDB, FFI, libSQL, sqld, Turso, Hrana, ODBC, pdo_odbc, MS Access, exp:access:import, TiDB, Vitess, PlanetScale, SingleStore, Xpand, Aurora, CockroachDB, YugabyteDB, Spanner, Neon, Supabase, Azure SQL, expSQLServerDB, pdo_sqlsrv, pdo_odbc, SQLite, SQLite3, PostgreSQL, Postgres, MongoDB, MariaDB, MySQL, Oracle, ezoracle, oci8, pgsql, mysqli, sqlite3, mongodb, Microsoft SQL Server, MSSQL, SQL Server, sqlsrv, xrowmssql, xrow, FreeTDS, dblib, DatabaseImplementation, DatabaseSettings, site.ini, backup, restore, migration, character set, utf8mb4, AL32UTF8, CI, requirements, versions, Couchbase, SQL++, N1QL, CouchDB, Mango, exp:couchbase:import, exp:couchdb:import
featured: true
context: setup/info, setup/systemupgrade, dse
type: help
---

# Database support

**Exponential 6.0.15 supports seven primary databases**, in this official order: SQLite 3 (the default),
PostgreSQL (the recommended database server), MongoDB, MariaDB, Oracle, MySQL, and Microsoft SQL Server with Azure
SQL. Beyond those seven, a whole site runs on **20 more supported databases**: seven on kernel drivers of their own
(Firebird, DuckDB, libSQL, IBM Db2, IBM Informix, SAP HANA and MonetDB) and 13 products that speak the MySQL,
PostgreSQL or MongoDB protocol. That makes **27 supported site databases** in all, each with a driver, an installer
path and continuous integration against a live server. **11 more** hold a site through a driver or profile that is
ready but not yet tested against a live server (experimental), and **36 more** serve as data table connections or
import sources: **74 database products** by name, plus any other database with an ODBC driver as a data table
connection.

This page is for administrators who choose, install and run the database of an Exponential site, and for developers
who write code that has to work on every database. It covers which databases Exponential supports, in which order
they are recommended, what each one needs, how to configure, install, upgrade, cluster and back up each one, and how
well each one is tested. Every fact was checked against the code and the continuous integration of the 6.0.15 line.

**On this page**

1. [How many databases Exponential supports](#how-many-databases-exponential-supports)
2. [At a glance](#at-a-glance): every database in one table
3. [Choose a database](#choose-a-database):
   [the official order](#the-supported-databases-in-order),
   [1. SQLite 3](#1-sqlite-3-the-default), [2. PostgreSQL](#2-postgresql), [3. MongoDB](#3-mongodb),
   [4. MariaDB](#4-mariadb), [5. Oracle](#5-oracle), [6. MySQL](#6-mysql),
   [7. Microsoft SQL Server and Azure SQL](#7-microsoft-sql-server-and-azure-sql), [Odoo](#odoo)
4. [Other site databases](#other-site-databases):
   [Firebird](#firebird), [DuckDB](#duckdb), [libSQL, Turso and rqlite](#libsql-turso-and-rqlite),
   [IBM Db2 and IBM Informix](#ibm-db2-and-ibm-informix), [SAP HANA](#sap-hana), [SAP ASE](#sap-ase-sybase),
   [MonetDB](#monetdb), [ODBC](#odbc)
5. [Wire-compatible databases](#wire-compatible-databases):
   [PostgreSQL protocol](#databases-of-the-postgresql-wire-protocol),
   [MySQL protocol](#databases-that-speak-the-mysql-protocol),
   [MongoDB protocol](#databases-of-the-mongodb-wire-protocol)
6. [Data table connections and import sources](#data-table-connections-and-import-sources):
   [ClickHouse](#clickhouse), [Cassandra and ScyllaDB](#apache-cassandra-and-scylladb),
   [Couchbase and CouchDB](#couchbase-and-apache-couchdb), [Microsoft Access](#microsoft-access)
7. [Configuration](#configuration):
   [DatabaseSettings in site.ini](#the-settings-databasesettings-in-siteini),
   [versions](#versions-checked-against-the-code), [PHP extensions](#php-extensions),
   [character sets](#character-sets-and-collations), [which database a site uses](#which-database-is-my-site-using)
8. [Installation and upgrades](#installation-and-upgrades):
   [installers](#installer-support-per-path), [upgrades with xne](#upgrades-with-xne),
   [moving to another database](#moving-a-site-to-another-database)
9. [Clustering and scaling](#clustering-and-scaling):
   [DFS backends and read replicas](#dfs-cluster-backends-and-read-replicas),
   [performance](#performance-and-scaling)
10. [Backup and restore](#backup-and-restore)
11. [Testing and quality](#testing-and-quality):
    [support matrix](#support-matrix), [engine parity](#engine-parity-measured), [CI coverage](#test-coverage-ci)
12. [Limits and planned work](#limits-and-planned-work):
    [known limits](#known-limits-in-short), [planned databases](#planned-databases-with-what-each-would-take)
13. [Related pages](#related-pages)

> **Note:** The overview of every database Exponential works with, and the source of truth for its status, is
> [Exponential Databases](../DATABASES.md). This page keeps the detail behind it. The step-by-step operator's
> chapter is [chapter 9 of the installation guide, Databases](../install/09-databases.md), and a decision guide per
> use case is on [Choosing a database](choosing-a-database.md).

## How many databases Exponential supports

The counts follow the status words of [Exponential Databases](../DATABASES.md#what-the-status-words-mean):
**supported** means a driver in the kernel (for Oracle, in the `ezoracle` extension that `composer.json` requires),
a path in the installers, and continuous integration that runs it against a live server; **experimental** means the
driver and the installer path exist and pass their tests without a server, but no CI job runs them against a live
one.

| Category | Count | Databases |
|---|---|---|
| Primary supported databases, the official order | **7** | SQLite 3, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL, Microsoft SQL Server (Azure SQL runs on the same driver) |
| More supported site databases, kernel drivers of their own | **7** | Firebird, DuckDB, libSQL (sqld), IBM Db2, IBM Informix, SAP HANA, MonetDB |
| More supported site databases, MySQL protocol | **7** | TiDB, Vitess and PlanetScale, SingleStore, Percona Server, Percona XtraDB Cluster, Dolt, OceanBase |
| More supported site databases, PostgreSQL protocol | **5** | CockroachDB, YugabyteDB, AlloyDB Omni, TimescaleDB, Citus |
| More supported site databases, MongoDB protocol | **1** | FerretDB |
| **Supported site databases in all** | **27** | the five rows above |
| Experimental site databases | **11** | MariaDB Xpand, Amazon Aurora MySQL, Neon, Supabase, Amazon Aurora PostgreSQL, Amazon DocumentDB, Azure Cosmos DB for MongoDB, Turso, rqlite, SQLCipher, SAP ASE |
| Data table connections and import sources | **36** | ClickHouse, Cassandra, ScyllaDB, Couchbase, CouchDB, Microsoft Access, Spanner (PostgreSQL dialect), StarRocks, Apache Doris, Manticore Search, QuestDB, Materialize, RisingWave, CrateDB, Exasol, Databricks, Snowflake, BigQuery, Teradata, OpenEdge, FileMaker, Ingres, Redis, Valkey, RethinkDB, RavenDB, Riak KV, Neo4j, ArangoDB, SurrealDB, Amazon Neptune, DynamoDB, Firestore, Datastore, Cosmos DB for NoSQL, Cloudflare D1 |
| **Database products in all** | **74** | plus any other database with an ODBC driver, as a data table connection |

**ODBC** is a route, not a database of its own: the generic ODBC driver carries a whole site on SQL Server,
PostgreSQL, MariaDB and MySQL (supported) and on Db2 (experimental), and those databases are counted once, above.
**Odoo** is an application, not a database: it runs side by side with Exponential on the same PostgreSQL server
([Odoo](#odoo)). rqlite and SQLCipher installed and ran a whole site when measured by hand; they count as experimental
until a CI job runs them.

**Why other pages say "seven" or "five".** "Seven databases" is the official list of primary supported databases,
the first row of the table. "Five database engines" is what [xne](#upgrades-with-xne) upgrades with a verified backup
and an exact rollback: SQLite, PostgreSQL, MariaDB and MySQL (one driver, one engine), MongoDB and Oracle. Both
numbers are correct for what they count.

## At a glance

Every database Exponential 6.0.15 reaches, one row per product, with what it can do. The same table is on
[network.se7enx.com/databases/](https://network.se7enx.com/databases/) and se7enx.com; all three come from one list of
facts, checked against the code of the main branch on 28 November 2026.

The columns:

- **Data tables**: a [data table connection](../features/6.0/data-tables.md) can make, read and write tables on it.
- **Full site**: the installers put the kernel schema and a site package in it, and the site runs from it.
  "Untested" means the driver and its profile exist and pass their tests without a server, but no site was installed
  on that product here.
- **DFS**: it can hold the file metadata of a DFS cluster (`exp:cluster:enable`).
- **Multi-server cluster**: several web servers serve one site from it.
- **Setup wizard**: offered by the browser installer, and with which PHP extension (`eZSetupDatabaseMap()` in
  `kernel/setup/ezsetupcommon.php`, `kernel/setup/steps/ezstep_database_choice.php`).
- **`exp:install` / kickstarter**: the `--db=` name of the console installer; the kickstarter takes the same databases.
- **xne upgrade tested**: an upgrade of an installed site with xne and an exact rollback of files and database
  ([Upgrading with xne](../guides/upgrading-with-xne.md#databases)).

> **Note:** xne refuses every database it has no verified backup for.

<!-- exp-db-levels:start -->
| Database | Data tables | Full site | DFS | Multi-server cluster | Setup wizard | `exp:install` / kickstarter | xne upgrade tested |
|---|---|---|---|---|---|---|---|
| **Established** | | | | | | | |
| [SQLite 3](../features/6.0/sqlite-database.md) | yes | yes, the default | one machine only (the SQLite backend); a LiteFS cluster keeps its file metadata in a server database | yes, with LiteFS: one primary writes, read replicas on the other nodes, writes forwarded to the primary; Litestream for continuous backup and restore (not a second writer) | yes, preselected (sqlite3) | `sqlite`, the default | yes: Linux and Windows, exact rollback |
| [PostgreSQL](../features/6.0/postgresql-database.md) | yes | yes, the recommended server (13 to 19) | yes | yes, with read replicas | yes (pgsql) | `pgsql` | yes: exact rollback, also of a failed step |
| [MongoDB](../features/6.0/mongodb-database-support.md) | yes | yes, through an adapter (6.0 and later) | yes | yes | yes (mongodb) | `mongodb` | yes: one full proof run, exact rollback |
| [MariaDB](../features/6.0/mariadb-and-mysql-database.md) | yes | yes | yes | yes, with read replicas | yes, as MariaDB / MySQL Improved (mysqli) | `mariadb` | yes: exact rollback, also of a failed step |
| [Oracle](../features/6.0/oracle-database.md) | yes | yes, 19c and later (ezoracle) | yes | yes, with read replicas | yes (oci8) | `oracle` | yes: one full proof run, exact rollback |
| [MySQL](../features/6.0/mariadb-and-mysql-database.md) | yes | yes | yes | yes, with read replicas | yes, as MariaDB / MySQL Improved (mysqli) | `mysql` | yes: the MariaDB driver and path, tested on MariaDB |
| **Side by side on the same database server** | | | | | | | |
| [Odoo](../help/database-support.md#odoo) | no Odoo connector yet: syncing products, customers, orders and stock through Odoo's APIs is planned | yes, side by side: Odoo runs on PostgreSQL, and Exponential runs on the same PostgreSQL server or cluster in its own database | yes, on that PostgreSQL | yes, on that PostgreSQL with its read replicas | yes (pgsql) | `pgsql` | yes, as PostgreSQL: Exponential's own database, exact rollback |
| **SQL Server, Firebird and DuckDB** | | | | | | | |
| [Microsoft SQL Server](../features/6.0/sqlserver-database-driver.md) | yes | yes (2017 to 2025) | yes | yes, Always On read replicas | yes, with sqlsrv or pdo_sqlsrv | `sqlserver` | no: xne refuses it (no verified backup yet) |
| [Azure SQL](../features/6.0/sqlserver-database-driver.md) | yes | yes, the SQL Server driver (Database and Managed Instance; the service is not run in CI) | yes | yes | yes, as Microsoft SQL Server | `sqlserver` | no: xne refuses it (no verified backup yet) |
| [Firebird](../features/6.0/firebird-database-driver.md) | yes | yes (4.0 and 5.0, PHP 8.4 and later) | no | no: one web server | yes, with pdo_firebird | `firebird` | no: xne refuses it (no verified backup yet) |
| [DuckDB](../features/6.0/duckdb-database-driver.md) | yes | yes, small and read-mostly sites (one writer at a time) | no | no: one web server | yes, with ffi and ffi.enable=true | `duckdb` | no: xne refuses it (no verified backup yet) |
| **MySQL protocol** | | | | | | | |
| [TiDB](../features/6.0/mysql-wire-databases.md) | yes | yes (measured on 8.5) | yes (measured) | yes | yes, with mysqli | `tidb` | no: xne refuses it (no verified backup yet) |
| [Vitess / PlanetScale](../features/6.0/mysql-wire-databases.md) | yes | yes, in an unsharded keyspace (measured on Vitess) | yes (measured on Vitess) | yes | yes, with mysqli | `vitess` | no: xne refuses it (no verified backup yet) |
| [SingleStore](../features/6.0/mysql-wire-databases.md) | yes | yes (measured on 10.10) | yes (measured) | yes | yes, with mysqli | `singlestore` | no: xne refuses it (no verified backup yet) |
| [MariaDB Xpand](../features/6.0/mysql-wire-databases.md) | yes, untested | untested (a profile) | untested | untested | yes, with mysqli | `xpand` | no: xne refuses it (no verified backup yet) |
| [Amazon Aurora MySQL](../features/6.0/mysql-wire-databases.md) | yes, untested | untested (a profile) | untested | untested | yes, with mysqli | `aurora` | no: xne refuses it (no verified backup yet) |
| [Percona Server](../features/6.0/mysql-wire-databases.md) | yes | yes (measured on 8.4: kernel tests, site install) | as MySQL, untested | as MySQL, untested | yes, with mysqli | `percona` | no: xne refuses it (no verified backup yet) |
| [Percona XtraDB Cluster](../features/6.0/mysql-wire-databases.md) | yes | yes (measured on 8.4, one node; invisible primary keys for package tables) | as MySQL, untested | writes to one node (Galera), untested | yes, with mysqli | `pxc` | no: xne refuses it (no verified backup yet) |
| [Dolt](../features/6.0/mysql-wire-databases.md) | yes | yes (measured, server 8.0.31) | as MySQL, untested | untested | yes, with mysqli | `dolt` | no: xne refuses it (no verified backup yet) |
| [OceanBase (MySQL mode)](../features/6.0/mysql-wire-databases.md) | yes | yes (measured on CE 4.4; a tenant user) | as MySQL, untested | untested | yes, with mysqli | `oceanbase` | no: xne refuses it (no verified backup yet) |
| [StarRocks](../features/6.0/mysql-wire-databases.md) | yes (measured on 4.1) | no: no transactions over statements, no foreign keys | no | no | no | no | not applicable |
| [Apache Doris](../features/6.0/mysql-wire-databases.md) | yes (measured on 2.1) | no: no transactions over statements, no foreign keys | no | no | no | no | not applicable |
| [Manticore Search](../features/6.0/mysql-wire-databases.md) | yes (measured on 32.1; also a search backend) | no: no databases, no transactions | no | no | no | no | not applicable |
| **PostgreSQL protocol** | | | | | | | |
| [CockroachDB](../features/6.0/postgresql-wire-databases.md) | yes | yes (measured on 25.2) | yes (measured) | yes | yes, with pgsql | `cockroachdb` | no: xne refuses it (no verified backup yet) |
| [YugabyteDB](../features/6.0/postgresql-wire-databases.md) | yes | yes (measured on 2.25) | yes (measured; no lock timeout) | yes | yes, with pgsql | `yugabytedb` | no: xne refuses it (no verified backup yet) |
| [Neon](../features/6.0/postgresql-wire-databases.md) | yes, untested | untested (a PostgreSQL profile) | untested | untested | yes, with pgsql | `neon` | no: xne refuses it (no verified backup yet) |
| [Supabase](../features/6.0/postgresql-wire-databases.md) | yes, untested | untested (a PostgreSQL profile) | untested | untested | yes, with pgsql | `supabase` | no: xne refuses it (no verified backup yet) |
| [Amazon Aurora PostgreSQL](../features/6.0/postgresql-wire-databases.md) | yes | untested (a PostgreSQL profile) | untested | untested | yes, with pgsql | `aurorapostgresql` | no: xne refuses it (no verified backup yet) |
| [Google Cloud Spanner (PostgreSQL dialect)](../features/6.0/postgresql-wire-databases.md) | yes | no | no | no | no | no | not applicable |
| [AlloyDB Omni](../features/6.0/postgresql-wire-databases.md) | yes | yes (measured, PostgreSQL 16.14: kernel tests, site install) | as PostgreSQL, untested | as PostgreSQL, untested | yes, with pgsql | `alloydb` | no: xne refuses it (no verified backup yet) |
| [TimescaleDB](../features/6.0/postgresql-wire-databases.md) | yes (hypertables for data tables) | yes (measured on 2.32 / PostgreSQL 17) | as PostgreSQL, untested | as PostgreSQL, untested | yes, with pgsql | `timescaledb` | no: xne refuses it (no verified backup yet) |
| [Citus / Azure Cosmos DB for PostgreSQL](../features/6.0/postgresql-wire-databases.md) | yes | yes (measured on Citus 14.2, the coordinator; the Azure service untested) | as PostgreSQL, untested | untested | yes, with pgsql | `citus` | no: xne refuses it (no verified backup yet) |
| [QuestDB](../features/6.0/postgresql-wire-databases.md) | yes (measured) | no: no keys, no `DELETE` | no | no | no | no | not applicable |
| [Materialize](../features/6.0/postgresql-wire-databases.md) | yes (measured on 26.52) | no: no keys, no read-write transactions | no | no | no | no | not applicable |
| [RisingWave](../features/6.0/postgresql-wire-databases.md) | yes (measured on 3.1) | no: no sequences, no read-write transactions | no | no | no | no | not applicable |
| [CrateDB](../features/6.0/postgresql-wire-databases.md) | yes (measured on 6.5) | no: no sequences, no transactions | no | no | no | no | not applicable |
| **SQLite family** | | | | | | | |
| [SQLCipher](../features/6.0/sqlite-database.md) | yes | yes (measured, SQLCipher 4.6: an encrypted SQLite file, `SQLiteEncryptionKey`) | as SQLite | as SQLite | yes, as SQLite with the key | `sqlite` | as SQLite, untested with a key |
| [rqlite](../features/6.0/libsql-database-driver.md) | yes | yes (measured on 8.43, three nodes; no interactive transactions) | untested | yes: every node takes writes, forwarded to the leader (measured with three nodes) | yes, with curl | `rqlite` | no: xne refuses it (no verified backup yet) |
| [Cloudflare D1](../features/6.0/libsql-database-driver.md) | a small data table at most, untested | no: one HTTPS request per statement against Cloudflare's API limits | no | no | no: never offered (too few API requests for a site) | `d1` | not applicable |
| **More site databases** | | | | | | | |
| [libSQL server (sqld)](../features/6.0/libsql-database-driver.md) | yes | yes (measured on sqld 0.24) | no | yes: the web servers share the database; the DFS metadata goes in another database | yes, with curl | `libsql` | no: xne refuses it (no verified backup yet) |
| [Turso](../features/6.0/libsql-database-driver.md) | yes, untested | untested (the libSQL driver over HTTPS) | no | as libSQL, untested | yes, with curl | `turso` | no: xne refuses it (no verified backup yet) |
| [IBM Db2](../features/6.0/db2-database-driver.md) | yes | yes (11.5 and 12.1; a site measured on 12.1) | no | no: one web server | yes, with pdo_ibm or ibm_db2 | `db2` | no: xne refuses it (no verified backup yet) |
| [IBM Informix](../features/6.0/informix-database-driver.md) | yes | yes (14.10 and 15; a site measured on 15) | no | no: one web server | yes, with ibm_db2 or pdo_ibm | `informix` | no: xne refuses it (no verified backup yet) |
| [SAP HANA](../features/6.0/hana-database-driver.md) | yes | yes (2.0 SPS 05 and later, HANA Cloud) | no | no: one web server | yes, when SAP's HANA ODBC driver is registered | `hana` | no: xne refuses it (no verified backup yet) |
| [SAP ASE (Sybase)](../features/6.0/ase-database-driver.md) | yes, untested | untested: no server to test against | no | no | no: never offered | `ase` | no: xne refuses it (no verified backup yet) |
| [MonetDB](../features/6.0/columnar-databases.md) | yes | yes, one writer at a time | no | no: one web server | yes, listed last (no PHP extension needed) | `monetdb` | no: xne refuses it (no verified backup yet) |
| **ODBC** | | | | | | | |
| [ODBC: SQL Server, PostgreSQL, MariaDB / MySQL, Db2](../features/6.0/odbc-database-driver.md) | yes | yes (sites installed on SQL Server, MariaDB and PostgreSQL) | SQL Server and PostgreSQL over PDO_ODBC; MariaDB / MySQL through mysqli | as the dialect | yes, with pdo_odbc or odbc | `odbc` with `--db-dialect` | PostgreSQL and MariaDB / MySQL as that engine (unit tests); SQL Server and Db2 refused |
| [Any other database with an ODBC driver](../features/6.0/odbc-database-driver.md) | yes | no | no | no | no | no | not applicable |
| [Exasol](../features/6.0/odbc-platforms.md) | yes (measured on 2026.1 with Exasol ODBC 25.2) and exp:odbc:import | no: a warehouse | no | no | no | no | not applicable |
| [Databricks](../features/6.0/odbc-platforms.md) | yes, the dialect measured on a Spark 3.5 Thrift server (Simba Spark ODBC 2.9, PHP's odbc extension); a SQL Warehouse untested | no: a warehouse | no | no | no | no | not applicable |
| [Snowflake, BigQuery, Teradata, OpenEdge, FileMaker, Ingres](../features/6.0/odbc-platforms.md) | yes, untested (a dialect each; accounts or licences needed) | no | no | no | no | no | not applicable |
| **MongoDB protocol** | | | | | | | |
| [FerretDB](../features/6.0/mongodb-wire-databases.md) | yes | yes (measured on FerretDB 2.7 over PostgreSQL with DocumentDB) | as MongoDB, untested | as MongoDB, untested | yes, with mongodb | `ferretdb` | no: xne refuses it (no verified backup yet) |
| [Amazon DocumentDB](../features/6.0/mongodb-wire-databases.md) | yes, untested | untested: no emulator; data tables expected | untested | untested | yes, with mongodb | `documentdb` | no: xne refuses it (no verified backup yet) |
| [Azure Cosmos DB for MongoDB](../features/6.0/mongodb-wire-databases.md) | yes, untested | untested: the emulator no longer starts; request units: data tables expected, vCore: a site expected | untested | untested | yes, with mongodb | `cosmosdb`, `cosmosdbvcore` | no: xne refuses it (no verified backup yet) |
| **Data tables and import** | | | | | | | |
| [ClickHouse](../features/6.0/columnar-databases.md) | yes | no: no enforced keys, no transactions | no | no | no | no | not applicable |
| [Apache Cassandra](../features/6.0/cassandra-scylladb-driver.md) | yes (and exp:cassandra:import) | no: no joins | no | no | no | no | not applicable |
| [ScyllaDB](../features/6.0/cassandra-scylladb-driver.md) | yes (and exp:cassandra:import) | no: no joins | no | no | no | no | not applicable |
| [Couchbase](../features/6.0/couchbase-driver.md) | yes (and exp:couchbase:import) | no (measured: too slow) | no | no | no | no | not applicable |
| [Apache CouchDB](../features/6.0/couchdb-driver.md) | yes (and exp:couchdb:import) | no (measured: no SQL) | no | no | no | no | not applicable |
| [Microsoft Access](../features/6.0/ms-access-support.md) | on Windows; exp:access:import everywhere | no (measured) | no | no | no | no | not applicable |
| [Neo4j, ArangoDB, SurrealDB](../features/6.0/graph-databases.md) | yes (measured on Neo4j 5.26, ArangoDB 3.12, SurrealDB 4.0) and exp:neo4j:import ... | no | no | no | no | no | not applicable |
| [Amazon Neptune](../features/6.0/graph-databases.md) | yes, untested (openCypher; AWS only) and exp:neptune:import | no | no | no | no | no | not applicable |
| [Amazon DynamoDB, Google Firestore and Datastore, Azure Cosmos DB (NoSQL)](../features/6.0/cloud-nosql-import.md) | import only (measured against their emulators; the services untested) | no | no | no | no | no | not applicable |
| [Redis, Valkey, RethinkDB, RavenDB, Riak KV](../features/6.0/key-value-imports.md) | import only (measured on Redis 7.4, Valkey 8.1, RethinkDB 2.4, RavenDB 6.2; Riak untested here) | no | no | no | no | no | not applicable |
<!-- exp-db-levels:end -->

Each name links to the page of its driver, with the requirements, the PHP extension, the settings, an install
example, the limits and the tested versions. Products being verified on the drivers that exist, and the databases
that need new driver work, are in [Planned databases](#planned-databases-with-what-each-would-take).

## Choose a database

The seven primary databases follow, one by one, in the official order. Every database is described with the same
parts, in the same order: **Status**, **Versions**, **PHP extension**, **Settings**, **Installers** and **Limits**,
with clustering and setup notes where the database has them.

### The supported databases, in order

> **Note:** Supported databases (Exponential 6.0.x), in order of preference: 1. SQLite 3 (the default) ·
> 2. PostgreSQL · 3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL · 7. Microsoft SQL Server and Azure SQL.

This is the project's official order for Exponential 6.0.x. It is the order in which the databases are recommended,
documented and listed throughout the documentation. All seven are supported: every one of them has a driver in the
kernel or in a shipped extension, a path in the command-line installers and a DFS cluster backend in the kernel.
The sections that follow take them one by one, in this order. The seven side by side:

| | 1. SQLite 3 | 2. PostgreSQL | 3. MongoDB | 4. MariaDB | 5. Oracle | 6. MySQL | 7. SQL Server |
|---|---|---|---|---|---|---|---|
| `DatabaseImplementation` | `sqlite3` | `ezpostgresql` | `mongodb` | `ezmysqli` | `ezoracle` | `ezmysqli` | `sqlserver` |
| Driver class | `eZSQLite3DB` | `eZPostgreSQLDB` | `expMongoDB` | `eZMySQLiDB` | `eZOracleDB` | `eZMySQLiDB` | `expSQLServerDB` |
| PHP extension | `sqlite3` | `pgsql` | `mongodb` + library `mongodb/mongodb` | `mysqli` | `oci8` | `mysqli` | `sqlsrv`, `pdo_sqlsrv`, `pdo_odbc` or `pdo_dblib` |
| Database server | none (one file) | yes | yes | yes | yes | yes | yes |
| Installer default | yes | no | no | no | no | no | no |
| Setup wizard | yes | yes | yes (slow step) | yes | yes | yes | yes (with `sqlsrv` or `pdo_sqlsrv`) |
| `exp:install --db=` | `sqlite` (default) | `pgsql` | `mongodb` | `mariadb` | `oracle` | `mysql` | `sqlserver` |
| Several web servers on one database | no (yes with LiteFS: one writer, read replicas) | yes | yes | yes | yes | yes | yes |
| Character set | UTF-8 | `UTF8` | UTF-8 (BSON) | `utf8mb4` | `AL32UTF8` | `utf8mb4` | UTF-8 collation (`_UTF8`, 2019 and later) or `NVARCHAR` |
| Schema update files | `update/database/sqlite/` | `update/database/postgresql/` | none (no SQL) | `update/database/mysql/` | in `ezoracle` | `update/database/mysql/` | none yet (the schema is `kernel/sql/sqlserver/`) |
| Tested in the project's CI | driver unit tests | yes (PostgreSQL 13, 15, 18 and 19) | adapter unit tests; the migrations' live tests on MongoDB 7 | no | the DFS backend only | yes (MySQL 8.0) | yes (2017, 2019, 2022, 2025; LocalDB on Windows) |
| DFS cluster metadata backend (several web servers) | one machine only: in the kernel (`expDFSFileHandlerSQLiteBackend`) for a one-node cluster and tests | yes, in the kernel (`expDFSFileHandlerPostgresqlBackend`, PostgreSQL 13-19 in CI) | yes, in the kernel (`expDFSFileHandlerMongoDBBackend`, MongoDB 5.0 and later) | yes, in the kernel (MySQLi backend) | yes, in the kernel (`expDFSFileHandlerOracleBackend`, Oracle 12.1 and later) | yes, in the kernel (MySQLi backend) | yes, in the kernel (`expDFSFileHandlerSQLServerBackend`, SQL Server 2017 and later, Azure SQL) |

The settings examples in the sections below use placeholder names and passwords; put your own values in your
override file (`settings/override/site.ini.append.php`) and never commit that file. Every key is explained in
[9.1 How Exponential chooses a database driver](../install/09-databases.md#91-how-exponential-chooses-a-database-driver),
and every alias of `DatabaseImplementation` is listed in
[The settings: DatabaseSettings in site.ini](#the-settings-databasesettings-in-siteini).

### 1. SQLite 3, the default

**Status.** Supported, and the default. The setup wizard preselects it, `exp:install` uses it when no `--db` is
given, and the kickstarter's template names it first. It needs no database server: the whole content repository is
one file below `var/storage/sqlite3/`, opened by the driver `eZSQLite3DB`. No server process, no network, no user
accounts to manage. With the driver Exponential ships it is a full production database for a site served from one
machine.

**Versions.** SQLite **3.33** or later: the driver rewrites MySQL's `UPDATE ... JOIN` into `UPDATE ... FROM`, which
SQLite has from 3.33 (`eZSQLite3DB::rewriteJoinedUpdate()`). Seen working: library 3.34.1 in PHP 8.5 on the
development server, and the SQLite library of the CI images (version not pinned).

**PHP extension.** `sqlite3`, bundled with PHP; RHEL family `php-pdo` (it also carries `pdo_sqlite`), Debian and
Ubuntu `php<version>-sqlite3`. `pdo_sqlite` is not needed by the kernel; the Exponential Platform installers use it.

**Settings.**

```ini
[DatabaseSettings]
DatabaseImplementation=sqlite3
# a plain name lives in var/storage/sqlite3/; a name starting with / is an absolute path
Database=exponential.db
# seconds a transaction waits for the writers ahead of it; keep it below the web server's request timeout
SQLiteTransactionWait=25
# PRAGMAs over the driver's defaults, one name=value per line (empty keeps the defaults)
SQLitePragmas[]
```

**Installers.** The setup wizard lists it first and preselects it (`settings/setup.ini`,
`[DatabaseSettings] DefaultType=sqlite3`) and proposes `sqlite.db`; the kickstarter takes `Type=sqlite3` (the default in
`kickstart.ini-dist`); `exp:install --db=sqlite` (the default; also `sqlite3`) writes the file `exponential.db`.

**What the driver adds to SQLite.** Write-ahead logging (WAL), so page views keep reading while an editor publishes;
connection PRAGMAs chosen for a web server (`synchronous=NORMAL`, a 64 MB page cache, a 256 MB memory map, a
5-second busy timeout); the functions SQLite lacks (`md5()`, the `BIT_OR` and `BIT_AND` aggregates the content engine
uses for language masks); a rewrite of MySQL's `UPDATE ... JOIN`; and, since 6.0.15, a **write queue**: every
transaction takes an exclusive lock on `<database>.writer-lock` and then runs `BEGIN IMMEDIATE`, so concurrent
publishes wait their turn (up to `SQLiteTransactionWait` seconds, default 25) instead of failing with "database is
locked". MySQL-only session statements (`SET NAMES`, `SET FOREIGN_KEY_CHECKS` and similar) are accepted and ignored.

**When it fits.** One machine, or several with LiteFS (below), any number of readers, an editorial team. The
project's own load tests had concurrent readers scale with the number of processes and 16 concurrent writers
complete without errors, queued. Choose a database server instead when more than one machine must write the database
at the same time (WAL needs shared memory on one host, so a network file system is not a substitute), when many
editors publish large changes at the same moment all day, or when you need replication or database-level users and
grants.

**Files and permissions.** The database is four files: the database, `-wal`, `-shm` and `.writer-lock`. Every process
that uses the site (the web server's PHP, Velocity's workers, cronjobs, console commands) must be able to write the
directory and the files; give them one common group, the directory mode `2775` and a umask of `0002`. Never serve the
directory over HTTP (the shipped rewrite rules do not).

**Clustering.** A one-node DFS cluster (the PHP servers of one host on one share) can keep its metadata in SQLite with
the kernel's `expDFSFileHandlerSQLiteBackend`, the tables of `kernel/sql/sqlite/cluster_dfs_schema.sql` and the gateway
`dfssqlite`; `exp:cluster:enable` sets it up on a SQLite site. Several web servers cannot share a SQLite file safely:
[Clustering on SQLite](../features/6.0/sqlite-dfs-cluster.md).

**Several servers.** One SQLite site can run on several nodes with LiteFS: one node is the primary and the only
writer, the others hold read-only replicas that LiteFS keeps current, and Exponential Velocity forwards every
request that may write from a replica to the primary. Litestream adds a continuous copy to object storage or
another server, for backup and restore to a point in time; it is not a second writer. The storage files still need
the DFS, with the file metadata in a server database:
[Several servers: LiteFS and Litestream](../features/6.0/sqlite-database.md#several-servers-litefs-and-litestream).

**Limits.** One writer at a time (queued), on one host or on the LiteFS primary; no replication of its own (LiteFS
and Litestream add it); access control is the file system's.

**Details.** The full treatment, with every PRAGMA, the queue's behavior under load, monitoring and maintenance
(`ANALYZE`, `VACUUM`, the WAL file), is
[9.2 SQLite 3: a production database in one file](../install/09-databases.md#92-sqlite-3-a-production-database-in-one-file).
The task-oriented introduction is [SQLite database support](../features/6.0/sqlite-database.md), the driver
specification [The SQLite3 database driver](../specifications/6.0/sqlite3-database-driver.md).

### 2. PostgreSQL

**Status.** Supported, and the recommended database server: strict SQL, row-level locking, replication and
point-in-time recovery of its own, and it is tested in CI on every push. The driver is `eZPostgreSQLDB` on the PHP
extension `pgsql`.

**Versions.** PostgreSQL **13** or later: the installer creates `pgcrypto`, a trusted extension from PostgreSQL 13 on.
From 15 on the site's user must own the database. Seen working: 13.23 on the development server; 13, 15, 18 and 19 in
CI (every suite), 13 to 19 for the DFS cluster backend; 18.7 and 19.0 also checked for install, upgrade backup, the
database stage of the upgrade, the MySQL to PostgreSQL conversion and the read replica.

**PHP extension.** `pgsql`, bundled with PHP; `php-pgsql`, `php<version>-pgsql`.

**Settings.**

```ini
[DatabaseSettings]
DatabaseImplementation=ezpostgresql
Server=localhost
Port=5432
User=exponential
Password=<the password>
Database=exponential
UsePersistentConnection=disabled
```

**Installers.** The setup wizard prefills port 5432 and user `postgres`, and creates `pgcrypto` or tells you how; the
kickstarter takes `Type=pgsql` (`postgresql` accepted); `exp:install --db=pgsql` (also `postgresql`, `postgres`).

**Create the database.** Make the site's user the **owner** of the database (from PostgreSQL 15 on, other users may
no longer create tables in its `public` schema):

```bash
sudo -u postgres createuser --pwprompt exponential
sudo -u postgres createdb --owner=exponential --encoding=UTF8 --template=template0 exponential
```

**pgcrypto.** The driver computes MD5 with the built-in `md5()` of PostgreSQL; before 6.0.15 it used `digest()` from
`pgcrypto`, and the installer still asks for that extension. It runs
`CREATE EXTENSION IF NOT EXISTS pgcrypto`; as a trusted extension (PostgreSQL 13 and later) the database owner may
create it. If the server lacks it, install your distribution's PostgreSQL contrib package and create it as the owner
or a superuser. The wizard's message when it is missing reads "The 'digest' function is not available in your
database, and Exponential cannot run without it."

**Sequences.** Auto-increment columns use sequences named `<table>_<column>_seq`. After loading data with explicit
ids, correct them (`SELECT setval('ezcontentobject_id_seq', (SELECT max(id) FROM ezcontentobject));`); the schema
installer does this itself after it loads data.

**Clustering.** A site on several web servers can keep its DFS cluster metadata in PostgreSQL 13 or later with the
kernel's `expDFSFileHandlerPostgresqlBackend`, the tables of `kernel/sql/postgresql/cluster_dfs_schema.sql` and the
gateway `dfspostgresql`, with no extension. It refactors and integrates the ezpostgresqlcluster extension by eZ
Systems (GPL-2.0) and 7x's fork of it: [Clustering on PostgreSQL](../features/6.0/postgresql-dfs-cluster.md), with
example configurations for PostgreSQL and MySQL/MariaDB. Reads can go to replicas
([Read replicas](../bc/6.0/postgresql-read-replica.md)).

**Limits.** None specific to Exponential's own code. Extension code written for MySQL (backtick quoting, MySQL-only
`SET` statements) fails here; see [cross-engine notes](../install/09-databases.md#98-cross-engine-notes).

**Details.** [9.4 PostgreSQL](../install/09-databases.md#94-postgresql) and
[PostgreSQL](../features/6.0/postgresql-database.md).

### 3. MongoDB

**Status.** Supported through an adapter that translates the kernel's SQL-shaped calls into MongoDB operations. It is
the choice for organizations standardized on MongoDB; read its [limits](#mongodb-limits) before you choose it. The
adapter `expMongoDB` works on the PHP extension `mongodb` and the library's `MongoDB\Client`, and translates the
kernel's calls into `find`, `aggregate`, insert, upsert and delete operations. MongoDB arrived with 6.0.14; its schema
handler is `expMongoSchema` (`settings/dbschema.ini`, type `mongo`).

**Versions.** MongoDB **6.0** server or later, PHP **8.2** or later, PHP `mongodb` extension **1.18** or later
([MongoDB as the database](../features/6.0/mongodb-database-support.md)). Seen working: server 8.3.13 with extension
2.3.3 on PHP 8.5 on the development server.

**PHP extension.** `mongodb` (PECL) and the Composer library `mongodb/mongodb`: `pecl install mongodb` or
`php-pecl-mongodb`; the library with `composer require mongodb/mongodb` (`composer.json` only suggests it). CI
installs `mongodb/mongodb` `^1.21 || ^2.0`.

**Settings.**

```ini
[DatabaseSettings]
DatabaseImplementation=mongodb
Server=localhost
Port=27017
# required, also on a server without access control
User=exponential
Password=<the password>
Database=exponential
```

**Installers.** The setup wizard offers it, but its configuration step can take one to three minutes, so raise
PHP-FPM's `request_terminate_timeout` or use the console; the kickstarter takes `Type=mongodb`;
`exp:install --db=mongodb` (also `mongo`).

**Create the user** in the site's own database (the adapter always puts `<user>:<password>@` into the connection URI,
and MongoDB uses the database in the URI as the authentication database):

```bash
mongosh --eval '
  db.getSiblingDB("exponential").createUser({
    user: "exponential",
    pwd: passwordPrompt(),
    roles: [ { role: "readWrite", db: "exponential" }, { role: "dbAdmin", db: "exponential" } ]
  })'
```

**After installing,** create the indexes the kernel's queries rely on
(`mongosh "mongodb://exponential@localhost:27017/exponential" --file bin/mongodb/create_indexes.js`), then run the
cronjobs once to build the search index.

**Clustering.** A site on one or several web servers can keep its DFS cluster metadata in MongoDB 5.0 or later with
the kernel's `expDFSFileHandlerMongoDBBackend`, the collections of `kernel/sql/mongodb/cluster_dfs_schema.json` and the
gateway `dfsmongodb`, on a single server or a replica set, with only the PHP extension; `exp:cluster:enable` sets it up
on a MongoDB site: [Clustering on MongoDB](../features/6.0/mongodb-dfs-cluster.md).

**Details.** [9.5 MongoDB](../install/09-databases.md#95-mongodb).

#### MongoDB limits

From [MongoDB: limits and operations](database-administrators/mongodb-limits-and-operations.md):

- SQL the adapter cannot translate into MongoDB operations (joins, `GROUP BY` with `HAVING`, `UNION`, sub-selects)
  is answered by its **SQL fallback** since 6.0.15: the collections the statement names are copied into an
  in-memory SQLite database and the statement runs there (`site.ini [DatabaseSettings] MongoSQLFallback`, on by
  default; it needs PHP's `sqlite3`). A collection with more documents than `MongoSQLFallbackMaxRows` (200000) is
  not copied, and such a statement, like a write that needs a join, is refused and logged.
- The kernel's features, the admin views, `eztags`, the cronjobs and the installers give the same results as on
  the SQL engines ([Engine parity, measured](#engine-parity-measured)).
- The SQL query cache does not apply.
- There are no SQL update files. The upgrade check compares collections instead of tables and prints the `mongosh`
  commands that create the missing ones.

### 4. MariaDB

**Status.** Supported. MariaDB runs on the same driver as MySQL, `eZMySQLiDB`, on the PHP extension `mysqli`, and it
is the MySQL-compatible server the project prefers. Everything in [6. MySQL](#6-mysql) applies; this section lists
what differs.

**Versions.** A release your vendor still supports, with `utf8mb4` and InnoDB. Seen working: MariaDB 10.5.29 on the
development server; in CI, 11.4 (a whole site over ODBC) and 11.8 (the container image, nightly).

**PHP extension.** `mysqli`, bundled with PHP (mysqlnd); `php-mysqlnd`, `php<version>-mysql`.

**Settings.** The same for MariaDB and MySQL:

```ini
[DatabaseSettings]
DatabaseImplementation=ezmysqli
Server=localhost
# empty: 3306
Port=
User=exponential
Password=<the password>
Database=exponential
# a Unix socket instead of host and port
Socket=disabled
Charset=utf-8
UsePersistentConnection=disabled
```

**Installers.** The setup wizard offers it as "MariaDB / MySQL Improved" and checks that the database is UTF-8; the
kickstarter takes `Type=mysqli` (`mysql` accepted); `exp:install --db=mariadb` (the same as `--db=mysql`).

**Create the database** in `utf8mb4` with an InnoDB default, as for MySQL. In MariaDB, as in MySQL, the connection
name `utf8` means the three-byte `utf8mb3`; see [Character sets and collations](#character-sets-and-collations).
Backups are made with `mariadb-dump` (or the older name `mysqldump`) `--single-transaction`.

**Limits.** As MySQL. CI installs a whole site on MariaDB 11.4 over ODBC on every push (job ODBC, dialect `mysql`)
and a site in the container image on MariaDB 11.8 every night; the native `mysqli` test suites run on MySQL 8.0,
which exercises the same driver.

**Details.** [9.3 MySQL and MariaDB](../install/09-databases.md#93-mysql-and-mariadb) and
[MariaDB and MySQL](../features/6.0/mariadb-and-mysql-database.md).

### 5. Oracle

**Status.** Supported through the `ezoracle` extension, which `composer.json` requires (`~2.3.15`; 2.3.15 at the time
of writing), so it is in `extension/ezoracle` in every installation; it is activated only for sites that use Oracle.
The extension provides the driver `eZOracleDB`, the schema handler `eZOracleSchema`, console commands
(`ext:ezoracle:<name>`) and cronjobs. Exponential 6.0.15 or later is needed: earlier versions do not offer Oracle in
the installers.

**Versions.** Oracle Database **19c** or later, in the character set `AL32UTF8`: the driver uses `STANDARD_HASH` and
`OFFSET`/`FETCH`; 11g and older are not supported. Seen working: Oracle AI Database 26ai Free (23.26) with oci8 3.4.1
and Instant Client 23.26 on PHP 8.5.

**PHP extension.** `oci8` (PECL): PECL oci8 3.4 for PHP 8.4 and 8.5, 3.2 for PHP 8.1 to 8.3, built against an Oracle
client (the Instant Client is enough; `ORACLE_HOME` is not needed with it); from EPEL, Remi or your vendor.

**Settings.**

```ini
[DatabaseSettings]
DatabaseImplementation=ezoracle
User=exponential
Password=<the password>
# the connect string: Easy Connect host:port/service_name, a TNS alias or a full descriptor;
# Server and Port are not used by this driver
Database=127.0.0.1:1521/FREEPDB1
Charset=utf-8

[ExtensionSettings]
ActiveExtensions[]=ezoracle
```

**Installers.** The setup wizard offers it when `oci8` is loaded and `extension/ezoracle` is present, and activates
the extension for the new site; the kickstarter takes `Type=oci8` (`oracle` accepted), with the connect string in
`Database`; `exp:install --db=oracle` (also `oci8`, `ezoracle`), where `--db-name` is the service name (default
`FREEPDB1`).

**The database user** may create sessions, tables, views, triggers, sequences and procedures.
`php extension/ezoracle/bin/php/ora-grant.php` prints the grants for a DBA to run.

**Connections.** `ezoracle.ini [ConnectionSettings]` adds persistent connections, Database Resident Connection
Pooling (DRCP, so hundreds of PHP workers share a pool of server processes), retries, failover, call timeouts and
session tracing. Every feature is off by default. When the settings come from a site extension instead of
`settings/override/`, list that extension **before** `ezoracle` in `ActiveExtensions[]`.

**Oracle's own behavior to know.** Oracle stores `''` as NULL (`OracleEmptyStringForNull=enabled` returns `''` for
text columns); it compares strings case-sensitively (`OracleCaseInsensitive=enabled` with linguistic indexes from
`ext:ezoracle:ci-indexes --create`); and it rejects `AS` before a table alias.

**New in 6.0.15.** The driver sends a comparison with the empty string as `IS NULL` / `IS NOT NULL` (Oracle keeps
`''` as NULL, and on a CLOB column the comparison failed with ORA-22848), the search index is written in batches
on Oracle too (an installation of the demo site takes about a third less time), and rows of extension data files
reach the columns Oracle renames (`ezurl_object_link.contentobject_attr_version`).

**Clustering.** A site on several web servers can keep its DFS cluster metadata in Oracle 12.1 or later with the
kernel's `expDFSFileHandlerOracleBackend`, the tables of `kernel/sql/oracle/cluster_dfs_schema.sql` and the gateway
`dfsoracle`, with only `oci8`; it replaces the `ezoracle` extension's cluster backend, whose table
`cluster_dfs_schema_upgrade.sql` upgrades, and `exp:cluster:enable` sets it up on an Oracle site:
[Clustering on Oracle](../features/6.0/oracle-dfs-cluster.md).

**Limits.** Oracle is not in the project's CI apart from its DFS backend; Oracle-only tests in the kernel suite skip
on other engines; the [engine parity check](#engine-parity-measured) is run by hand against Oracle AI Database 26ai
Free. The SQL query cache applies. Oracle, like PostgreSQL, sorts NULL after every value in ascending order where
MySQL and SQLite sort it first, so a list sorted by a column that is often empty can come out in another order.

**Details.** [9.6 Oracle 19c and later](../install/09-databases.md#96-oracle-19c-and-later-ezoracle),
[Oracle](../features/6.0/oracle-database.md), and the extension's `README.md` and `INSTALL` in `extension/ezoracle/`.

### 6. MySQL

**Status.** Supported on the same driver as MariaDB, `eZMySQLiDB` on `mysqli`, and tested in CI. MySQL is the engine
most third-party extensions were originally written against. It is last in the order of the established databases,
not because it works less well, but because the project recommends the others first for new sites.

**Versions.** A release your vendor still supports, with `utf8mb4` and InnoDB. Seen working: MySQL 8.0 in CI.

**PHP extension.** `mysqli`, bundled with PHP (mysqlnd); `php-mysqlnd`, `php<version>-mysql`.

**Settings.** The same as for [MariaDB](#4-mariadb) (`DatabaseImplementation=ezmysqli`).

**Installers.** The setup wizard offers it as "MariaDB / MySQL Improved"; the kickstarter takes `Type=mysqli`
(`mysql` accepted); `exp:install --db=mysql` (also `mysqli`).

**Create the database and the user.** No global privilege is needed:

```sql
CREATE DATABASE exponential CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'exponential'@'localhost' IDENTIFIED BY '<a strong password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, INDEX, ALTER,
      LOCK TABLES, CREATE TEMPORARY TABLES
   ON exponential.* TO 'exponential'@'localhost';
```

**InnoDB.** The installer creates InnoDB tables when the server offers them; transactions need InnoDB.
`php bin/php/ezconvertmysqltabletype.php --list` lists the table types of an older installation, `--newtype=InnoDB`
converts them.

**Read replicas.** `UseSlaveServer=enabled` with `SlaveServerArray[]` and the related keys sends reads to a replica
chosen at random per request; writes go to `Server`. Since 6.0.15 PostgreSQL, MySQL, MariaDB and Oracle (ezoracle)
follow one rule: only plain SELECTs of anonymous GET/HEAD requests that have written nothing, and only from a replica
that is current, so an edit is never read back stale; SQLite has no replica
([Read replicas](../bc/6.0/postgresql-read-replica.md)).

**Clustering.** Any number of web servers keep their DFS metadata with the MySQLi backend in the kernel, the default
backend.

**Limits.** The connection character set `utf-8` maps to MySQL's `utf8` (three bytes), so characters outside the
Basic Multilingual Plane, such as emoji, cannot pass through the connection even when the tables are `utf8mb4`.

**Details.** [9.3 MySQL and MariaDB](../install/09-databases.md#93-mysql-and-mariadb) and
[MariaDB and MySQL](../features/6.0/mariadb-and-mysql-database.md).

### 7. Microsoft SQL Server and Azure SQL

<a id="microsoft-sql-server-possible-with-additional-work"></a>

**Status.** Supported (new in 6.0.15). SQL Server and Azure SQL run on the kernel's own driver, `expSQLServerDB`
(`DatabaseImplementation=sqlserver`; `mssql` and `sqlsrv` name the same driver), written anew under the GPL, on Linux
and on Windows, with its schema handler `expSQLServerSchema`, the kernel schema in `kernel/sql/sqlserver/`, installer
entries and a DFS cluster backend. It is the choice for organizations standardized on Microsoft's database.

**Versions.** SQL Server **2017**, 2019, 2022 and 2025 (the driver uses `STRING_AGG`, `TRIM` and `CONCAT_WS`), Azure SQL
Database and Azure SQL Managed Instance (transient errors are retried). SQL Server 2016 and older connect with a
warning and are not supported; Azure SQL Edge, which Microsoft retired, is not supported. Seen working: 2022 CU28 on
the development server; 2017, 2019, 2022 and 2025 in CI.

**PHP extension.** Microsoft's `sqlsrv` (recommended) or `pdo_sqlsrv` (PECL), PHP's `pdo_odbc` with Microsoft's ODBC
Driver 17 or 18, or `pdo_dblib` over FreeTDS; `[SQLServerSettings] Layer=auto` takes the first one that is loaded.
Microsoft ships packages for Linux and DLLs for Windows; `pdo_odbc` and `pdo_dblib` ship with PHP
([layers](../features/6.0/sqlserver-database-driver.md#supported-servers-and-php-layers)).

**Settings.** From the [driver's page](../features/6.0/sqlserver-database-driver.md), which lists every key of
`[SQLServerSettings]`:

```ini
[DatabaseSettings]
DatabaseImplementation=sqlserver
Server=sql1.example.com
Port=1433
User=exponential
Password=<the password>
Database=site
```

**Installers.** Create the database first (a UTF-8 collation, `READ_COMMITTED_SNAPSHOT`). The setup wizard offers it
when `sqlsrv` or `pdo_sqlsrv` is loaded and prefills port 1433 and user `sa`; the kickstarter takes `Type=sqlserver`
(`mssql`, `sqlsrv` accepted), with `Encrypt` and `TrustServerCertificate`; `exp:install --apply --db=sqlserver` (also
`mssql`, `sqlsrv`) takes `--db-encrypt` and `--db-trust-server-certificate`. Measured on SQL Server 2022: 16 steps, no
errors, 323 content objects.

**Clustering.** `expDFSFileHandlerSQLServerBackend` keeps the DFS metadata on SQL Server or Azure SQL for any number
of web servers; `exp:cluster:enable --backend=sqlserver` makes a one-node cluster. Read replicas are Always On
availability groups with `ApplicationIntent=ReadOnly`.

**Tested.** On every push, on SQL Server 2017, 2019, 2022 and 2025 with `sqlsrv`, `pdo_sqlsrv` and `pdo_odbc` and
PHP 8.1 to 8.5, and on SQL Server LocalDB on Windows.

**Limits.** There are no schema update files yet (the schema is `kernel/sql/sqlserver/`), and xne refuses it for
upgrades: there is no verified backup of it yet.

**Details.** [Microsoft SQL Server driver](../features/6.0/sqlserver-database-driver.md) and
[Clustering on SQL Server](../features/6.0/sqlserver-dfs-cluster.md).

### Odoo

[Odoo](https://www.odoo.com/) is an ERP that runs on PostgreSQL, and Exponential runs side by side with it: on the
same PostgreSQL server or cluster, in a database of its own, with the same backups and the same replication. What
PostgreSQL gives Exponential, it gives it next to Odoo: a full site, the DFS metadata, read replicas
(`UseSlaveServer`) and upgrades with xne and an exact rollback of Exponential's own database. Install Exponential
with the PostgreSQL driver (`--db=pgsql`, or PostgreSQL in the setup wizard) and a new database and user on the
server Odoo uses.

> **Attention:** Never install Exponential into Odoo's database. Give it a database and a user of its own.

There is no Odoo connector in Exponential yet: syncing products, customers, orders and stock between the two through
Odoo's XML-RPC and JSON-RPC APIs and Exponential's REST and GraphQL APIs is planned.

## Other site databases

These databases hold a whole site too. They were added in 6.0.15 and are not part of the official order above. Every
driver on this page is on the main branch and ships with 6.0.15; none is in development any more.

### Firebird

**Status.** A full site database on the kernel's `expFirebirdDB`, tested on every push against both versions. There
is no DFS cluster backend for it yet and no read replicas: a site on Firebird runs on one web server.

**Versions.** Firebird **4.0** and 5.0 (4.0 for names over 31 characters and `CRYPT_HASH()`). Seen working: 4.0 and
5.0.4 in CI.

**PHP extension.** `pdo_firebird` of **PHP 8.4 or later**, bundled with PHP; it needs Firebird's client library
(`libfbclient2`; `firebird-dev` to build PHP with it). The `pdo_firebird` of PHP 8.3 and older keeps a transaction
open in autocommit mode and is refused.

**Settings.** `DatabaseImplementation=firebird` (alias `fb`).

**Installers.** The setup wizard offers it when `pdo_firebird` is loaded; the kickstarter takes `Type=firebird`
(`fb`, `pdo_firebird` accepted); `exp:install --db=firebird` (also `fb`), default port 3050 and user `SYSDBA`. The
database must exist (`PAGE_SIZE 16384`, UTF8).

**Limits and details.** [Firebird driver](../features/6.0/firebird-database-driver.md).

### DuckDB

**Status.** Keeps a whole site in one file, reached through PHP's FFI extension. DuckDB lets one process write at a
time, so it suits small and read-mostly sites, single editors, build and demo sites; there is no DFS cluster on it.

**Versions.** DuckDB **1.5** (the stable C API) and 2.0. Seen working: 1.5.6 and 2.0.1 in CI.

**PHP extension.** `ffi` (bundled with PHP: `php-ffi`, `php<version>-ffi`) with DuckDB's C library `libduckdb`
(`libduckdb.so` from DuckDB's releases; `[DuckDBSettings] Library`). `ffi.enable=true` is needed in the web PHP's
pool: PHP's default `preload` allows FFI on the command line only.

**Settings.** `DatabaseImplementation=duckdb`; `Database` is the file.

**Installers.** The setup wizard offers it when `ffi` may be used (`ffi.enable=true`) and `libduckdb` is found, and
asks only for a file name (default `exponential.duckdb` in `var/storage/duckdb`); the kickstarter takes
`Type=duckdb`; `exp:install --db=duckdb`, where `--db-name` is the file (default
`var/storage/duckdb/exponential.duckdb`).

**Limits and details.** [DuckDB driver](../features/6.0/duckdb-database-driver.md),
[what works and what does not](../features/6.0/duckdb-database-driver.md#what-works-and-what-does-not).

### libSQL, Turso and rqlite

**Status.** A site's database on a libSQL server (`sqld`) or in Turso's cloud, reached over the server's HTTP API.
libSQL is a fork of SQLite: the driver `expLibSQLDB` is the SQLite driver with an HTTP transport, the SQL and the
schema are SQLite's. Unlike a SQLite file, the database can be shared by several web servers; there is no DFS backend
on it, so the DFS metadata goes in another database. Turso is **untested**. rqlite runs on a driver of the same
family (`expRqliteDB`): a site was measured on 8.43 with three nodes, without interactive transactions, and every node
takes writes, forwarded to the leader.

**Versions.** sqld **0.22** or later (Hrana 3; older servers in Hrana 2). Seen working: sqld 0.24.33 (SQLite 3.47.0)
in CI.

**PHP extension.** `curl` (`php-curl`, `php<version>-curl`), or `allow_url_fopen=On` without it; PHP's `sqlite3` is
not needed for a site on a libSQL server.

**Settings.** `DatabaseImplementation=libsql` (alias `sqld`), `turso` or `rqlite`.

**Installers.** The setup wizard offers libSQL when `curl` is loaded, with a mode (a server, or the embedded file mode
in `var/storage/sqlite3`), a URL, TLS, a CA file and the auth token, and Turso after it; the kickstarter takes
`Type=libsql` (`sqld` accepted) or `turso`, with `URL` and `TLS`, and `Password` as the auth token;
`exp:install --db=libsql` or `turso` takes `--db-url` and `--db-tls`, port 8080 (443 for turso). The server's
database is emptied first.

**Limits and details.** [libSQL and Turso driver](../features/6.0/libsql-database-driver.md),
[what works and what does not](../features/6.0/libsql-database-driver.md#what-works-and-what-does-not).

### IBM Db2 and IBM Informix

**Status.** The kernel's `expDb2DB` and `expInformixDB` reach their servers over IBM's PECL extensions, tested on every
push against both versions of each. A whole site installs and runs on both (Db2 12.1 and Informix 15, measured).
There is no DFS cluster backend for them and no read replicas.

**Versions.** Db2 **11.5** and 12.1 (11.5.9 and 12.1.6 tested); Informix **14.10** and 15 (14.10.FC9W1 and 15.0.1
tested), Informix through its DRDA listener.

**PHP extension.** `pdo_ibm` or `ibm_db2` with IBM's Data Server Driver; Informix through `ibm_db2`.

**Settings.** `DatabaseImplementation=db2` (alias `ibm_db2`) or `informix` (alias `ifx`).

**Installers.** The setup wizard offers them when `pdo_ibm` or `ibm_db2` is loaded; the kickstarter takes `Type=db2`
(`ibm_db2` accepted) or `informix` (`ifx`); `exp:install --db=db2` (also `ibm_db2`, `pdo_ibm`; port 50000, user
`db2inst1`, database `EXP`) or `--db=informix` (also `ifx`; the DRDA port 9089, user `informix`).

**Limits and details.** The server preparation and the limits: [IBM Db2 driver](../features/6.0/db2-database-driver.md),
[IBM Informix driver](../features/6.0/informix-database-driver.md).

### SAP HANA

**Status.** A whole site runs on the kernel's `expHANADB` (the database is a schema), measured on HANA, express
edition 2.00.088 and tested on every push against it. No DFS cluster backend and no read replicas yet.

**Versions.** SAP HANA 2.0 SPS 05 and later, and HANA Cloud.

**PHP extension.** PHP's `odbc` or `pdo_odbc` with SAP's HANA ODBC driver (`HDBODBC`).

**Settings.** `DatabaseImplementation=hana` (alias `saphana`).

**Installers.** The setup wizard offers it when `odbc` or `pdo_odbc` is loaded and the HANA ODBC driver of
`[HANASettings] Driver` is registered, and prefills port 39041; the kickstarter takes `Type=hana` (`saphana`
accepted); `exp:install --db=hana` (also `saphana`, `hdb`): port 39041, user `SYSTEM`, the schema `EXPONENTIAL`.

**Limits and details.** [SAP HANA driver](../features/6.0/hana-database-driver.md).

### SAP ASE (Sybase)

**Status.** A driver, **not tested against a server**: the kernel's `expASEDB` is written for ASE 15.7 and 16.0 and
tested without a server only, as no ASE server could be had.

**Versions.** Written for ASE 15.7 and 16.0.

**PHP extension.** FreeTDS's `pdo_dblib`, or `pdo_odbc`.

**Settings.** `DatabaseImplementation=ase` (alias `sybase`).

**Installers.** Not offered by the setup wizard; the kickstarter takes `Type=ase` (`sybase` accepted);
`exp:install --db=ase` (also `sybase`, `sapase`): port 5000, user `sa`.

**Limits and details.** [SAP ASE driver](../features/6.0/ase-database-driver.md).

### MonetDB

**Status.** A columnar database that holds a whole site, reached without a PHP extension. Its driver lets one writer
write at a time, as MonetDB's optimistic transactions would otherwise fail one of two writers of a table, and every
statement costs milliseconds. There is no DFS backend on it.

**Versions.** Dec2023 and later (Dec2023-SP4 and Dec2025-SP5 tested).

**PHP extension.** None: MAPI in plain PHP.

**Settings.** `DatabaseImplementation=monetdb`.

**Installers.** The setup wizard lists it last, whenever PHP may open a socket, and prefills port 50000 and user
`monetdb`; the kickstarter takes `Type=monetdb`; `exp:install --db=monetdb` (also `monetdbd`): port 50000, user
`monetdb`.

**Limits and details.** [Columnar databases: MonetDB and ClickHouse](../features/6.0/columnar-databases.md),
[what works and what does not](../features/6.0/columnar-databases.md#what-works-and-what-does-not).

### ODBC

**Status.** ODBC carries a site on SQL Server, PostgreSQL, MariaDB/MySQL and Db2: `DatabaseImplementation=odbc` with
the dialect in `[ODBCSettings]`, installed by every installer and clustered by `exp:cluster:enable`. SQL Server and
Db2 run on their own drivers with ODBC as the layer. Any other database with an ODBC driver is reached as a data table
connection.

**Versions.** The database's ODBC driver; measured on SQL Server 2022, PostgreSQL 17, MariaDB 11.4 and SQLite 3.45.

**PHP extension.** `pdo_odbc` (the default) or `odbc`, bundled with PHP; on Linux unixODBC and the database's ODBC
driver.

**Settings.** `DatabaseImplementation=odbc`, with `[ODBCSettings]`.

**Installers.** The setup wizard offers one entry per database, marked "(ODBC)", when `pdo_odbc` or `odbc` is loaded;
the kickstarter takes `Type=odbc` with `Dialect=sqlserver`, `postgresql`, `mysql` or `db2` (also `odbc_sqlserver`,
`odbc_pgsql`, `odbc_mysql`, `odbc_db2`) and `ODBCDriver`, `DataSourceName`, `ConnectionString`; `exp:install --db=odbc`
takes `--db-dialect`, `--db-odbc-driver`, `--db-dsn` (PostgreSQL, MySQL) and `--db-connection-string`.

**Limits and details.** The DFS metadata is the dialect's: SQL Server and PostgreSQL over PDO_ODBC, MariaDB/MySQL
through `mysqli`. [ODBC driver](../features/6.0/odbc-database-driver.md),
[A site over ODBC](../features/6.0/odbc-database-driver.md#a-site-over-odbc).

## Wire-compatible databases

Many products speak the protocol of a database Exponential already has a driver for. Each runs on that driver with a
profile of what its product does differently, and to the kernel it is the database whose protocol it speaks.

### Databases of the PostgreSQL wire protocol

The databases that speak PostgreSQL's protocol run on one driver, `expPostgreSQLWireDB` (new in 6.0.15), a subclass of
the PostgreSQL driver with one profile per database. To the kernel each of them is PostgreSQL (`databaseName()` is
`postgresql`); the profile changes what has to differ: locks, retries, sequences, DDL, poolers, TLS and cold starts.
They need `pgsql`, install with `exp:install --db=<name>`, the kickstarter or the setup wizard (listed after
PostgreSQL), and use the PostgreSQL DFS backend. The first six:

| Database | `DatabaseImplementation` | Level | Tested live | Works | Does not, or differently |
|---|---|---|---|---|---|
| CockroachDB 23.2+ | `cockroachdb` | full site database | yes, 25.2 | the kernel schema and a site package, content, the admin; `READ COMMITTED`; sequences; data-table connections | no `LOCK TABLE` (row locks in `exp_wire_lock`); advisory locks lock nothing; `SERIALIZABLE` transactions may have to be run again (`40001`); slow DDL |
| YugabyteDB 2.20+ | `yugabytedb` | full site database | yes, 2.25 | the kernel schema and a site package, content, the admin; sequences, temporary tables; data-table connections | no `LOCK TABLE ... ACCESS EXCLUSIVE` (row locks); advisory locks a preview flag; no pgcrypto; ids not in insertion order; slow DDL |
| Google Cloud Spanner (PostgreSQL dialect) | `spanner` | data-table connection and import | yes, the emulator behind PGAdapter | tables, indexes, upserts, 64-bit ids from bit-reversed sequences (`RETURNING`), persistent classes on the connection | no site: no plain sequences, no temporary tables, no `LOCK`, no advisory locks, no `md5()`, no `smallint` |
| Neon | `neon` | full site database (PostgreSQL) | **no** | as PostgreSQL; cold starts retried; TLS | the `-pooler` host is transaction mode: no session state |
| Supabase | `supabase` | full site database (PostgreSQL) | **no** | as PostgreSQL; TLS; Supavisor session mode | port 6543 is transaction mode; the direct host is IPv6 only |
| Amazon Aurora PostgreSQL | `aurorapostgresql` | full site database (PostgreSQL) | **no** | as PostgreSQL; failover reconnects outside transactions; reader endpoint as replica | a transaction in flight during a failover is lost; IAM tokens expire |

AlloyDB Omni (`alloydb`), TimescaleDB (`timescaledb`), Citus and Azure Cosmos DB for PostgreSQL (`citus`), QuestDB
(`questdb`), Materialize (`materialize`), RisingWave (`risingwave`) and CrateDB (`cratedb`) run on the same driver,
each with its own profile; their levels are in the [At a glance](#at-a-glance) table.

**Installers.** The setup wizard lists them after PostgreSQL when `pgsql` is loaded and prefills port 26257
(CockroachDB) or 5433 and user `yugabyte` (YugabyteDB); the kickstarter takes `cockroachdb`, `yugabytedb`, `neon`,
`supabase` and `aurorapostgresql`, with `SSLMode`, `SSLRootCert`, `Pooler` and `Endpoint`; `exp:install` takes the
same names with `--db-sslmode`, `--db-sslrootcert`, `--db-pooler` and `--db-endpoint`.

**Cluster.** `exp:cluster:enable` gives the five site databases of the table the PostgreSQL DFS backend
(`expDFSFileHandlerPostgresqlBackend`, gateway `dfspostgresql`), with its tables in the site's own database. It passed
every DFS check live on CockroachDB 25.2 and YugabyteDB 2.25 (on YugabyteDB `lock_timeout` is not applied, so a store
waits for a held row lock). Neon, Supabase and Aurora PostgreSQL are mapped the same way, not tested against the
service. Spanner holds no site and gets no cluster.

**Details.** [Databases of the PostgreSQL wire protocol](../features/6.0/postgresql-wire-databases.md).

### Databases that speak the MySQL protocol

TiDB, Vitess and PlanetScale, SingleStore, MariaDB Xpand and Amazon Aurora MySQL run on drivers of their own from
6.0.15: each is the MySQL driver with a profile of what its database does differently (`expTiDBDB`, `expVitessDB`,
`expSingleStoreDB`, `expXpandDB`, `expAuroraMySQLDB`, all subclasses of `expMySQLWireDB`; `DatabaseImplementation`
`tidb`, `vitess`, `singlestore`, `xpand`, `aurora`). They need `mysqli`, install with `exp:install --db=<name>`, the
kickstarter or the setup wizard (listed after MySQL), and use the MySQL DFS backend.

| Database | Level reached | Works | Does not, or differently |
|---|---|---|---|
| TiDB | full site, measured on 8.5.1 | a whole site, DFS cluster, foreign keys, savepoints | `READ UNCOMMITTED`, `SERIALIZABLE`, `XA`; shared locks become `FOR UPDATE`; `LOCK TABLES` becomes `GET_LOCK()`; no full-text index |
| Vitess, PlanetScale | full site in an unsharded keyspace, measured on Vitess 25 | a whole site, DFS cluster, everything MySQL 8 does | no foreign keys (left out); transactions are killed after the tablet's timeout (PlanetScale 20 s): install with a longer one; sharded keyspaces not for a site |
| SingleStore | full site, measured on 10.10 | a whole site (reference tables), DFS cluster, timestamps past 2038 | no foreign keys, no `FULLTEXT` on rowstore, `SAVEPOINT` does nothing, `READ COMMITTED` only, no `GET_LOCK()` |
| MariaDB Xpand | driver and profile, not measured | expected: as MySQL | no `FULLTEXT`; ids not in insert order |
| Aurora MySQL | driver and profile, not measured | expected: as MySQL 8.0 | after a failover the driver connects again to a writer that turned read-only |

Percona Server (`percona`), Percona XtraDB Cluster (`pxc`), Dolt (`dolt`), OceanBase (`oceanbase`), StarRocks
(`starrocks`), Apache Doris (`doris`) and Manticore Search (`manticore`) run on `expMySQLWireDB` too, each with its own
profile; their levels are in the [At a glance](#at-a-glance) table.

**Installers.** The setup wizard lists them after MySQL when `mysqli` is loaded and prefills port 4000 for TiDB; the
kickstarter takes `tidb`, `vitess` (`planetscale`), `singlestore` (`memsql`), `xpand` and `aurora` (`aurora-mysql`,
`auroramysql`), with `SSL` and `SSLCA`; `exp:install` takes the same names with `--db-ssl=enabled` or `verify` and
`--db-ssl-ca`. On Vitess the keyspace must exist.

**Details.** The settings (`[MySQLWireSettings]`) and every rule the drivers apply:
[Databases that speak the MySQL protocol](../features/6.0/mysql-wire-databases.md).

### Databases of the MongoDB wire protocol

FerretDB (`ferretdb`), Amazon DocumentDB (`documentdb`) and Azure Cosmos DB for MongoDB (`cosmosdb` for request
units, `cosmosdbvcore` for vCore) run on subclasses of the MongoDB adapter (`expFerretDB`, `expDocumentDB`,
`expCosmosMongoDB`, `expCosmosVCoreDB`) and need the `mongodb` extension. A site was measured on FerretDB 2.7 over
PostgreSQL with DocumentDB; DocumentDB and Cosmos DB are untested (their levels are in the
[At a glance](#at-a-glance) table). Details: [Databases of the MongoDB wire protocol](../features/6.0/mongodb-wire-databases.md).

## Data table connections and import sources

These databases do not hold a site. They are [data table connections](../features/6.0/data-tables.md), import sources
or both, all new in 6.0.15. The graph databases, the cloud NoSQL services and the key-value stores of the
[At a glance](#at-a-glance) table belong here too; each name there links to its page.

### ClickHouse

**Status.** A data table connection and an import source: ClickHouse enforces no keys and has no transactions over
statements, so a site cannot run on it ([why not a site](../features/6.0/columnar-databases.md#why-not-a-site-database)).

**Versions.** 24.8 and later (24.8 and 25.8 tested).

**PHP extension.** None: HTTP through `curl` or PHP's HTTP stream.

**Settings.** `DatabaseImplementation=clickhouse`, for data table connections only.

**Details.** [Columnar databases: MonetDB and ClickHouse](../features/6.0/columnar-databases.md).

### Apache Cassandra and ScyllaDB

**Status.** Data table connections and an import source (`exp:cassandra:import`), not site databases: CQL has no
joins, no sub-selects and no transactions across rows, and the kernel resolves every URL with a join
([why no site](../features/6.0/cassandra-scylladb-driver.md#why-no-site-runs-on-cassandra)).

**Versions.** Cassandra 4.0 to 5.0, ScyllaDB 2025.1 and later (5.0.9 and 2025.1.17 tested).

**PHP extension.** PHP 8.1 and the library `mroosz/php-cassandra`.

**Settings.** `cassandra`; `scylladb` (alias `scylla`), for data table connections only.

**Details.** [Cassandra and ScyllaDB driver](../features/6.0/cassandra-scylladb-driver.md).

### Couchbase and Apache CouchDB

**Status.** Data table connections and import sources (`exp:couchbase:import`, `exp:couchdb:import`); neither carries a
site, and both were measured for it. `expCouchbaseDB` (`couchbase`) turns the kernel's SQL into Couchbase's SQL++ and
answers it in a scope of a bucket, through the Query service's REST API; `expCouchDBDB` (`couchdb`) keeps tables as
documents of a CouchDB database and answers SQL on an in-memory SQLite copy of the documents a statement needs.

**Versions.** Couchbase Server 7.2 and later, Community or Enterprise (7.6.2 and 7.2.4 tested); CouchDB 3.3 and 3.4
(3.4.3 and 3.3.3 tested).

**PHP extension.** `curl`; CouchDB also `sqlite3`. No Couchbase SDK and no CouchDB extension is needed.

**Settings.** `couchbase` or `couchdb`, for data table connections only.

**Details.** [Couchbase driver](../features/6.0/couchbase-driver.md) and
[Apache CouchDB driver](../features/6.0/couchdb-driver.md).

### Microsoft Access

**Status.** MS Access does not carry a site: `exp:access:import` copies the tables of an Access file (`.accdb`,
`.mdb`) into the site's database or a data table connection, and on Windows the small driver `expMSAccessDB` reads and
writes Access files in place.

**Versions.** Access 97 (JET3) to ACE.

**PHP extension.** On Windows `odbc` and `pdo_odbc` with the Access Database Engine 2016 x64 (Microsoft's
redistributable); on Linux the MDBTools programs (`mdb-tables`, `mdb-schema`, `mdb-json`) for the import, from the
`mdbtools` package (Debian, Ubuntu, EPEL).

**Settings.** `DatabaseImplementation=msaccess` (alias `access`), on Windows.

**Details.** [MS Access support](../features/6.0/ms-access-support.md).

## Configuration

How a site names its database, which server versions and PHP extensions each database needs, how each one stores
text, and how to find out which database a running site uses.

### The settings: DatabaseSettings in site.ini

The connection is configured in `settings/site.ini`, block `[DatabaseSettings]`, and overridden (never edited in
place) in `settings/override/site.ini.append.php` or a siteaccess's `site.ini.append.php`. The installers write the
override for you. `DatabaseImplementation` names the driver by an alias that `ImplementationAlias[]` maps to a class.
The settings example of each database is in its section under [Choose a database](#choose-a-database).

| Alias in `DatabaseImplementation` | Class |
|---|---|
| `sqlite3` | `eZSQLite3DB` (`lib/ezdb/classes/ezsqlite3db.php`) |
| `ezpostgresql`, `postgresql`, `pgsql` | `eZPostgreSQLDB` (`lib/ezdb/classes/ezpostgresqldb.php`) |
| `mongodb` | `expMongoDB` (`lib/ezdb/classes/expmongodb.php`) |
| `ezmysqli`, `mysqli`, `ezmysql`, `mysql` | `eZMySQLiDB` (`lib/ezdb/classes/ezmysqlidb.php`) |
| `ezoracle`, `oracle` | `eZOracleDB` (in the `ezoracle` extension, registered by its own `site.ini.append.php`) |
| `sqlserver`, `mssql`, `sqlsrv` | `expSQLServerDB` (`lib/ezdb/classes/expsqlserverdb.php`) |
| `firebird`, `fb` | `expFirebirdDB` (`lib/ezdb/classes/expfirebirddb.php`) |
| `duckdb` | `expDuckDBDB` (`lib/ezdb/classes/expduckdbdb.php`) |
| `libsql`, `sqld`; `turso`; `rqlite`; `d1` | `expLibSQLDB` (`lib/ezdb/classes/explibsqldb.php`), `expTursoDB` (`lib/ezdb/classes/exptursodb.php`), `expRqliteDB`, `expD1DB` |
| `db2`, `ibm_db2` | `expDb2DB` (`lib/ezdb/classes/expdb2db.php`) |
| `informix`, `ifx` | `expInformixDB` (`lib/ezdb/classes/expinformixdb.php`) |
| `hana`, `saphana` | `expHANADB` (`lib/ezdb/classes/exphanadb.php`) |
| `ase`, `sybase` | `expASEDB` (`lib/ezdb/classes/expasedb.php`) |
| `monetdb` | `expMonetDBDB` (`lib/ezdb/classes/expmonetdbdb.php`) |
| `odbc` | `expODBCDB` (`lib/ezdb/classes/expodbcdb.php`) |
| `msaccess`, `access` | `expMSAccessDB` (`lib/ezdb/classes/expmsaccessdb.php`) |
| `tidb`; `vitess`, `planetscale`; `singlestore`, `memsql`; `xpand`; `aurora`, `auroramysql` | `expTiDBDB`, `expVitessDB`, `expSingleStoreDB`, `expXpandDB`, `expAuroraMySQLDB` (`expMySQLWireDB`) |
| `percona`; `pxc`, `xtradb`; `dolt`; `oceanbase`; `starrocks`; `doris`; `manticore` | `expPerconaDB`, `expPerconaXtraDBClusterDB`, `expDoltDB`, `expOceanBaseDB`, `expStarRocksDB`, `expDorisDB`, `expManticoreDB` (`expMySQLWireDB`) |
| `cockroachdb`, `cockroach`, `crdb`; `yugabytedb`, `yugabyte`, `ysql`; `spanner`, `spannerpg`, `pgadapter`; `neon`, `neondb`; `supabase`; `aurorapostgresql`, `aurora-postgresql` | `expCockroachDB`, `expYugabyteDB`, `expSpannerPGDB`, `expNeonDB`, `expSupabaseDB`, `expAuroraPostgreSQLDB` (`expPostgreSQLWireDB`) |
| `alloydb`, `alloydbomni`, `alloy`; `timescaledb`, `timescale`, `tigerdata`; `citus`, `citusdata`, `cosmosdbpostgresql`, `cosmosdb-postgresql`; `questdb`; `materialize`, `materialized`; `risingwave`; `cratedb`, `crate` | `expAlloyDB`, `expTimescaleDB`, `expCitusDB`, `expQuestDB`, `expMaterializeDB`, `expRisingWaveDB`, `expCrateDB` (`expPostgreSQLWireDB`) |
| `ferretdb`, `ferret`; `documentdb`, `docdb`; `cosmosdb`, `cosmos`; `cosmosdbvcore`, `cosmosvcore` | `expFerretDB`, `expDocumentDB`, `expCosmosMongoDB`, `expCosmosVCoreDB` (`expMongoDB`) |
| `cassandra`; `scylladb`, `scylla` | `expCassandraDB`; `expScyllaDB` (`lib/ezdb/classes/expcassandradb.php`, `expscylladb.php`); data table connections only |
| `couchbase` | `expCouchbaseDB` (`lib/ezdb/classes/expcouchbasedb.php`); data table connections only |
| `couchdb` | `expCouchDBDB` (`lib/ezdb/classes/expcouchdbdb.php`); data table connections only |
| `clickhouse` | `expClickHouseDB` (`lib/ezdb/classes/expclickhousedb.php`); data table connections only |
| `neo4j`; `neptune`; `arangodb`; `surrealdb` | `expNeo4jDB`, `expNeptuneDB`, `expArangoDBDB`, `expSurrealDBDB`; data table connections only |

After a change, clear the INI cache so every process reads it, and restart Velocity's workers if Velocity serves the
site:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/console exp:velocity restart --allow-root-user
```

Read the effective value with `php bin/php/console exp:ini get site.ini/DatabaseSettings/DatabaseImplementation`.

> **Note:** A mistyped alias does not stop the request at once: the kernel falls back to a null database and logs
> "Database implementation not supported" in `var/log/error.log`, and every content page then fails. Read
> `error.log` first when a site behaves as if its database were down.

### Versions, checked against the code

Three different numbers exist for each database, and they are easy to mix up:

- **Wizard floor**: the oldest server version the setup wizard accepts, from `eZSetupDatabaseMap()` in
  `kernel/setup/ezsetupcommon.php`. It is a technical floor kept from earlier releases, not a recommendation.
- **Practical minimum**: the oldest version the current drivers really need, as stated by the driver code and the
  driver documentation.
- **Seen working**: the versions the project runs on its development server and in CI.

| Database | Wizard floor | Practical minimum | Seen working |
|---|---|---|---|
| 1. SQLite 3 | 3.0.1 | **3.33** (the driver rewrites MySQL's `UPDATE ... JOIN` into `UPDATE ... FROM`, which SQLite has from 3.33; `eZSQLite3DB::rewriteJoinedUpdate()`) | library 3.34.1 in PHP 8.5 on the development server; the SQLite library of the CI images (version not pinned) |
| 2. PostgreSQL | 8.0 | **13** (the installer creates `pgcrypto`, a trusted extension from PostgreSQL 13 on); from 15 on the site's user must own the database | 13.23 on the development server; 13, 15, 18 and 19 in CI (every suite), 13 to 19 for the DFS cluster backend; 18.7 and 19.0 also checked for install, upgrade backup, the database stage of the upgrade, the MySQL to PostgreSQL conversion and the read replica |
| 3. MongoDB | 4.0 | **6.0** server, PHP **8.2** or later, PHP `mongodb` extension **1.18** or later ([MongoDB as the database](../features/6.0/mongodb-database-support.md)) | server 8.3.13 with extension 2.3.3 on PHP 8.5 on the development server |
| 4. MariaDB | 4.1.1 (the MySQL number) | a release your vendor still supports; `utf8mb4` and InnoDB | 10.5.29 on the development server; 11.4 (a whole site over ODBC) and 11.8 (the container image, nightly) in CI |
| 5. Oracle | 19.0 | **19c** (the driver uses `STANDARD_HASH` and `OFFSET`/`FETCH`; 11g and older are not supported) | Oracle AI Database 26ai Free (23.26) with oci8 3.4.1 and Instant Client 23.26 on PHP 8.5 |
| 6. MySQL | 4.1.1 | a release your vendor still supports; `utf8mb4` and InnoDB | 8.0 in CI |
| 7. SQL Server, Azure SQL | 14.0 | **SQL Server 2017** (`STRING_AGG`, `TRIM`, `CONCAT_WS`); 2016 and older connect with a warning, Azure SQL Edge is retired | 2022 CU28 on the development server; 2017, 2019, 2022 and 2025 in CI |
| Firebird | 4.0 | **4.0** (names over 31 characters, `CRYPT_HASH()`); PHP **8.4** for `pdo_firebird` | 4.0 and 5.0.4 in CI |
| DuckDB | 1.5 | **1.5** (the stable C API) | 1.5.6 and 2.0.1 in CI |
| libSQL (sqld), Turso | 3.33 (the server's `sqlite_version()`, or PHP's in the file mode) | **sqld 0.22** (Hrana 3; older servers in Hrana 2) | sqld 0.24.33 (SQLite 3.47.0) in CI |
| IBM Db2 | 11.5 | **11.5** | 11.5.9 and 12.1.6 in CI |
| IBM Informix | 14.10 | **14.10** | 14.10.FC9W1 and 15.0.1 in CI |
| SAP HANA | 2.00.050 | **2.0 SPS 05** | HANA, express edition 2.00.088 in CI |
| SAP ASE | 15.7 | written for 15.7 and 16.0 | none: no server to test against |
| MonetDB | 11.49 | **Dec2023** | Dec2023-SP4 and Dec2025-SP5 in CI |
| TiDB | 5.7.25 (what TiDB reports as its MySQL version) | **6.5** | 8.5.1 in CI |
| Vitess, PlanetScale | 5.7.0 | an unsharded keyspace | Vitess 25 `vttestserver` in CI |
| SingleStore | 5.7.0 | **8.5** | 10.10 in CI |
| MariaDB Xpand, Aurora MySQL | 5.0.45, 8.0.0 | Xpand 6, Aurora MySQL 3 (by the vendors' documentation) | none: not measured |
| CockroachDB | 23.2 | **23.2** (`READ COMMITTED`) | 25.2 in CI |
| YugabyteDB | 11.2 (the PostgreSQL it is built on) | **2.20** | 2.25 in CI |
| Neon, Supabase, Aurora PostgreSQL | 14.0, 14.0, 13.0 | as the service's PostgreSQL | none: not measured |

Use a server version your vendor still supports with security fixes. The floors exist so that the wizard does not
refuse an old server outright; they are not a promise that a server of that age works with the current drivers.

**PHP.** Exponential 6.0.x runs on PHP 8.0 to 8.6 (PHP 7.4 usable without support) (`composer.json`,
`"php": "^7.4 || ... || ^8.8"`). The database drivers follow that range, with these exceptions: the MongoDB adapter
needs PHP 8.2 or later, and Firebird needs the `pdo_firebird` of PHP 8.4 or later. Velocity, the recommended web
server, needs PHP 8.0. See [chapter 2](../install/02-requirements.md#22-php).

### PHP extensions

One database extension is required. The setup wizard's critical test `database_extensions` passes when at least one
of `sqlite3`, `mysqli`, `pgsql`, `mongodb`, `oci8`, `sqlsrv`, `pdo_sqlsrv`, `pdo_firebird`, `pdo_ibm`, `ibm_db2`,
`ffi`, `pdo_odbc`, `odbc` and `curl` is loaded (`settings/setup.ini`, block `[database_extensions]`:
`Extensions=sqlite3;mysqli;pgsql;mongodb;oci8;sqlsrv;pdo_sqlsrv;pdo_firebird;pdo_ibm;ibm_db2;ffi;pdo_odbc;odbc;curl`,
`Require=one`). The wizard's database page then offers the databases of every extension it finds: `sqlite3`, `mysqli`
(with the MySQL protocol databases), `pgsql` (with the PostgreSQL protocol databases), `mongodb`, `oci8`, `sqlsrv` or
`pdo_sqlsrv` (SQL Server), `pdo_firebird`, `pdo_ibm` or `ibm_db2` (Db2, Informix), `ffi` (DuckDB), `pdo_odbc` or
`odbc` (the ODBC entries, SAP HANA) and `curl` (libSQL, Turso). `ffi` counts only where FFI may be used in the
process: with `ffi.enable=true`. PHP's default `preload` allows FFI on the command line only, so the web wizard then
does not count `ffi` and does not offer DuckDB; DuckDB also needs `libduckdb` (`[DuckDBSettings] Library`). The
system check has an explanation page for each database extension it may report missing. Install only the extension
your site uses.

| Database | Extension | Where it comes from |
|---|---|---|
| 1. SQLite 3 | `sqlite3` | bundled with PHP; RHEL family `php-pdo` (it also carries `pdo_sqlite`), Debian and Ubuntu `php<version>-sqlite3`. `pdo_sqlite` is not needed by the kernel; the Exponential Platform installers use it. |
| 2. PostgreSQL | `pgsql` | bundled with PHP; `php-pgsql`, `php<version>-pgsql` |
| 3. MongoDB | `mongodb` (PECL) and the Composer library `mongodb/mongodb` | `pecl install mongodb` or `php-pecl-mongodb`; the library with `composer require mongodb/mongodb` (`composer.json` only suggests it). CI installs `mongodb/mongodb` `^1.21 || ^2.0`. |
| 4. MariaDB, 6. MySQL | `mysqli` | bundled with PHP (mysqlnd); `php-mysqlnd`, `php<version>-mysql` |
| 5. Oracle | `oci8` (PECL) | PECL oci8 3.4 for PHP 8.4 and 8.5, 3.2 for PHP 8.1 to 8.3, built against an Oracle client (the Instant Client is enough); EPEL, Remi or your vendor |
| 7. SQL Server, Azure SQL | `sqlsrv` or `pdo_sqlsrv` (PECL, Microsoft), or `pdo_odbc` with Microsoft's ODBC Driver 17 or 18, or `pdo_dblib` (FreeTDS) | Microsoft's packages for Linux and its DLLs for Windows; `pdo_odbc` and `pdo_dblib` ship with PHP ([layers](../features/6.0/sqlserver-database-driver.md#supported-servers-and-php-layers)) |
| Firebird | `pdo_firebird` of **PHP 8.4 or later** | bundled with PHP; needs Firebird's client library (`libfbclient2`; `firebird-dev` to build PHP with it). PHP 8.3 and older: its `pdo_firebird` keeps a transaction open in autocommit mode and is refused |
| DuckDB | `ffi` and DuckDB's C library `libduckdb` | `ffi` is bundled with PHP (`php-ffi`, `php<version>-ffi`); `ffi.enable=true` in the web PHP's pool (the default `preload` allows FFI on the command line only); `libduckdb.so` from DuckDB's releases |
| libSQL (sqld), Turso | `curl`, or `allow_url_fopen=On` without it | bundled with PHP (`php-curl`, `php<version>-curl`); PHP's `sqlite3` is not needed for a site on a libSQL server |
| IBM Db2, IBM Informix | `pdo_ibm` or `ibm_db2` (PECL) | with IBM's Data Server Driver; Informix through `ibm_db2` and its DRDA listener |
| SAP HANA | `odbc` or `pdo_odbc` | bundled with PHP; SAP's HANA ODBC driver (`HDBODBC`) |
| SAP ASE | `pdo_dblib` (FreeTDS) or `pdo_odbc` | bundled with PHP |
| MonetDB, ClickHouse | none | MonetDB: MAPI in plain PHP; ClickHouse: HTTP through `curl` or PHP's HTTP stream |
| TiDB, Vitess, SingleStore, Xpand, Aurora MySQL | `mysqli` | as MySQL |
| CockroachDB, YugabyteDB, Spanner, Neon, Supabase, Aurora PostgreSQL | `pgsql` | as PostgreSQL |
| ODBC | `pdo_odbc` (default) or `odbc` | bundled with PHP; unixODBC and the database's ODBC driver on Linux |
| MS Access | Windows: `odbc` and `pdo_odbc` with the Access Database Engine 2016 x64; Linux: the MDBTools programs (`mdb-tables`, `mdb-schema`, `mdb-json`) for the import | Microsoft's redistributable; `mdbtools` (Debian, Ubuntu, EPEL) |
| Apache Cassandra, ScyllaDB | the library `mroosz/php-cassandra` (PHP 8.1) | Composer |
| Couchbase, Apache CouchDB | `curl`; CouchDB also `sqlite3` | bundled with PHP (`php-curl`, `php<version>-curl`); no Couchbase SDK and no CouchDB extension is needed |

Check what a PHP has with `php -m`, and remember that the web server's PHP and the command line PHP are configured
separately: check both. The optional wizard test `database_all_extensions` lists the database extensions that are
missing; it is information only.

### Character sets and collations

Exponential stores and serves text as UTF-8. Each engine names that differently:

| Database | Create the database with | Notes |
|---|---|---|
| 1. SQLite 3 | nothing to choose | SQLite stores text as UTF-8. `=` compares with case; `LIKE` ignores case for ASCII letters only. |
| 2. PostgreSQL | `--encoding=UTF8 --template=template0` | `template0` lets you choose the encoding regardless of the server's default. Comparisons are case-sensitive. |
| 3. MongoDB | nothing to choose | BSON strings are UTF-8. Comparisons are case-sensitive unless a collation is set on the query or index. |
| 4. MariaDB | `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` | The wizard refuses a database whose default character set is not UTF-8 ("cannot be used, the setup wizard wants to create the site in ..."). Default collations compare without case. |
| 5. Oracle | database character set `AL32UTF8` | The driver connects in AL32UTF8; `NLS_LANG` is not needed. Case-sensitive unless `OracleCaseInsensitive=enabled`. |
| 6. MySQL | `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` | As MariaDB. |
| 7. SQL Server, Azure SQL | a UTF-8 collation (`_UTF8`, 2019 and later), or `NVARCHAR` | See [Microsoft SQL Server driver](../features/6.0/sqlserver-database-driver.md). |

**The MySQL and MariaDB connection.** `Charset=utf-8` (the default) is sent to the server as `utf8`, which both
servers treat as the three-byte `utf8mb3`. Keep the database in `utf8mb4` anyway: it costs nothing. If the connection
character set cannot be set, the driver keeps running and logs the warning "could not set the connection charset";
it is logged only when warnings are (`site.ini [DebugSettings] AlwaysLog[]=warning`).

**Case.** A login or identifier lookup written against MySQL's case-insensitive collations may find nothing on
PostgreSQL, Oracle or MongoDB. Compare `lower(...)` on both sides where case must not matter.

**The System information page** (Setup > System information) warns when the connection's character set is not UTF-8.

### Which database is my site using?

- In the administration: **Setup > System information**, the **Database** card: engine and server version, driver
  class, the file (SQLite) or server and database name, character set, number of tables and size.
- On the command line:

  ```bash
  php bin/php/console exp:ini get site.ini/DatabaseSettings/DatabaseImplementation --allow-root-user
  ```

- **Setup > Upgrade check**, "Check database consistency", compares the tables, fields and indexes with the schema
  of the release for MySQL and MariaDB, PostgreSQL, SQLite and MongoDB ([The upgrade check](../guides/upgrade-check.md)).
- In code: `eZDB::instance()->databaseName()` returns `sqlite`, `postgresql`, `mongo`, `mysql`, `oracle`, `SQLServer`,
  `firebird`, `duckdb`, `MSAccess` or, for the generic ODBC dialect, `odbc`. The MySQL protocol databases answer
  `mysql` and the PostgreSQL protocol databases `postgresql`; on the latter `databaseVariant()` names the database
  itself. libSQL and Turso answer `sqlite` (the driver is the SQLite driver over HTTP); `instanceof expLibSQLDB` tells
  them apart.

## Installation and upgrades

Three installers in the kernel set up a site on a database, xne upgrades an installed site, and the schema tools move
a site from one database to another.

### Installer support per path

Exponential has three installers in the kernel. All three support the seven databases of the official order,
Firebird, DuckDB, IBM Db2 and Informix, SAP HANA, libSQL and Turso, MonetDB and the MySQL and PostgreSQL protocol
databases; the setup wizard offers each one when the PHP running it can reach the database (its extension, for SAP
HANA also SAP's registered ODBC driver, for MonetDB only a socket). Over ODBC all three install SQL Server, PostgreSQL,
MariaDB/MySQL and Db2 (`--db=odbc` with `--db-dialect`). SAP ASE is installed by the kickstarter and `exp:install`
only. MS Access, Spanner, ClickHouse, Cassandra and ScyllaDB, Couchbase and CouchDB are not site databases and have no
installer entry.

**The setup wizard's page "Choose database system"** groups the databases it offers by the levels of this page:

- **Recommended** (SQLite, PostgreSQL).
- **Full site, tested in CI** (rqlite too: 8.43 on three nodes, without interactive transactions; IBM Db2 too: a whole
  site runs live on Db2 12.1.6 with PHP 8.5, front page, administration and search).
- **Full site, compatible service** (Turso, Neon, Supabase, Aurora PostgreSQL, Xpand, Aurora MySQL: the same engine,
  the service not tested live; Db2 over ODBC: the same Db2 engine as the proven site, the ODBC route not yet tested
  live).
- **Experimental: not yet tested against a server** (a database that can install a site but has not been proven
  against a live server yet; the group is shown only when it holds one).

Everything the wizard offers is for a site. Recommended is open and first; the compatible and the experimental groups
are folded (a closed `<details>`, opened when it holds the preselected database), so a new user sees the recommended
databases first. Cloudflare D1 is not offered at all (`NOT_OFFERED_TYPES` in
`kernel/setup/steps/ezstep_database_choice.php`): its API allows 1,200 requests per 5 minutes, too few for a site;
like the data-table databases it is named only on this page. Each database has a panel with the public databases and
services it covers, its cluster support and the versions tested. The page reads these facts from `settings/setup.ini`
(`[DatabaseChoiceSettings]` and one `[DatabaseChoice_<type>]` per database); change them there and on this page
together. A database without its `[DatabaseChoice_<type>]` (a stale INI cache, a new driver) is listed under "Other
supported databases" with no level, never as experimental, and without settings at all SQLite and PostgreSQL stay
recommended; the debug output then shows a warning.

**The order of the wizard's list** (since 27 November 2026): MariaDB / MySQL Improved, PostgreSQL, SQLite (preselected,
so shown first), MongoDB and Oracle; right below Oracle Microsoft SQL Server, SQL Server over ODBC, Firebird and
DuckDB; then the MySQL and PostgreSQL protocol databases; then every database added later (Db2, Informix, the other
ODBC dialects, SAP HANA, libSQL and Turso); MonetDB last. Details:
[chapter 5, Choose database system](../install/05-setup-wizard.md#535-choose-database-system).

| Database | Setup wizard (browser) | Kickstarter (`kickstart.ini`, `[database_choice] Type=`) | `exp:install --db=` |
|---|---|---|---|
| 1. SQLite 3 | yes, listed first and preselected (`settings/setup.ini [DatabaseSettings] DefaultType=sqlite3`); proposes `sqlite.db` | `sqlite3` (the default in `kickstart.ini-dist`) | `sqlite` (the default; also `sqlite3`), file `exponential.db` |
| 2. PostgreSQL | yes; prefills port 5432 and user `postgres`; creates `pgcrypto` or tells you how | `pgsql` (`postgresql` accepted) | `pgsql` (also `postgresql`, `postgres`) |
| 3. MongoDB | yes; the configuration step can take one to three minutes, so raise PHP-FPM's `request_terminate_timeout` or use the console | `mongodb` | `mongodb` (also `mongo`) |
| 4. MariaDB | yes, as "MariaDB / MySQL Improved"; checks that the database is UTF-8 | `mysqli` (`mysql` accepted) | `mariadb` (the same as `mysql`) |
| 5. Oracle | yes, when `oci8` is loaded and `extension/ezoracle` is present; activates the extension for the new site | `oci8` (`oracle` accepted); `Database` is the connect string | `oracle` (also `oci8`, `ezoracle`); `--db-name` is the service name, default `FREEPDB1` |
| 6. MySQL | yes, as "MariaDB / MySQL Improved" | `mysqli` (`mysql` accepted) | `mysql` (also `mysqli`) |
| 7. SQL Server, Azure SQL | yes, when `sqlsrv` or `pdo_sqlsrv` is loaded; prefills port 1433 and user `sa` | `sqlserver` (`mssql`, `sqlsrv` accepted), with `Encrypt` and `TrustServerCertificate` | `sqlserver` (also `mssql`, `sqlsrv`); `--db-encrypt`, `--db-trust-server-certificate`; the database must exist |
| CockroachDB, YugabyteDB, Neon, Supabase, Aurora | yes, listed after PostgreSQL when `pgsql` is loaded; prefills port 26257 (CockroachDB) or 5433 and user `yugabyte` (YugabyteDB) | `cockroachdb`, `yugabytedb`, `neon`, `supabase`, `aurorapostgresql`, with `SSLMode`, `SSLRootCert`, `Pooler`, `Endpoint` | the same names; `--db-sslmode`, `--db-sslrootcert`, `--db-pooler`, `--db-endpoint` |
| TiDB, Vitess / PlanetScale, SingleStore, Xpand, Aurora MySQL | yes, listed after MySQL when `mysqli` is loaded; TiDB prefills port 4000 | `tidb`, `vitess` (`planetscale`), `singlestore` (`memsql`), `xpand`, `aurora` (`aurora-mysql`, `auroramysql`), with `SSL` and `SSLCA` | the same names; `--db-ssl=enabled` or `verify`, `--db-ssl-ca`; on Vitess the keyspace must exist |
| Firebird | yes, when `pdo_firebird` is loaded | `firebird` (`fb`, `pdo_firebird` accepted) | `firebird` (also `fb`); the database must exist (`PAGE_SIZE 16384`, UTF8); default port 3050, user `SYSDBA` |
| DuckDB | yes, when `ffi` may be used (`ffi.enable=true`) and `libduckdb` is found; asks only for a file name (default `exponential.duckdb` in `var/storage/duckdb`) | `duckdb`; `Database` is the file | `duckdb`; `--db-name` is the file (default `var/storage/duckdb/exponential.duckdb`) |
| libSQL (sqld), Turso | yes, when `curl` is loaded: libSQL with a mode (a server, or the embedded file mode in `var/storage/sqlite3`), a URL, TLS, a CA file and the auth token; Turso after it | `libsql` (`sqld` accepted), `turso`, with `URL` and `TLS`; `Password` is the auth token | `libsql`, `turso`; `--db-url`, `--db-tls`; port 8080 (443 for turso); the server's database is emptied first |
| IBM Db2, IBM Informix | yes, when `pdo_ibm` or `ibm_db2` is loaded | `db2` (`ibm_db2` accepted), `informix` (`ifx`) | `db2` (also `ibm_db2`, `pdo_ibm`; port 50000, user `db2inst1`, database `EXP`), `informix` (also `ifx`; the DRDA port 9089, user `informix`) |
| SAP HANA | yes, when `odbc` or `pdo_odbc` is loaded and the HANA ODBC driver of `[HANASettings] Driver` is registered; prefills port 39041 | `hana` (`saphana` accepted) | `hana` (also `saphana`, `hdb`); port 39041, user `SYSTEM`, the schema `EXPONENTIAL` |
| SAP ASE | no: never tested against a server | `ase` (`sybase` accepted) | `ase` (also `sybase`, `sapase`); port 5000, user `sa` |
| MonetDB | yes, listed last whenever PHP may open a socket (no extension needed); prefills port 50000 and user `monetdb` | `monetdb` | `monetdb` (also `monetdbd`); port 50000, user `monetdb` |
| Over ODBC: SQL Server, PostgreSQL, MariaDB/MySQL, Db2 | yes, when `pdo_odbc` or `odbc` is loaded: one entry per database, "(ODBC)" | `odbc` with `Dialect=sqlserver`, `postgresql`, `mysql` or `db2` (also `odbc_sqlserver`, `odbc_pgsql`, `odbc_mysql`, `odbc_db2`); `ODBCDriver`, `DataSourceName`, `ConnectionString` | `odbc` with `--db-dialect`; `--db-odbc-driver`, `--db-dsn` (PostgreSQL, MySQL), `--db-connection-string` ([A site over ODBC](../features/6.0/odbc-database-driver.md#a-site-over-odbc)) |

- If the `sqlite3` extension is missing, the wizard chooses the first database whose extension is loaded and says
  so.
- None of the installers creates a database server's database or user. Create them first; the sections under
  [Choose a database](#choose-a-database) show how.
- `exp:install` takes the password from the environment variable `EXP_INSTALL_DB_PASSWORD`, so it stays out of the
  shell history and the process list.
- **Demo installs.** This repository has no separate demo installer; demonstration sites are installed with the same
  commands (`exp:install` or the kickstarter), usually on SQLite.
- **Exponential Platform** (the Symfony-based sister product, not the 6.0.x kernel) has its own SQLite installer
  that uses `pdo_sqlite`; see [SQLite for Exponential Platform](../features/6.0/platform-sqlite-install.md).

The installers are described in [chapter 5, the setup wizard](../install/05-setup-wizard.md),
[chapter 6, the kickstarter](../install/06-kickstarter.md) and [chapter 7, the console install](../install/07-console-install.md).

### Upgrades with xne

xne, the upgrade tool, backs up a site, upgrades it and can roll back files and database exactly. It does so on
**five database engines**: SQLite (on Linux and Windows), PostgreSQL, MariaDB and MySQL (one driver, tested on
MariaDB), MongoDB and Oracle. PostgreSQL and MariaDB also roll back exactly after a failed step; MongoDB and Oracle
passed one full proof run each. xne refuses every database it has no verified backup for, so a site on any other
database is upgraded with `exp:upgrade` after a backup of your own ([Backup and restore](#backup-and-restore)). The
procedure is in [Upgrading with xne](../guides/upgrading-with-xne.md#databases).

Each engine reads the schema update files of its own directory (`update/database/sqlite/`, `postgresql/`, `mysql/`;
Oracle's are in `ezoracle`; MongoDB needs none). **Setup > Upgrade check**, "Check database consistency", compares
the schema with the release on MySQL and MariaDB, PostgreSQL, SQLite and MongoDB.

### Moving a site to another database

The content stays the same when a site changes its database; only where it is stored changes. Plan a maintenance
window: nothing may be published between the dump and the switch.

- **Between SQL engines** (SQLite, PostgreSQL, MariaDB, MySQL, and Oracle with `ezoracle`): dump with
  `bin/php/ezsqldumpschema.php --format=generic --output-array --output-types=all` into a `.dba` file and load it with
  `bin/php/ezsqlinsertschema.php --insert-types=all`, choosing the engine with `--type` (`mysql`, `postgresql`,
  `sqlite3`, `oracle`). Then point `DatabaseImplementation` and the connection keys at the new engine, clear all caches
  and restart the workers.
- **Into Oracle**: the extension's own `ext:ezoracle:mysql2oracle-schema` and `ext:ezoracle:mysql2oracle-data`.
- **Into MongoDB**: the scripts in `bin/mongodb/` (`export_mysql.sh`, `mysql2ndjson.py`, `import_all.sh`,
  `validate_ndjson.sh`) and section 18 of the porting reference.
- **Check before you reopen**: compare the row counts of `ezcontentobject`, `ezcontentobject_tree` and
  `ezcontentobject_attribute` on both sides; on PostgreSQL correct the sequences; sign in and publish a test object.
- **Later upgrades** use the update files of the engine the site runs on now, not the one it was installed on.

The step-by-step version is [9.9 Switching an existing site to another engine](../install/09-databases.md#99-switching-an-existing-site-to-another-engine);
why and when to move, and which engine to move to: [Moving off an old database](moving-off-an-old-database.md).

## Clustering and scaling

### DFS cluster backends and read replicas

Several web servers share one site through a DFS cluster: the files sit on a shared file system, and their metadata
in a database. `exp:cluster:enable` sets it up on the site's own database. The kernel has a DFS metadata backend for
each of these:

| Database | DFS metadata backend | Read replicas |
|---|---|---|
| MySQL and MariaDB (measured also on TiDB, Vitess and SingleStore) | the MySQLi backend, the default | `UseSlaveServer` |
| PostgreSQL (measured also on CockroachDB and YugabyteDB) | `expDFSFileHandlerPostgresqlBackend` (PostgreSQL 13 and later) | `UseSlaveServer` |
| MongoDB | `expDFSFileHandlerMongoDBBackend` (MongoDB 5.0 and later, one server or a replica set) | the replica set |
| Oracle | `expDFSFileHandlerOracleBackend` (Oracle 12.1 and later) | `UseSlaveServer` |
| Microsoft SQL Server, Azure SQL | `expDFSFileHandlerSQLServerBackend` (SQL Server 2017 and later) | Always On, `ApplicationIntent=ReadOnly` |
| SQLite 3 | `expDFSFileHandlerSQLiteBackend`, for one machine | LiteFS: one primary writes, read replicas on the other nodes |

A site on Firebird, DuckDB, IBM Db2, IBM Informix, SAP HANA or MonetDB runs on one web server; a site on libSQL can
be shared by several web servers, with the DFS metadata in another database. Each database's section above has the
details, and the whole picture is in [Clustering in Exponential 6.0](../features/6.0/clustering-overview.md).

### Performance and scaling

- **Most requests never reach the database.** Velocity's response cache (anonymous visitors), the content view cache
  and the template-block cache answer first; below them the optional SQL query cache (`settings/querycache.ini`,
  `Mode=off` by default) answers repeated `SELECT` statements on every engine except MongoDB. Measure with
  `php bin/php/console exp:benchmark`.
- **SQLite** scales reads with the number of processes, and with LiteFS with the number of nodes; writes queue on
  one primary. Count up to 64 MB of page cache per process that has opened the database
  (`SQLitePragmas[]=cache_size=-16384` lowers it to 16 MB).
- **PostgreSQL, MariaDB, MySQL** scale writes with row-level locking. `UsePersistentConnection=enabled` keeps one
  connection per PHP process; under Velocity's persistent workers each worker keeps its connection anyway. MySQL,
  MariaDB, PostgreSQL and Oracle can send reads to replicas (`UseSlaveServer`).
- **MongoDB**: performance follows the number of statements per page; create the indexes from
  `bin/mongodb/create_indexes.js`, without which subtree queries and URL alias lookups scan whole collections.
- **Oracle**: a new dedicated session costs tens of milliseconds; use `Persistent=enabled` and DRCP
  (`ezoracle.ini [ConnectionSettings]`), and the `Prefetch` settings of `[PerformanceSettings]`.
- **Slow statements**: `[DatabaseSettings] SlowQueriesOutput=<milliseconds>` with `SQLOutput=enabled` lists the
  slower statements in the debug output on every engine; on MySQL and MariaDB `QueryAnalysisOutput=enabled` adds
  `EXPLAIN`; Oracle logs slow statements to `var/log/oracle-slow.log` when `[LogSettings] SlowQueryThreshold` is set.

The comparison table of [9.7](../install/09-databases.md#97-comparison) lists concurrency, replicas and persistent
connections side by side.

## Backup and restore

A complete backup is the database **and** the files: `var/storage` (uploads and image variations),
`settings/override` and `settings/siteaccess`. The full procedure is in
[chapter 10, backups and restore](../install/10-after-installing.md#109-backups-and-restore).

> **Attention:** A restore replaces the site's data. Switch on maintenance mode first
> (`php bin/php/maintenance.php on --allow-root-user`), and clear every cache afterwards
> (`php bin/php/ezcache.php --clear-all --allow-root-user` and, with Velocity, `php bin/php/console exp:velocity cache clear --apply --allow-root-user`).

| Database | Backup | Restore |
|---|---|---|
| 1. SQLite 3 | `sqlite3 var/storage/sqlite3/exponential.db ".backup '/backup/exponential.db'"` (online, consistent) or `"VACUUM INTO '/backup/exponential.db'"`; check with `PRAGMA integrity_check` | `sqlite3 var/storage/sqlite3/exponential.db ".restore '/backup/exponential.db'"`; never copy a database file that is in use |
| 2. PostgreSQL | `pg_dump -U exponential -Fc exponential > exponential.dump` | `pg_restore -U exponential -d exponential --clean exponential.dump` |
| 3. MongoDB | `mongodump --uri="mongodb://exponential@localhost:27017/exponential" --out=/backup/exponential` | `mongorestore --uri="mongodb://exponential@localhost:27017/exponential" --drop /backup/exponential` |
| 4. MariaDB | `mariadb-dump --single-transaction -u exponential -p exponential > exponential.sql` | `mariadb -u exponential -p exponential < exponential.sql` |
| 5. Oracle | `php bin/php/console ext:ezoracle:datapump` (see its `--help`), or Oracle's `expdp` | Oracle's `impdp` |
| 6. MySQL | `mysqldump --single-transaction -u exponential -p exponential > exponential.sql` | `mysql -u exponential -p exponential < exponential.sql` |
| 7. SQL Server, Azure SQL | `BACKUP DATABASE [site] TO DISK = '/backup/site.bak'`, or the service's automated backups | `RESTORE DATABASE` |
| Firebird | `gbak -b -user SYSDBA exponential /backup/exponential.fbk` | `gbak -c` into a new database |
| DuckDB | copy the file while no process writes, or `EXPORT DATABASE '/backup/site'` in the `duckdb` program | the copy, or `IMPORT DATABASE` |
| libSQL (sqld), Turso | a copy of sqld's data directory while it is stopped; Turso's point-in-time restore | the copy; Turso's restore |
| YugabyteDB | `ysql_dump` (not PostgreSQL 17's `pg_dump`, whose dump YugabyteDB 2.25 refused) | `ysqlsh` |
| TiDB, Vitess, SingleStore, CockroachDB, the cloud services | the database's or the service's own backup | the same |

The safety copy `exp:upgrade` makes before it writes (`exp:upgrade:backup`) has a built-in dump for SQLite,
MySQL/MariaDB, PostgreSQL and MongoDB only; on Oracle, SQL Server, Firebird, DuckDB and libSQL it says "no built-in
dump" and the upgrade runs with `--no-backup` after your own backup
([Choosing a database](choosing-a-database.md#backups-and-upgrade-captions)).

`--single-transaction` gives a consistent dump of InnoDB tables without locking them. Commands that take a password
on the command line show it to other users of the machine; prefer the tools' prompts or option files.

## Testing and quality

Every database with a driver in one matrix, the result of installing the same site on three engines and comparing
every page, and what the continuous integration runs per database on every push.

### Support matrix

Versions, PHP extension, installers, clustering, CI and status of every database with a driver, one row each.

| Engine | Versions | PHP extension | Installers | Cluster (DFS metadata) | Tested in CI on every push | Status |
|---|---|---|---|---|---|---|
| SQLite 3 | 3.33 and later | `sqlite3` | setup wizard (the default), kickstarter, `exp:install` (the default) | one machine only (`expDFSFileHandlerSQLiteBackend`) | driver tests on PHP 8.1 to 8.6; the DFS backend | supported, the default; several nodes with LiteFS ([one writer, read replicas](../features/6.0/sqlite-database.md#several-servers-litefs-and-litestream)) |
| PostgreSQL | 13 to 19 | `pgsql` | setup wizard, kickstarter, `exp:install` | any number of servers (`expDFSFileHandlerPostgresqlBackend`), read replicas | 13, 15, 18 and 19 for the site, 13 to 19 for the DFS backend | supported, the recommended server |
| MongoDB | 6.0 and later, PHP 8.2 and later | `mongodb` and the library `mongodb/mongodb` | setup wizard, kickstarter, `exp:install` | any number of servers, one server or a replica set (`expDFSFileHandlerMongoDBBackend`, 5.0 and later) | adapter tests; MongoDB 7 and 8.0 in the database and DFS jobs | supported |
| MariaDB | releases your vendor supports | `mysqli` | setup wizard, kickstarter, `exp:install` | any number of servers (MySQLi backend), read replicas | a whole site over ODBC on 11.4; the MySQL 8.0 jobs (the same driver); 11.8 in the container image test (nightly) | supported |
| Oracle | 19c and later | `oci8` | setup wizard, kickstarter, `exp:install` (driver from `ezoracle`) | any number of servers (`expDFSFileHandlerOracleBackend`, 12.1 and later), read replicas | the DFS backend on Oracle Free 23 | supported |
| MySQL | releases your vendor supports | `mysqli` | setup wizard, kickstarter, `exp:install` | any number of servers (the default backend), read replicas | MySQL 8.0 | supported |
| Microsoft SQL Server, Azure SQL | 2017, 2019, 2022, 2025; Azure SQL Database and Managed Instance | `sqlsrv`, `pdo_sqlsrv`, `pdo_odbc` or `pdo_dblib` | setup wizard (with `sqlsrv` or `pdo_sqlsrv`), kickstarter, `exp:install` | any number of servers (`expDFSFileHandlerSQLServerBackend`), Always On read replicas | 2017, 2019, 2022 and 2025 on PHP 8.1 to 8.5 across three PHP layers; LocalDB on Windows | supported (new in 6.0.15) |
| TiDB, Vitess / PlanetScale, SingleStore | TiDB 6.5+, Vitess (an unsharded keyspace), SingleStore 8.5+ | `mysqli` | setup wizard (with `mysqli`), kickstarter, `exp:install` | any number of servers (the MySQLi backend) | TiDB 8.5, Vitess and SingleStore in containers (job `mysqlwire`) | supported (new in 6.0.15): [the MySQL protocol](#databases-that-speak-the-mysql-protocol) |
| MariaDB Xpand, Amazon Aurora MySQL | Xpand 6, Aurora MySQL 3 | `mysqli` | setup wizard (with `mysqli`), kickstarter, `exp:install` | the MySQLi backend | no (no image; a managed service) | drivers and profiles, not measured |
| DuckDB | 1.5 and 2.0 (1.5.6 and 2.0.1 tested) | `ffi` with DuckDB's C library `libduckdb` | setup wizard (with `ffi` and `ffi.enable=true`), kickstarter, `exp:install` | none: one process writes at a time | driver and live tests on DuckDB 1.5.6 and 2.0.1, and a whole site installed | supported for small and read-mostly sites (new in 6.0.15); [what works and what does not](../features/6.0/duckdb-database-driver.md#what-works-and-what-does-not) |
| libSQL (sqld), Turso | sqld 0.22 and later (0.24.33 tested, SQLite 3.47); Turso | `curl` (or `allow_url_fopen`); no `sqlite3` needed | setup wizard (with `curl`; server or local file mode), kickstarter, `exp:install` (`libsql`, `turso`) | the database: any number of web servers share it; no DFS backend on it | driver tests without a server, live tests against sqld 0.24.33 and a whole site installed (job `libsql`) | full site database (new in 6.0.15); Turso **untested**; [what works and what does not](../features/6.0/libsql-database-driver.md#what-works-and-what-does-not) |
| MonetDB | Dec2023 and later (Dec2023-SP4 and Dec2025-SP5 tested) | none: MAPI in plain PHP | setup wizard (listed last whenever PHP may open a socket), kickstarter, `exp:install` (`monetdb`) | none: no DFS backend; one writer at a time | driver and live tests on Dec2023-SP4 and Dec2025-SP5, and a whole site installed (job `columnar`) | full site database (new in 6.0.15); [what works and what does not](../features/6.0/columnar-databases.md#what-works-and-what-does-not) |
| ClickHouse | 24.8 and later (24.8 and 25.8 tested) | none: HTTP through `curl` or PHP's HTTP stream | none: not a site database | none | driver and live tests on 24.8 and 25.8 (job `columnar`) | data table connection and import source (new in 6.0.15); [why not a site](../features/6.0/columnar-databases.md#why-not-a-site-database) |
| CockroachDB (PostgreSQL wire protocol) | 23.2 and later | `pgsql` | setup wizard, kickstarter, `exp:install` (`cockroachdb`) | any number of servers (`expDFSFileHandlerPostgresqlBackend`, in the site's database; measured) | the live suite `pgwire-live` on CockroachDB 25.2, PHP 8.1 and 8.5 | full site database (new in 6.0.15) |
| YugabyteDB (PostgreSQL wire protocol) | 2.20 and later | `pgsql` | setup wizard, kickstarter, `exp:install` (`yugabytedb`) | any number of servers (`expDFSFileHandlerPostgresqlBackend`, in the site's database; measured, no lock timeout) | the live suite `pgwire-live` on YugabyteDB 2.25, PHP 8.1 and 8.5 | full site database (new in 6.0.15) |
| Google Cloud Spanner, PostgreSQL dialect (PGAdapter) | the Spanner emulator, PGAdapter | `pgsql` | none: not a site database | none | the live suite `pgwire-live` on the emulator behind PGAdapter | data-table connection and import (new in 6.0.15) |
| Neon, Supabase, Amazon Aurora PostgreSQL | the services' PostgreSQL (13 and later) | `pgsql` | setup wizard, kickstarter, `exp:install` (`neon`, `supabase`, `aurorapostgresql`) | the PostgreSQL backend (`expDFSFileHandlerPostgresqlBackend`), **untested** | profiles and unit tests only; **not live-tested** | full site database as PostgreSQL, **untested**; profiles new in 6.0.15 |
| Firebird | 4.0 and 5.0 | `pdo_firebird` of PHP 8.4 or later | setup wizard (with `pdo_firebird`), kickstarter, `exp:install` (`firebird`) | none yet: one web server | 4.0 and 5.0 on PHP 8.4 and 8.5 (job `firebird`) | full site database (new in 6.0.15): [Firebird driver](../features/6.0/firebird-database-driver.md) |
| Any database through ODBC | the database's ODBC driver; measured on SQL Server 2022, PostgreSQL 17, MariaDB 11.4, SQLite 3.45 | `pdo_odbc` or `odbc` | setup wizard, kickstarter, `exp:install` (`--db=odbc --db-dialect=sqlserver`, `postgresql`, `mysql` or `db2`) | the dialect's: SQL Server and PostgreSQL over PDO_ODBC, MariaDB/MySQL through `mysqli` | live tests on four databases and both layers, whole sites installed on SQL Server, MariaDB and PostgreSQL (job `odbc`); LocalDB on Windows | full site database on SQL Server, PostgreSQL, MariaDB/MySQL and Db2, data table connections and imports (new in 6.0.15): [A site over ODBC](../features/6.0/odbc-database-driver.md#a-site-over-odbc) |
| MS Access (`.accdb`, `.mdb`) | Access 97 (JET3) to ACE | Windows: `odbc`, `pdo_odbc` with the Access Database Engine x64; Linux: MDBTools programs | none: `exp:access:import` | none | the import on Linux; driver and import on Windows (job `msaccess-windows`) | import, and on Windows a small driver for data tables (new in 6.0.15): [MS Access](../features/6.0/ms-access-support.md) |
| IBM Db2 | 11.5 and 12.1 (11.5.9 and 12.1.6 tested) | `pdo_ibm` or `ibm_db2` with IBM's Data Server Driver | setup wizard, kickstarter, `exp:install` (`db2`) | none yet: one web server | driver and live tests on Db2 12.1 and 11.5, on both PHP layers, and a whole site installed | full site database (new in 6.0.15); [what works and what does not](../features/6.0/db2-database-driver.md#what-works-and-what-does-not) |
| IBM Informix | 14.10 and 15 (14.10.FC9W1 and 15.0.1 tested) | `ibm_db2` with IBM's Data Server Driver, through the DRDA listener | setup wizard, kickstarter, `exp:install` (`informix`) | none yet: one web server | driver and live tests on Informix 15 and 14.10; a whole site installed on 15 outside CI | full site database (new in 6.0.15); [what works and what does not](../features/6.0/informix-database-driver.md#what-works-and-what-does-not) |
| SAP HANA | 2.0 SPS 05 and later, HANA Cloud (HANA, express edition 2.00.088 tested) | `odbc` or `pdo_odbc` with SAP's HANA ODBC driver (`HDBODBC`) | setup wizard (when the HANA ODBC driver is registered), kickstarter, `exp:install` (`hana`) | none yet: one web server | driver, live and kernel schema tests on HANA, express edition, both ODBC layers (job `hana`) | full site database (new in 6.0.15); [what works and what does not](../features/6.0/hana-database-driver.md#what-works-and-what-does-not) |
| SAP ASE (Sybase) | written for 15.7 and 16.0 | `pdo_dblib` (FreeTDS) or `pdo_odbc` | kickstarter, `exp:install` (`ase`); not offered by the setup wizard | none | DB-less tests only (testsuite `ase`): no ASE server was available | a driver, **not tested against a server** (new in 6.0.15); [SAP ASE driver](../features/6.0/ase-database-driver.md) |
| Apache Cassandra, ScyllaDB (CQL) | Cassandra 4.0 to 5.0, ScyllaDB 2025.1 and later (5.0.9 and 2025.1.17 tested) | PHP 8.1 and the library `mroosz/php-cassandra` | none: not a site database | none | the live suite `cassandra-live` on Cassandra 5.0 and ScyllaDB 2025.1, PHP 8.1 and 8.5 | data-table connection and import (new in 6.0.15); [why no site](../features/6.0/cassandra-scylladb-driver.md#why-no-site-runs-on-cassandra) |
| Couchbase | Server 7.2 and later, Community or Enterprise (7.6.2 and 7.2.4 tested) | `curl` (the Query service's REST API) | none: not a site database | none | driver and live tests on Community 7.6.2 and 7.2.4 (job `couch`) | data table connections and import (new in 6.0.15): [Couchbase driver](../features/6.0/couchbase-driver.md) |
| Apache CouchDB | 3.3 and 3.4 (3.4.3 and 3.3.3 tested) | `curl` and `sqlite3` | none: not a site database | none | driver and live tests on 3.4.3 and 3.3.3 (job `couch`) | data table connections and import (new in 6.0.15): [CouchDB driver](../features/6.0/couchdb-driver.md) |

### Engine parity, measured

On 18 and 19 November 2026 the demo site package (`sevenx_multisite`) was installed with the kickstarter, from the
same kernel, on SQLite 3 (the reference), MongoDB 8.0 and Oracle AI Database 26ai Free, and the same pages were
fetched from each installation and compared: the page's status and title, its headings, the layout blocks, the
table rows, the links and the visible text, with dates, times and the site's own address masked.

| | SQLite 3 | MongoDB | Oracle |
|---|---|---|---|
| Installation (kickstarter, 16 steps) | 0 errors, 54–128 s | 0 errors, 588–916 s | 0 errors, 901–1030 s (1502 s before the search index was batched) |
| Migrations after the installation | 4 applied | 4 applied (the run hung before: see below) | 4 applied |
| Pages compared (151 front end, 299 admin) | reference | 405 of 450 identical | 424 of 450 identical |
| The same pages before the 6.0.15 fixes | not applicable | 187 of 380 identical | 115 of 380 identical, with help built during the run |
| Content objects, URL links, relation lists, layouts | 380, 910, 196, 24 | the same | the same |
| Create, publish, new version, move with URL alias and subtree, roles, tags, search, remove (17 checks) | 17 passed | 17 passed | 17 passed |
| Cronjob parts `global`, `frequent`, `infrequent` | no errors | no errors | no errors |

**What the remaining differences are.** None of them is a feature that works on one engine and not on another:

- Lists sorted by a value that several items share (the showcase items have one publication date, the recently
  modified classes and layouts one time) come out in another order: each engine returns ties in its own order.
- Oracle, like PostgreSQL, sorts NULL last in ascending order (a role's policies sorted by limitation).
- Values of the installation itself: audit event ids, migration run ids, the sandbox's path, its crontab, the
  order of the active extensions (`ezoracle` is activated for an Oracle site).
- Setup > System information shows the SQL query cache only where it applies (not on MongoDB).
- On MongoDB, the German URLs of the Bold site take the German path of the parent folders where the SQL engines
  keep the English one, and the search for "running" finds 26 objects where the SQL engines find 29.

**What the comparison found and 6.0.15 fixed.** MongoDB: SQL the adapter could not translate returned nothing (the
SQL fallback answers it now); `LIKE` did not match text over several lines, so the installer left every object
relation list unresolved; object names came from the wrong translation; tag pages listed every node; a moved node
kept its old path and lost its URL alias; a role given twice on different subtrees counted once; unactivated users
listed enabled accounts; the security activity, the user audit, the role figures, the order statuses' order, the
URL list and SQLI Import's tables. Oracle: comparisons with `''` on CLOB columns failed, the default admin layouts
and 495 URL links of the seed data did not reach the database, and the search index was written word by word. Both:
`DatabaseAction=remove` left the tables and collections of extensions with the previous installation's rows, and
a migration run hung on a MongoDB backup (`git_manager`).

The scripts that ran the comparison are kept with the development tools of the project; they need nothing but the
kickstarter, a throwaway database per engine and PHP's built-in web server.

### Test coverage (CI)

What the project's continuous integration (`.github/workflows/`) runs on every push, per database. "Driver unit
tests" means tests that open a real database file or test the driver's SQL without a server; "database tests" means
the legacy toolkit's tests run against a live server with a throw-away database per test.

| Database | In CI | How |
|---|---|---|
| 1. SQLite 3 | yes, driver unit tests | the PHPUnit job on PHP 8.1, 8.2, 8.3, 8.4, 8.5 and 8.6 loads `sqlite3`; the SQLite tests in `tests/tests/lib/ezdb/` check the driver, partly on an in-memory or temporary database (query counts, the schema mirror of `kernel/sql/sqlite/`) and partly by reading its settings (the transaction wait) |
| 2. PostgreSQL | yes, database tests | the jobs "Database tests (postgresql 13, 15, 18 and 19, PHP 8.3)" with a `postgres:<version>` service, the PGDG client of that version and `pgcrypto`, `tests/runtests.php --dsn postgresql://... --db-per-test`; the DFS backend on PostgreSQL 13 to 19 |
| 3. MongoDB | adapter unit tests, and the migrations' live tests | the PHPUnit job loads `mongodb` and installs `mongodb/mongodb`; the `mongodb` suite (adapter tests without a server) runs; the job "Database tests (mongodb, PHP 8.3)" runs the `mongodb-live` tests of the migrations (`--filter '^expMigration'`) against a `mongo:7` service; the DFS backend job uses MongoDB 8.0; the rest of the `mongodb-live` group needs running MongoDB and MySQL servers and is not run in CI |
| 4. MariaDB | yes, a whole site | the job `odbc` installs a whole site on `mariadb:11.4` over ODBC (dialect `mysql`) and fetches its pages; the nightly container image test installs a site on MariaDB 11.8; the native `mysqli` suites run on MySQL 8.0 (same driver) |
| 5. Oracle | the DFS cluster backend | the job "cluster-oracle" runs the Oracle DFS backend's tests against Oracle Free 23 with `oci8`; Oracle-specific kernel tests skip on other engines |
| 6. MySQL | yes, database tests | the job "Database tests (mysql, PHP 8.3)" with a `mysql:8.0` service |
| 7. SQL Server | yes, driver, live and DFS tests | the job "sqlserver" with `mcr.microsoft.com/mssql/server` 2017, 2019, 2022 and 2025 and ODBC Driver 18, on `sqlsrv`, `pdo_sqlsrv` and `pdo_odbc` and PHP 8.1 to 8.5; the job "SQL Server LocalDB smoke" on Windows with PHP 8.4 |
| Firebird | yes, driver, live and kernel schema tests | the job "firebird" with `firebirdsql/firebird` 5 and 4 as service containers and `pdo_firebird`, PHP 8.4 and 8.5 |
| DuckDB | yes, driver, live tests and a whole site | the job `duckdb` on DuckDB 2.0.1 (PHP 8.5) and 1.5.6 (PHP 8.3); on 2.0.1 it installs a site and fetches its front page and admin login |
| libSQL | yes, driver, live tests and a whole site | the job `libsql` with sqld 0.24.33 as a service container (PHP 8.5 and 8.3): the suites `libsql` and `libsql-live`; on PHP 8.5 it installs a site on the server and fetches its front page and admin login |
| IBM Db2, IBM Informix | yes, driver, live and kernel schema tests, a whole site on Db2 | the job "db2" with Db2 Community Edition 12.1 and 11.5 and Informix Developer Edition 15 and 14.10 as containers, `pdo_ibm` and `ibm_db2`, PHP 8.5 and 8.3 |
| SAP HANA | yes, driver, live and kernel schema tests | the job "hana" with `saplabs/hanaexpress` and SAP's HANA ODBC driver from the image, PHP 8.5 on `odbc` and `pdo_odbc` |
| SAP ASE | DB-less tests only | the job "hana" runs the testsuite `ase`; there is no ASE image |
| MonetDB, ClickHouse | yes, driver and live tests | the testsuite `columnar` and the job "Columnar", which runs `columnar-live` against MonetDB Dec2025-SP5 with ClickHouse 25.8 (PHP 8.5) and MonetDB Dec2023-SP4 with ClickHouse 24.8 (PHP 8.1), and installs a whole site on MonetDB |
| ODBC | yes, driver and live tests | the job `odbc` on Linux (SQL Server, PostgreSQL, MariaDB and SQLite, `pdo_odbc` and `odbc`); the Windows job "ODBC on Windows" against LocalDB |
| MS Access | import and driver | the import's live test on Linux with MDBTools; the job `msaccess-windows` (windows-2022, windows-2025, Access Database Engine 2016 x64, PHP 8.4) for the driver and the import |
| PostgreSQL wire protocol | yes, driver and live tests | the testsuite `pgwire` in the PHPUnit job; the job "PostgreSQL wire protocol" runs `pgwire-live` against CockroachDB 25.2, YugabyteDB 2.25 and the Spanner emulator behind PGAdapter, PHP 8.1 and 8.5. Neon, Supabase and Aurora: unit tests only |
| MySQL protocol | yes, driver and live tests | the testsuite `mysqlwire`; the job `mysqlwire` runs `mysqlwire-live` against TiDB 8.5, Vitess (`vttestserver`) and SingleStore (dev image) in containers. Xpand and Aurora MySQL: tests without a server only |
| Cassandra and ScyllaDB | yes, driver, data table and import tests | the testsuite `cassandra` in the PHPUnit job; the job "Cassandra and ScyllaDB" runs `cassandra-live` against Cassandra 5.0 and ScyllaDB 2025.1 (with authentication), PHP 8.1 and 8.5 |
| Couchbase, Apache CouchDB | yes, driver, data table and import tests | the job `couch` runs the testsuites `couch` and `couch-live` against Couchbase Server Community 7.6.2 and CouchDB 3.4.3 (PHP 8.5) and 7.2.4 and 3.3.3 (PHP 8.1) in containers |

PHP 8.0, the oldest supported version, and PHP 7.4 (usable without support) are checked by the Quality workflow with
a syntax check of every PHP file and a boot smoke test without a database. The test suites and how to run them
locally are described in [Continuous integration](../specifications/6.0/continuous-integration.md).

## Limits and planned work

### Known limits in short

What to know before you choose, gathered from the sections above:

- **SQLite 3** writes one transaction at a time, queued, on one host or on the LiteFS primary.
- **MongoDB** answers SQL it cannot translate (joins, `UNION`, sub-selects) with its SQL fallback; it has no SQL
  query cache and no SQL update files ([MongoDB limits](#mongodb-limits)).
- **Oracle** runs in CI through its DFS backend; the full engine parity check runs by hand against Oracle AI
  Database 26ai Free.
- **Microsoft SQL Server and Azure SQL** have no schema update files yet, and xne upgrades them once it has a
  verified backup for them.
- **Firebird, IBM Db2, IBM Informix and SAP HANA** serve a site from one web server (no DFS backend yet);
  **DuckDB** and **MonetDB** let one writer write at a time.
- The **11 experimental** databases are ready to try and are confirmed for production once a live test runs them.
- Upgrades with **xne** cover five engines; every other database is upgraded with `exp:upgrade` after your own
  backup.

### Planned databases, with what each would take

Two kinds of work are planned. First, databases that speak a protocol Exponential already has a driver for (the
PostgreSQL, MySQL, SQLite and MongoDB families, and anything with an ODBC driver): they need measuring, not new code,
and each is listed in the [At a glance](#at-a-glance) table only once a site or a data table connection has run on it
here. Second, databases that need new driver work. Sizes are estimates (S: days, M: one to two weeks, L: more).

> **Note:** Nothing on this list is a promise of a release.

<!-- exp-db-planned:start -->
| Databases | Kind of work | Realistic level | Approach | Size |
|---|---|---|---|---|
| Amazon DocumentDB, Azure Cosmos DB for MongoDB (request units and vCore) | verify against the services | DocumentDB and Cosmos DB (request units): data tables expected; vCore: full site expected | drivers and profiles on main; needs an AWS and an Azure account (no emulator: the Cosmos DB emulator with the MongoDB API no longer starts) | S |
| Snowflake, Google BigQuery, a Databricks SQL Warehouse, Teradata, Progress OpenEdge, FileMaker Server and Ingres | verify against the services | data tables and import | dialects of the generic ODBC driver on main; needs accounts or licences; Exasol and the Databricks dialect are measured | S each |
| Cloudflare D1 | verify against the service | a small data table at most | the driver is on main; one HTTPS request per statement against Cloudflare's API limits rules out a site | S |
| Amazon Neptune, Riak KV, and the services behind the emulators (DynamoDB, Firestore, Datastore, Cosmos DB for NoSQL) | verify against the services | import (Neptune: data tables and import) | the readers and drivers are on main and measured against Neo4j and the emulators; Riak's image does not start under podman | S |
| A site database on a cloud document database (DynamoDB, Firestore, Cosmos DB for NoSQL) | new driver work | full site | a document adapter like MongoDB's | L |
| SurrealDB as a site database | new driver work | full site to verify | SurrealQL is close enough to SQL to try a site driver beside the data-table one | M to L |
| Redis and Valkey as a primary store | not planned | caching and import only | Valkey stays a cache (sevenx_valkey_cache); no tables, no joins | not applicable |
| InterBase, Sybase before SAP, Apache Derby, H2 and HSQLDB | profiles drafted, not on main yet | data tables and import, InterBase possibly a site | InterBase through the Firebird driver with a profile, Sybase through the SAP ASE driver (no server to test against); Derby, H2 and HSQLDB through ODBC, where the first runs found work left: H2's PostgreSQL server refuses psqlODBC's `SET extra_float_digits`, HyperSQL's breaks on a doubled quote, Derby needs IBM's CLI driver installed | S to M |
<!-- exp-db-planned:end -->

## Related pages

- [Exponential Databases](../DATABASES.md): the overview of every database and the source of truth for its status.
- [PostgreSQL](../features/6.0/postgresql-database.md), [MariaDB and MySQL](../features/6.0/mariadb-and-mysql-database.md)
  and [Oracle](../features/6.0/oracle-database.md): one page each, as every other database has.
- [Choosing a database](choosing-a-database.md): every database of 6.0.15 in one matrix, with a guide per use case.
- [Chapter 9, Databases](../install/09-databases.md): the operator's reference for every engine.
- [Chapter 2, Requirements](../install/02-requirements.md#26-databases) and [OS support](os-support.md).
- [Moving off an old database](moving-off-an-old-database.md), [Exponential on Windows](exponential-on-windows.md).
- [Microsoft SQL Server driver](../features/6.0/sqlserver-database-driver.md),
  [Databases of the PostgreSQL wire protocol](../features/6.0/postgresql-wire-databases.md),
  [Databases that speak the MySQL protocol](../features/6.0/mysql-wire-databases.md),
  [Firebird driver](../features/6.0/firebird-database-driver.md), [DuckDB driver](../features/6.0/duckdb-database-driver.md),
  [libSQL and Turso driver](../features/6.0/libsql-database-driver.md),
  [ODBC driver](../features/6.0/odbc-database-driver.md), [MS Access support](../features/6.0/ms-access-support.md),
  [Clustering in Exponential 6.0](../features/6.0/clustering-overview.md).
- [SQLite database support](../features/6.0/sqlite-database.md),
  [SQLite: transactions queue for the write lock](../bc/6.0/sqlite-transactions.md),
  [The SQLite3 database driver](../specifications/6.0/sqlite3-database-driver.md).
- [MongoDB as the database](../features/6.0/mongodb-database-support.md) and the
  [MongoDB kernel support porting reference](../bc/6.0/MONGODB_KERNEL_SUPPORT_EXPANSION.md).
- [SQLite and Oracle drivers](../specifications/6.0/database-drivers-sqlite-oracle.md),
  [Database drivers and installers, September 2026](../specifications/6.0/database-drivers-2026-09.md).
- [SQL query cache](../bc/6.0/sql-query-cache.md), [Installing in one command](../features/6.0/install-in-one-command.md),
  [Kickstarter](../features/6.0/kickstarter-cli.md), [System information](../guides/system-information.md).
- [Free documentation](free-documentation.md): these pages are free to copy, translate and improve.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](partners/partners-start-here.md) and [How to apply](partners/how-to-apply.md).
<!-- exp-partner-block:end -->
