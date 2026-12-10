---
title: Datenbankunterstützung
audience: admin, developer
category: install-upgrade
order: 10
summary: Exponential 6.0.15 unterstützt sieben Hauptdatenbanken (SQLite 3, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL, Microsoft SQL Server mit Azure SQL) und insgesamt 27 unterstützte Site-Datenbanken, dazu 11 experimentelle Site-Datenbanken und 36 Datentabellen-Verbindungen und Importquellen (74 Produkte); mit einer Gliederung, der Unterstützungsstufe jeder Datenbank auf einen Blick, jeder Datenbank in der offiziellen Reihenfolge, den protokollkompatiblen Produkten, Konfiguration, Versionen, PHP-Erweiterungen, Installern, Upgrades mit xne, Clustering, Backup und Wiederherstellung, Testabdeckung, den Grenzen und den geplanten Datenbanken.
keywords: Datenbank, Datenbanken, unterstützte Datenbanken, Unterstützungsmatrix, support matrix, Unterstützungsstufen, geplante Datenbanken, AlloyDB, TimescaleDB, Citus, Percona, Dolt, OceanBase, SQLCipher, LiteFS, rqlite, Cloudflare D1, DocumentDB, Cosmos DB, FerretDB, Snowflake, BigQuery, Databricks, Teradata, DynamoDB, Firestore, Neo4j, SurrealDB, Odoo, Firebird, pdo_firebird, DuckDB, FFI, libSQL, sqld, Turso, Hrana, ODBC, MS Access, exp:access:import, TiDB, Vitess, PlanetScale, SingleStore, Xpand, Aurora, CockroachDB, YugabyteDB, Spanner, Neon, Supabase, Azure SQL, expSQLServerDB, pdo_sqlsrv, pdo_odbc, Datenbanktreiber, Sicherung, Wiederherstellung, Migration, Zeichensatz, Anforderungen, Versionen, Testabdeckung, Engine-Parität, SQLite, SQLite3, PostgreSQL, Postgres, MongoDB, MariaDB, MySQL, Oracle, ezoracle, oci8, pgsql, mysqli, sqlite3, mongodb, Microsoft SQL Server, MSSQL, SQL Server, sqlsrv, xrowmssql, xrow, FreeTDS, dblib, DatabaseImplementation, DatabaseSettings, site.ini, database, databases, supported databases, backup, restore, migration, character set, utf8mb4, AL32UTF8, CI, requirements, versions, Couchbase, SQL++, N1QL, CouchDB, Mango, exp:couchbase:import, exp:couchdb:import
featured: true
context: setup/info, setup/systemupgrade, dse
type: help
---

# Datenbankunterstützung

**Exponential 6.0.15 unterstützt sieben Hauptdatenbanken**, in dieser offiziellen Reihenfolge: SQLite 3 (der
Standard), PostgreSQL (der empfohlene Datenbankserver), MongoDB, MariaDB, Oracle, MySQL sowie Microsoft SQL Server mit
Azure SQL. Darüber hinaus läuft eine ganze Website auf **20 weiteren unterstützten Datenbanken**: sieben mit eigenen
Kernel-Treibern (Firebird, DuckDB, libSQL, IBM Db2, IBM Informix, SAP HANA und MonetDB) und 13 Produkte, die das
MySQL-, PostgreSQL- oder MongoDB-Protokoll sprechen. Das sind **27 unterstützte Site-Datenbanken**, jede mit Treiber,
Installer-Pfad und Continuous Integration gegen einen laufenden Server. **11 weitere** tragen eine Website über einen
Treiber oder ein Profil, das bereitsteht, aber noch nicht gegen einen laufenden Server getestet ist (experimentell),
und **36 weitere** dienen als Datentabellen-Verbindungen oder Importquellen: **74 Datenbankprodukte** mit Namen,
dazu jede weitere Datenbank mit ODBC-Treiber als Datentabellen-Verbindung.

Diese Seite richtet sich an Administratoren, die die Datenbank einer Exponential-Site auswählen, installieren und
betreiben, und an Entwickler, deren Code auf jeder Datenbank funktionieren muss. Sie zeigt, welche Datenbanken
Exponential unterstützt, in welcher Reihenfolge sie empfohlen werden, was jede braucht, wie Sie jede konfigurieren,
installieren, aktualisieren, clustern und sichern, und wie gründlich jede getestet wird. Jede Angabe wurde am Code und
an der Continuous Integration der Linie 6.0.15 überprüft.

**Auf dieser Seite**

1. [Wie viele Datenbanken Exponential unterstützt](#wie-viele-datenbanken-exponential-unterstützt)
2. [Auf einen Blick](#auf-einen-blick): jede Datenbank in einer Tabelle
3. [Eine Datenbank wählen](#eine-datenbank-wählen):
   [die offizielle Reihenfolge](#die-unterstützten-datenbanken-in-ihrer-reihenfolge),
   [1. SQLite 3](#1-sqlite-3-der-standard), [2. PostgreSQL](#2-postgresql), [3. MongoDB](#3-mongodb),
   [4. MariaDB](#4-mariadb), [5. Oracle](#5-oracle), [6. MySQL](#6-mysql),
   [7. Microsoft SQL Server und Azure SQL](#7-microsoft-sql-server-und-azure-sql), [Odoo](#odoo)
4. [Weitere Site-Datenbanken](#weitere-site-datenbanken):
   [Firebird](#firebird), [DuckDB](#duckdb), [libSQL, Turso und rqlite](#libsql-turso-und-rqlite),
   [IBM Db2 und IBM Informix](#ibm-db2-und-ibm-informix), [SAP HANA](#sap-hana), [SAP ASE](#sap-ase-sybase),
   [MonetDB](#monetdb), [ODBC](#odbc)
5. [Protokollkompatible Datenbanken](#protokollkompatible-datenbanken):
   [PostgreSQL-Protokoll](#datenbanken-mit-dem-postgresql-protokoll),
   [MySQL-Protokoll](#datenbanken-die-das-mysql-protokoll-sprechen),
   [MongoDB-Protokoll](#datenbanken-mit-dem-mongodb-protokoll)
6. [Datentabellen-Verbindungen und Importquellen](#datentabellen-verbindungen-und-importquellen):
   [ClickHouse](#clickhouse), [Cassandra und ScyllaDB](#apache-cassandra-und-scylladb),
   [Couchbase und CouchDB](#couchbase-und-apache-couchdb), [Microsoft Access](#microsoft-access)
7. [Konfiguration](#konfiguration):
   [DatabaseSettings in site.ini](#die-einstellungen-databasesettings-in-siteini),
   [Versionen](#versionen-am-code-überprüft), [PHP-Erweiterungen](#php-erweiterungen),
   [Zeichensätze](#zeichensätze-und-kollationen), [welche Datenbank eine Site verwendet](#welche-datenbank-verwendet-meine-site)
8. [Installation und Upgrades](#installation-und-upgrades):
   [Installer](#unterstützung-durch-die-installer), [Upgrades mit xne](#upgrades-mit-xne),
   [Umzug auf eine andere Datenbank](#eine-site-auf-eine-andere-datenbank-umziehen)
9. [Clustering und Skalierung](#clustering-und-skalierung):
   [DFS-Backends und Lesereplikate](#dfs-cluster-backends-und-lesereplikate),
   [Performance](#performance-und-skalierung)
10. [Backup und Wiederherstellung](#backup-und-wiederherstellung)
11. [Tests und Qualität](#tests-und-qualität):
    [Unterstützungsmatrix](#unterstützungsmatrix), [Engine-Parität](#engine-parität-gemessen),
    [Abdeckung in der CI](#testabdeckung-ci)
12. [Grenzen und geplante Arbeit](#grenzen-und-geplante-arbeit):
    [die Grenzen in Kürze](#die-grenzen-in-kürze), [geplante Datenbanken](#geplante-datenbanken-und-was-jede-bräuchte)
13. [Verwandte Seiten](#verwandte-seiten)

> **Hinweis:** Der Überblick über jede Datenbank, mit der Exponential arbeitet, und die maßgebliche Quelle für ihren
> Stand ist [Exponential-Datenbanken](../DATABASES.md). Diese Seite enthält die Einzelheiten dahinter. Das
> Schritt-für-Schritt-Kapitel für den Betrieb ist [Kapitel 9 der Installationsanleitung, Datenbanken](../installation/09-datenbanken.md),
> eine Entscheidungshilfe je Einsatzzweck steht auf [Eine Datenbank wählen](datenbank-waehlen.md).

## Wie viele Datenbanken Exponential unterstützt

Die Zahlen folgen den Statusbegriffen von [Exponential-Datenbanken](../DATABASES.md#was-die-statusbegriffe-bedeuten):
**unterstützt** heißt ein Treiber im Kernel (für Oracle in der Erweiterung `ezoracle`, die `composer.json` verlangt),
ein Pfad in den Installern und eine Continuous Integration, die ihn gegen einen laufenden Server ausführt;
**experimentell** heißt, Treiber und Installer-Pfad gibt es und sie bestehen ihre Tests ohne Server, aber kein CI-Job
führt sie gegen einen laufenden Server aus.

| Kategorie | Anzahl | Datenbanken |
|---|---|---|
| Unterstützte Hauptdatenbanken, die offizielle Reihenfolge | **7** | SQLite 3, PostgreSQL, MongoDB, MariaDB, Oracle, MySQL, Microsoft SQL Server (Azure SQL läuft auf demselben Treiber) |
| Weitere unterstützte Site-Datenbanken, eigene Kernel-Treiber | **7** | Firebird, DuckDB, libSQL (sqld), IBM Db2, IBM Informix, SAP HANA, MonetDB |
| Weitere unterstützte Site-Datenbanken, MySQL-Protokoll | **7** | TiDB, Vitess und PlanetScale, SingleStore, Percona Server, Percona XtraDB Cluster, Dolt, OceanBase |
| Weitere unterstützte Site-Datenbanken, PostgreSQL-Protokoll | **5** | CockroachDB, YugabyteDB, AlloyDB Omni, TimescaleDB, Citus |
| Weitere unterstützte Site-Datenbanken, MongoDB-Protokoll | **1** | FerretDB |
| **Unterstützte Site-Datenbanken insgesamt** | **27** | die fünf Zeilen darüber |
| Experimentelle Site-Datenbanken | **11** | MariaDB Xpand, Amazon Aurora MySQL, Neon, Supabase, Amazon Aurora PostgreSQL, Amazon DocumentDB, Azure Cosmos DB for MongoDB, Turso, rqlite, SQLCipher, SAP ASE |
| Datentabellen-Verbindungen und Importquellen | **36** | ClickHouse, Cassandra, ScyllaDB, Couchbase, CouchDB, Microsoft Access, Spanner (PostgreSQL-Dialekt), StarRocks, Apache Doris, Manticore Search, QuestDB, Materialize, RisingWave, CrateDB, Exasol, Databricks, Snowflake, BigQuery, Teradata, OpenEdge, FileMaker, Ingres, Redis, Valkey, RethinkDB, RavenDB, Riak KV, Neo4j, ArangoDB, SurrealDB, Amazon Neptune, DynamoDB, Firestore, Datastore, Cosmos DB for NoSQL, Cloudflare D1 |
| **Datenbankprodukte insgesamt** | **74** | dazu jede weitere Datenbank mit ODBC-Treiber, als Datentabellen-Verbindung |

**ODBC** ist ein Weg, keine eigene Datenbank: der allgemeine ODBC-Treiber trägt eine ganze Website auf SQL Server,
PostgreSQL, MariaDB und MySQL (unterstützt) und auf Db2 (experimentell), und diese Datenbanken sind oben einmal gezählt.
**Odoo** ist eine Anwendung, keine Datenbank: es läuft neben Exponential auf demselben PostgreSQL-Server
([Odoo](#odoo)). rqlite und SQLCipher haben bei einer Messung von Hand eine ganze Website installiert und betrieben;
sie zählen als experimentell, bis ein CI-Job sie ausführt.

**Warum andere Seiten „sieben“ oder „fünf“ sagen.** „Sieben Datenbanken“ ist die offizielle Liste der unterstützten
Hauptdatenbanken, die erste Zeile der Tabelle. „Fünf Datenbank-Engines“ ist das, was [xne](#upgrades-mit-xne) mit
geprüfter Sicherung und exaktem Zurückrollen aktualisiert: SQLite, PostgreSQL, MariaDB und MySQL (ein Treiber, eine
Engine), MongoDB und Oracle. Beide Zahlen stimmen für das, was sie zählen.

## Auf einen Blick

Jede Datenbank, die Exponential 6.0.15 erreicht, eine Zeile je Produkt, mit dem, was sie kann. Dieselbe Tabelle steht
auf [network.se7enx.com/databases/](https://network.se7enx.com/databases/) und auf se7enx.com; alle drei kommen aus
einer Liste von Fakten, am 28. November 2026 gegen den Code des Hauptzweigs geprüft.

Die Spalten:

- **Datentabellen**: eine [Datentabellen-Verbindung](../funktionen/6.0/datentabellen.md) kann auf ihr Tabellen anlegen,
  lesen und schreiben.
- **Ganze Website**: die Installer legen das Kernel-Schema und ein Website-Paket in ihr an, und die Website läuft aus
  ihr. „Ungetestet“ heißt: Treiber und Profil gibt es, und sie bestehen ihre Tests ohne Server, aber auf diesem Produkt
  wurde hier noch keine Website installiert.
- **DFS**: sie kann die Datei-Metadaten eines DFS-Clusters aufnehmen (`exp:cluster:enable`).
- **Cluster mit mehreren Servern**: mehrere Webserver bedienen eine Website aus ihr.
- **Setup-Assistent**: vom Installer im Browser angeboten, und mit welcher PHP-Erweiterung (`eZSetupDatabaseMap()` in
  `kernel/setup/ezsetupcommon.php`, `kernel/setup/steps/ezstep_database_choice.php`).
- **`exp:install` / Kickstarter**: der Name für `--db=` des Konsolen-Installers; der Kickstarter nimmt dieselben
  Datenbanken.
- **xne-Upgrade getestet**: ein Upgrade einer installierten Website mit xne und ein exaktes Zurückrollen von Dateien und
  Datenbank ([Aktualisieren mit xne](../anleitungen/aktualisieren-mit-xne.md#datenbanken)).

> [!NOTE]
> xne lehnt jede Datenbank ab, für die es keine geprüfte Sicherung hat.

<!-- exp-db-levels:start -->
| Datenbank | Datentabellen | Ganze Website | DFS | Cluster mit mehreren Servern | Setup-Assistent | `exp:install` / Kickstarter | xne-Upgrade getestet |
|---|---|---|---|---|---|---|---|
| **Etabliert** |  |  |  |  |  |  |  |
| [SQLite 3](../funktionen/6.0/sqlite-datenbank.md) | ja | ja, der Standard | nur eine Maschine (das SQLite-Backend); ein LiteFS-Cluster hält seine Dateimetadaten in einer Server-Datenbank | ja, mit LiteFS: ein Primary schreibt, Lesereplikate auf den anderen Knoten, Schreibvorgänge werden zum Primary weitergeleitet; Litestream für laufende Sicherung und Wiederherstellung (kein zweiter Schreiber) | ja, vorausgewählt (sqlite3) | `sqlite`, der Standard | ja: Linux und Windows, exaktes Zurückrollen |
| [PostgreSQL](../funktionen/6.0/postgresql-datenbank.md) | ja | ja, der empfohlene Server (13 bis 19) | ja | ja, mit Lesereplikaten | ja (pgsql) | `pgsql` | ja: exaktes Zurückrollen, auch eines fehlgeschlagenen Schritts |
| [MongoDB](../funktionen/6.0/mongodb-datenbankunterstuetzung.md) | ja | ja, über einen Adapter (6.0 und neuer) | ja | ja | ja (mongodb) | `mongodb` | ja: ein voller Nachweislauf, exaktes Zurückrollen |
| [MariaDB](../funktionen/6.0/mariadb-und-mysql-datenbank.md) | ja | ja | ja | ja, mit Lesereplikaten | ja, als MariaDB / MySQL Improved (mysqli) | `mariadb` | ja: exaktes Zurückrollen, auch eines fehlgeschlagenen Schritts |
| [Oracle](../funktionen/6.0/oracle-datenbank.md) | ja | ja, 19c und neuer (ezoracle) | ja | ja, mit Lesereplikaten | ja (oci8) | `oracle` | ja: ein voller Nachweislauf, exaktes Zurückrollen |
| [MySQL](../funktionen/6.0/mariadb-und-mysql-datenbank.md) | ja | ja | ja | ja, mit Lesereplikaten | ja, als MariaDB / MySQL Improved (mysqli) | `mysql` | ja: Treiber und Weg von MariaDB, getestet auf MariaDB |
| **Nebeneinander auf demselben Datenbankserver** |  |  |  |  |  |  |  |
| [Odoo](#odoo) | noch kein Odoo-Connector: Produkte, Kunden, Bestellungen und Lagerbestand über die APIs von Odoo abzugleichen ist geplant | ja, nebeneinander: Odoo läuft auf PostgreSQL, und Exponential läuft auf demselben PostgreSQL-Server oder -Cluster in einer eigenen Datenbank | ja, auf diesem PostgreSQL | ja, auf diesem PostgreSQL mit seinen Lesereplikaten | ja (pgsql) | `pgsql` | ja, als PostgreSQL: die eigene Datenbank von Exponential, exaktes Zurückrollen |
| **SQL Server, Firebird und DuckDB** |  |  |  |  |  |  |  |
| [Microsoft SQL Server](../funktionen/6.0/sqlserver-datenbanktreiber.md) | ja | ja (2017 bis 2025) | ja | ja, Always-On-Lesereplikate | ja, mit sqlsrv oder pdo_sqlsrv | `sqlserver` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Azure SQL](../funktionen/6.0/sqlserver-datenbanktreiber.md) | ja | ja, der SQL-Server-Treiber (Database und Managed Instance; der Dienst läuft nicht in der CI) | ja | ja | ja, als Microsoft SQL Server | `sqlserver` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Firebird](../funktionen/6.0/firebird-datenbanktreiber.md) | ja | ja (4.0 und 5.0, PHP 8.4 und neuer) | nein | nein: ein Webserver | ja, mit pdo_firebird | `firebird` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [DuckDB](../funktionen/6.0/duckdb-datenbanktreiber.md) | ja | ja, kleine und überwiegend gelesene Websites (ein Schreiber zur Zeit) | nein | nein: ein Webserver | ja, mit ffi und ffi.enable=true | `duckdb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| **MySQL-Protokoll** |  |  |  |  |  |  |  |
| [TiDB](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja (gemessen auf 8.5) | ja (gemessen) | ja | ja, mit mysqli | `tidb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Vitess / PlanetScale](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja, in einem nicht geshardeten Keyspace (gemessen auf Vitess) | ja (gemessen auf Vitess) | ja | ja, mit mysqli | `vitess` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [SingleStore](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja (gemessen auf 10.10) | ja (gemessen) | ja | ja, mit mysqli | `singlestore` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [MariaDB Xpand](../funktionen/6.0/mysql-wire-datenbanken.md) | ja, ungetestet | ungetestet (ein Profil) | ungetestet | ungetestet | ja, mit mysqli | `xpand` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Amazon Aurora MySQL](../funktionen/6.0/mysql-wire-datenbanken.md) | ja, ungetestet | ungetestet (ein Profil) | ungetestet | ungetestet | ja, mit mysqli | `aurora` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Percona Server](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja (gemessen auf 8.4: Kerneltests, Installation einer Website) | wie MySQL, ungetestet | wie MySQL, ungetestet | ja, mit mysqli | `percona` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Percona XtraDB Cluster](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja (gemessen auf 8.4, ein Knoten; unsichtbare Primärschlüssel für Tabellen von Paketen) | wie MySQL, ungetestet | Schreiben an einen Knoten (Galera), ungetestet | ja, mit mysqli | `pxc` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Dolt](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja (gemessen, Server 8.0.31) | wie MySQL, ungetestet | ungetestet | ja, mit mysqli | `dolt` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [OceanBase (MySQL-Modus)](../funktionen/6.0/mysql-wire-datenbanken.md) | ja | ja (gemessen auf CE 4.4; ein Benutzer eines Mandanten) | wie MySQL, ungetestet | ungetestet | ja, mit mysqli | `oceanbase` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [StarRocks](../funktionen/6.0/mysql-wire-datenbanken.md) | ja (gemessen auf 4.1) | nein: keine Transaktionen über mehrere Anweisungen, keine Fremdschlüssel | nein | nein | nein | nein | entfällt |
| [Apache Doris](../funktionen/6.0/mysql-wire-datenbanken.md) | ja (gemessen auf 2.1) | nein: keine Transaktionen über mehrere Anweisungen, keine Fremdschlüssel | nein | nein | nein | nein | entfällt |
| [Manticore Search](../funktionen/6.0/mysql-wire-datenbanken.md) | ja (gemessen auf 32.1; auch ein Such-Backend) | nein: keine Datenbanken, keine Transaktionen | nein | nein | nein | nein | entfällt |
| **PostgreSQL-Protokoll** |  |  |  |  |  |  |  |
| [CockroachDB](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja | ja (gemessen auf 25.2) | ja (gemessen) | ja | ja, mit pgsql | `cockroachdb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [YugabyteDB](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja | ja (gemessen auf 2.25) | ja (gemessen; ohne Lock-Timeout) | ja | ja, mit pgsql | `yugabytedb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Neon](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja, ungetestet | ungetestet (ein PostgreSQL-Profil) | ungetestet | ungetestet | ja, mit pgsql | `neon` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Supabase](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja, ungetestet | ungetestet (ein PostgreSQL-Profil) | ungetestet | ungetestet | ja, mit pgsql | `supabase` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Amazon Aurora PostgreSQL](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja | ungetestet (ein PostgreSQL-Profil) | ungetestet | ungetestet | ja, mit pgsql | `aurorapostgresql` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Google Cloud Spanner (PostgreSQL-Dialekt)](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja | nein | nein | nein | nein | nein | entfällt |
| [AlloyDB Omni](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja | ja (gemessen, PostgreSQL 16.14: Kerneltests, Installation einer Website) | wie PostgreSQL, ungetestet | wie PostgreSQL, ungetestet | ja, mit pgsql | `alloydb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [TimescaleDB](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja (Hypertables für Datentabellen) | ja (gemessen auf 2.32 / PostgreSQL 17) | wie PostgreSQL, ungetestet | wie PostgreSQL, ungetestet | ja, mit pgsql | `timescaledb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Citus / Azure Cosmos DB for PostgreSQL](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja | ja (gemessen auf Citus 14.2, der Koordinator; der Azure-Dienst ungetestet) | wie PostgreSQL, ungetestet | ungetestet | ja, mit pgsql | `citus` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [QuestDB](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja (gemessen) | nein: keine Schlüssel, kein `DELETE` | nein | nein | nein | nein | entfällt |
| [Materialize](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja (gemessen auf 26.52) | nein: keine Schlüssel, keine Lese-Schreib-Transaktionen | nein | nein | nein | nein | entfällt |
| [RisingWave](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja (gemessen auf 3.1) | nein: keine Sequenzen, keine Lese-Schreib-Transaktionen | nein | nein | nein | nein | entfällt |
| [CrateDB](../funktionen/6.0/postgresql-wire-datenbanken.md) | ja (gemessen auf 6.5) | nein: keine Sequenzen, keine Transaktionen | nein | nein | nein | nein | entfällt |
| **SQLite-Familie** |  |  |  |  |  |  |  |
| [SQLCipher](../funktionen/6.0/sqlite-datenbank.md) | ja | ja (gemessen, SQLCipher 4.6: eine verschlüsselte SQLite-Datei, `SQLiteEncryptionKey`) | wie SQLite | wie SQLite | ja, als SQLite mit dem Schlüssel | `sqlite` | wie SQLite, mit Schlüssel ungetestet |
| [rqlite](../funktionen/6.0/libsql-datenbanktreiber.md) | ja | ja (gemessen auf 8.43, drei Knoten; keine interaktiven Transaktionen) | ungetestet | ja: jeder Knoten nimmt Schreibzugriffe an und leitet sie an den Leader weiter (mit drei Knoten gemessen) | ja, mit curl | `rqlite` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Cloudflare D1](../funktionen/6.0/libsql-datenbanktreiber.md) | höchstens eine kleine Datentabelle, ungetestet | nein: eine HTTPS-Anfrage je Anweisung gegen die API-Grenzen von Cloudflare | nein | nein | nein: nie angeboten (zu wenige API-Anfragen für eine Site) | `d1` | entfällt |
| **Weitere Website-Datenbanken** |  |  |  |  |  |  |  |
| [libSQL server (sqld)](../funktionen/6.0/libsql-datenbanktreiber.md) | ja | ja (gemessen auf sqld 0.24) | nein | ja: die Webserver teilen die Datenbank; die DFS-Metadaten kommen in eine andere Datenbank | ja, mit curl | `libsql` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Turso](../funktionen/6.0/libsql-datenbanktreiber.md) | ja, ungetestet | ungetestet (der libSQL-Treiber über HTTPS) | nein | wie libSQL, ungetestet | ja, mit curl | `turso` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [IBM Db2](../funktionen/6.0/db2-datenbanktreiber.md) | ja | ja (11.5 und 12.1; eine Website gemessen auf 12.1) | nein | nein: ein Webserver | ja, mit pdo_ibm oder ibm_db2 | `db2` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [IBM Informix](../funktionen/6.0/informix-datenbanktreiber.md) | ja | ja (14.10 und 15; eine Website gemessen auf 15) | nein | nein: ein Webserver | ja, mit ibm_db2 oder pdo_ibm | `informix` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [SAP HANA](../funktionen/6.0/hana-datenbanktreiber.md) | ja | ja (2.0 SPS 05 und neuer, HANA Cloud) | nein | nein: ein Webserver | ja, wenn SAPs HANA-ODBC-Treiber registriert ist | `hana` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [SAP ASE (Sybase)](../funktionen/6.0/ase-datenbanktreiber.md) | ja, ungetestet | ungetestet: kein Server zum Testen | nein | nein | nein: nie angeboten | `ase` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [MonetDB](../funktionen/6.0/spaltenorientierte-datenbanken.md) | ja | ja, ein Schreiber zur Zeit | nein | nein: ein Webserver | ja, als letzte gelistet (keine PHP-Erweiterung nötig) | `monetdb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| **ODBC** |  |  |  |  |  |  |  |
| [ODBC: SQL Server, PostgreSQL, MariaDB / MySQL, Db2](../funktionen/6.0/odbc-datenbanktreiber.md) | ja | ja (Websites installiert auf SQL Server, MariaDB und PostgreSQL) | SQL Server und PostgreSQL über PDO_ODBC; MariaDB / MySQL über mysqli | wie der Dialekt | ja, mit pdo_odbc oder odbc | `odbc` mit `--db-dialect` | PostgreSQL und MariaDB / MySQL wie diese Engine (Unit-Tests); SQL Server und Db2 abgelehnt |
| [Jede andere Datenbank mit ODBC-Treiber](../funktionen/6.0/odbc-datenbanktreiber.md) | ja | nein | nein | nein | nein | nein | entfällt |
| [Exasol](../funktionen/6.0/odbc-plattformen.md) | ja (gemessen auf 2026.1 mit Exasol ODBC 25.2) und exp:odbc:import | nein: ein Warehouse | nein | nein | nein | nein | entfällt |
| [Databricks](../funktionen/6.0/odbc-plattformen.md) | ja, der Dialekt gemessen auf einem Spark-3.5-Thrift-Server (Simba Spark ODBC 2.9, PHPs odbc-Erweiterung); ein SQL Warehouse ungetestet | nein: ein Warehouse | nein | nein | nein | nein | entfällt |
| [Snowflake, BigQuery, Teradata, OpenEdge, FileMaker, Ingres](../funktionen/6.0/odbc-plattformen.md) | ja, ungetestet (je ein Dialekt; Konten oder Lizenzen nötig) | nein | nein | nein | nein | nein | entfällt |
| **MongoDB-Protokoll** |  |  |  |  |  |  |  |
| [FerretDB](../funktionen/6.0/mongodb-wire-datenbanken.md) | ja | ja (gemessen auf FerretDB 2.7 über PostgreSQL mit DocumentDB) | wie MongoDB, ungetestet | wie MongoDB, ungetestet | ja, mit mongodb | `ferretdb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Amazon DocumentDB](../funktionen/6.0/mongodb-wire-datenbanken.md) | ja, ungetestet | ungetestet: kein Emulator; Datentabellen erwartet | ungetestet | ungetestet | ja, mit mongodb | `documentdb` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| [Azure Cosmos DB for MongoDB](../funktionen/6.0/mongodb-wire-datenbanken.md) | ja, ungetestet | ungetestet: der Emulator startet nicht mehr; Request Units: Datentabellen erwartet, vCore: eine Website erwartet | ungetestet | ungetestet | ja, mit mongodb | `cosmosdb`, `cosmosdbvcore` | nein: xne lehnt ab (noch keine geprüfte Sicherung) |
| **Datentabellen und Import** |  |  |  |  |  |  |  |
| [ClickHouse](../funktionen/6.0/spaltenorientierte-datenbanken.md) | ja | nein: keine erzwungenen Schlüssel, keine Transaktionen | nein | nein | nein | nein | entfällt |
| [Apache Cassandra](../funktionen/6.0/cassandra-scylladb-treiber.md) | ja (und exp:cassandra:import) | nein: keine Joins | nein | nein | nein | nein | entfällt |
| [ScyllaDB](../funktionen/6.0/cassandra-scylladb-treiber.md) | ja (und exp:cassandra:import) | nein: keine Joins | nein | nein | nein | nein | entfällt |
| [Couchbase](../funktionen/6.0/couchbase-treiber.md) | ja (und exp:couchbase:import) | nein (gemessen: zu langsam) | nein | nein | nein | nein | entfällt |
| [Apache CouchDB](../funktionen/6.0/couchdb-treiber.md) | ja (und exp:couchdb:import) | nein (gemessen: kein SQL) | nein | nein | nein | nein | entfällt |
| [Microsoft Access](../funktionen/6.0/ms-access-unterstuetzung.md) | unter Windows; exp:access:import überall | nein (gemessen) | nein | nein | nein | nein | entfällt |
| [Neo4j, ArangoDB, SurrealDB](../funktionen/6.0/graph-datenbanken.md) | ja (gemessen auf Neo4j 5.26, ArangoDB 3.12, SurrealDB 4.0) und exp:neo4j:import ... | nein | nein | nein | nein | nein | entfällt |
| [Amazon Neptune](../funktionen/6.0/graph-datenbanken.md) | ja, ungetestet (openCypher; nur bei AWS) und exp:neptune:import | nein | nein | nein | nein | nein | entfällt |
| [Amazon DynamoDB, Google Firestore und Datastore, Azure Cosmos DB (NoSQL)](../funktionen/6.0/cloud-nosql-import.md) | nur Import (gemessen gegen ihre Emulatoren; die Dienste ungetestet) | nein | nein | nein | nein | nein | entfällt |
| [Redis, Valkey, RethinkDB, RavenDB, Riak KV](../funktionen/6.0/schluessel-wert-importe.md) | nur Import (gemessen auf Redis 7.4, Valkey 8.1, RethinkDB 2.4, RavenDB 6.2; Riak hier ungetestet) | nein | nein | nein | nein | nein | entfällt |
<!-- exp-db-levels:end -->

Jeder Name führt zur Seite seines Treibers, mit Voraussetzungen, PHP-Erweiterung, Einstellungen, einem
Installationsbeispiel, den Grenzen und den getesteten Versionen. Produkte, die auf den vorhandenen Treibern geprüft
werden, und Datenbanken, die neue Treiberarbeit brauchen, stehen unter
[Geplante Datenbanken](#geplante-datenbanken-und-was-jede-bräuchte).

## Eine Datenbank wählen

Die sieben Hauptdatenbanken folgen einzeln in der offiziellen Reihenfolge. Jede Datenbank wird mit denselben Teilen
in derselben Reihenfolge beschrieben: **Stand**, **Versionen**, **PHP-Erweiterung**, **Einstellungen**, **Installer**
und **Grenzen**, dazu Hinweise zu Clustering und Einrichtung, wo die Datenbank sie hat.

### Die unterstützten Datenbanken in ihrer Reihenfolge

> [!NOTE]
> Unterstützte Datenbanken (Exponential 6.0.x) in der Reihenfolge der Empfehlung: 1. SQLite 3 (der Standard) ·
> 2. PostgreSQL · 3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL · 7. Microsoft SQL Server und Azure SQL.

Dies ist die offizielle Reihenfolge des Projekts für Exponential 6.0.x. In dieser Reihenfolge werden die Datenbanken
empfohlen, dokumentiert und in der gesamten Dokumentation aufgeführt. Alle sieben werden unterstützt: Jede von ihnen
hat einen Treiber im Kernel oder in einer mitgelieferten Erweiterung, einen Weg in den Installern für die
Kommandozeile und ein DFS-Cluster-Backend im Kernel. Die folgenden Abschnitte nehmen sie einzeln in dieser Reihenfolge
durch. Die sieben nebeneinander:

| | 1. SQLite 3 | 2. PostgreSQL | 3. MongoDB | 4. MariaDB | 5. Oracle | 6. MySQL | 7. SQL Server |
|---|---|---|---|---|---|---|---|
| `DatabaseImplementation` | `sqlite3` | `ezpostgresql` | `mongodb` | `ezmysqli` | `ezoracle` | `ezmysqli` | `sqlserver` |
| Treiberklasse | `eZSQLite3DB` | `eZPostgreSQLDB` | `expMongoDB` | `eZMySQLiDB` | `eZOracleDB` | `eZMySQLiDB` | `expSQLServerDB` |
| PHP-Erweiterung | `sqlite3` | `pgsql` | `mongodb` + Bibliothek `mongodb/mongodb` | `mysqli` | `oci8` | `mysqli` | `sqlsrv`, `pdo_sqlsrv`, `pdo_odbc` oder `pdo_dblib` |
| Datenbankserver | keiner (eine Datei) | ja | ja | ja | ja | ja | ja |
| Standard der Installer | ja | nein | nein | nein | nein | nein | nein |
| Setup-Assistent | ja | ja | ja (langsamer Schritt) | ja | ja | ja | ja (mit `sqlsrv` oder `pdo_sqlsrv`) |
| `exp:install --db=` | `sqlite` (Standard) | `pgsql` | `mongodb` | `mariadb` | `oracle` | `mysql` | `sqlserver` |
| Mehrere Webserver an einer Datenbank | nein (ja mit LiteFS: ein Schreiber, Lesereplikate) | ja | ja | ja | ja | ja | ja |
| Zeichensatz | UTF-8 | `UTF8` | UTF-8 (BSON) | `utf8mb4` | `AL32UTF8` | `utf8mb4` | UTF-8-Kollation (`_UTF8`, 2019 und neuer) oder `NVARCHAR` |
| Dateien für Schema-Updates | `update/database/sqlite/` | `update/database/postgresql/` | keine (kein SQL) | `update/database/mysql/` | in `ezoracle` | `update/database/mysql/` | noch keine (das Schema ist `kernel/sql/sqlserver/`) |
| In der CI des Projekts getestet | Unit-Tests des Treibers | ja (PostgreSQL 13, 15, 18 und 19) | Unit-Tests des Adapters; die Live-Tests der Migrationen auf MongoDB 7 | nein | nur das DFS-Backend | ja (MySQL 8.0) | ja (2017, 2019, 2022, 2025; LocalDB unter Windows) |
| Backend für DFS-Cluster-Metadaten (mehrere Webserver) | nur eine Maschine: im Kernel (`expDFSFileHandlerSQLiteBackend`) für einen Cluster mit einem Knoten und für Tests | ja, im Kernel (`expDFSFileHandlerPostgresqlBackend`, PostgreSQL 13-19 in der CI) | ja, im Kernel (`expDFSFileHandlerMongoDBBackend`, MongoDB 5.0 und neuer) | ja, im Kernel (MySQLi-Backend) | ja, im Kernel (`expDFSFileHandlerOracleBackend`, Oracle 12.1 und neuer) | ja, im Kernel (MySQLi-Backend) | ja, im Kernel (`expDFSFileHandlerSQLServerBackend`, SQL Server 2017 und neuer, Azure SQL) |

Die Beispiele für Einstellungen in den folgenden Abschnitten verwenden Platzhalter für Namen und Passwörter; tragen Sie
Ihre eigenen Werte in Ihre Überschreibungsdatei (`settings/override/site.ini.append.php`) ein und committen Sie diese
Datei nie. Jeder Schlüssel wird in
[9.1 Wie Exponential einen Datenbanktreiber wählt](../installation/09-datenbanken.md#91-wie-exponential-einen-datenbanktreiber-auswählt)
erklärt, und jeder Alias von `DatabaseImplementation` steht unter
[Die Einstellungen: DatabaseSettings in site.ini](#die-einstellungen-databasesettings-in-siteini).

### 1. SQLite 3, der Standard

**Stand.** Unterstützt und der Standard. Der Setup-Assistent wählt es vor, `exp:install` verwendet es, wenn kein
`--db` angegeben ist, und die Vorlage des Kickstarters nennt es zuerst. Es braucht keinen Datenbankserver: Das gesamte
Content-Repository ist eine Datei unterhalb von `var/storage/sqlite3/`, geöffnet vom Treiber `eZSQLite3DB`. Kein
Serverprozess, kein Netzwerk, keine Benutzerkonten zu verwalten. Mit dem Treiber, den Exponential mitliefert, ist es
eine vollwertige Produktionsdatenbank für eine Site, die von einem Rechner ausgeliefert wird.

**Versionen.** SQLite **3.33** oder neuer: Der Treiber schreibt MySQLs `UPDATE ... JOIN` in `UPDATE ... FROM` um, das
SQLite ab 3.33 kennt (`eZSQLite3DB::rewriteJoinedUpdate()`). Im Einsatz gesehen: Bibliothek 3.34.1 in PHP 8.5 auf dem
Entwicklungsserver und die SQLite-Bibliothek der CI-Images (Version nicht festgelegt).

**PHP-Erweiterung.** `sqlite3`, in PHP enthalten; RHEL-Familie `php-pdo` (enthält auch `pdo_sqlite`), Debian und
Ubuntu `php<version>-sqlite3`. `pdo_sqlite` braucht der Kernel nicht; die Installer von Exponential Platform verwenden
es.

**Einstellungen.**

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

**Installer.** Der Setup-Assistent führt es als Erstes auf und wählt es vor (`settings/setup.ini`,
`[DatabaseSettings] DefaultType=sqlite3`) und schlägt `sqlite.db` vor; der Kickstarter nimmt `Type=sqlite3` (der
Standard in `kickstart.ini-dist`); `exp:install --db=sqlite` (der Standard; auch `sqlite3`) schreibt die Datei
`exponential.db`.

**Was der Treiber zu SQLite hinzufügt.** Write-Ahead-Logging (WAL), damit Seitenaufrufe weiterlesen können, während
ein Redakteur veröffentlicht; für einen Webserver gewählte PRAGMAs der Verbindung (`synchronous=NORMAL`, ein
Seiten-Cache von 64 MB, eine Memory-Map von 256 MB, ein Busy-Timeout von 5 Sekunden); die Funktionen, die SQLite fehlen
(`md5()`, die Aggregate `BIT_OR` und `BIT_AND`, mit denen die Content-Engine Sprachmasken bildet); eine Umschreibung
von MySQLs `UPDATE ... JOIN`; und seit 6.0.15 eine **Schreibwarteschlange**: Jede Transaktion nimmt eine exklusive
Sperre auf `<database>.writer-lock` und führt dann `BEGIN IMMEDIATE` aus, sodass gleichzeitige Veröffentlichungen
warten, bis sie an der Reihe sind (bis zu `SQLiteTransactionWait` Sekunden, Standard 25), statt mit „database is
locked“ fehlzuschlagen. Sitzungsanweisungen, die es nur in MySQL gibt (`SET NAMES`, `SET FOREIGN_KEY_CHECKS` und
ähnliche), werden angenommen und ignoriert.

**Wann es passt.** Ein Rechner oder mehrere mit LiteFS (unten), beliebig viele Leser, ein Redaktionsteam. In den
Lasttests des Projekts skalierten gleichzeitige Leser mit der Anzahl der Prozesse, und 16 gleichzeitige Schreiber
liefen ohne Fehler durch, in der Warteschlange. Wählen Sie stattdessen einen Datenbankserver, wenn mehr als ein Rechner
gleichzeitig in die Datenbank schreiben muss (WAL braucht gemeinsamen Speicher auf einem Host, ein
Netzwerkdateisystem ist also kein Ersatz), wenn viele Redakteure den ganzen Tag über gleichzeitig große Änderungen
veröffentlichen oder wenn Sie Replikation oder Benutzer und Berechtigungen auf Datenbankebene brauchen.

**Dateien und Berechtigungen.** Die Datenbank besteht aus vier Dateien: der Datenbank, `-wal`, `-shm` und
`.writer-lock`. Jeder Prozess, der die Site verwendet (das PHP des Webservers, die Worker von Velocity, Cronjobs,
Konsolenbefehle), muss in das Verzeichnis und die Dateien schreiben können; geben Sie ihnen eine gemeinsame Gruppe, den
Verzeichnismodus `2775` und eine umask von `0002`. Liefern Sie das Verzeichnis nie über HTTP aus (die mitgelieferten
Rewrite-Regeln tun das nicht).

**Clustering.** Ein DFS-Cluster mit einem Knoten (die PHP-Server eines Hosts auf einer Freigabe) kann seine Metadaten
in SQLite halten, mit `expDFSFileHandlerSQLiteBackend` aus dem Kernel, den Tabellen aus
`kernel/sql/sqlite/cluster_dfs_schema.sql` und dem Gateway `dfssqlite`; `exp:cluster:enable` richtet das auf einer
SQLite-Site ein. Mehrere Webserver können sich eine SQLite-Datei nicht sicher teilen:
[Clustering auf SQLite](../funktionen/6.0/sqlite-dfs-cluster.md).

**Mehrere Server.** Eine SQLite-Site kann mit LiteFS auf mehreren Knoten laufen: Ein Knoten ist der Primary und der
einzige Schreiber, die anderen halten schreibgeschützte Replikate, die LiteFS aktuell hält, und Exponential Velocity
leitet jede Anfrage, die schreiben kann, von einem Replikat zum Primary weiter. Litestream ergänzt eine laufende Kopie
in Objektspeicher oder auf einem anderen Server, für Sicherung und Wiederherstellung zu einem Zeitpunkt; es ist kein
zweiter Schreiber. Die Speicherdateien brauchen weiterhin den DFS, mit den Dateimetadaten in einer Server-Datenbank:
[Mehrere Server: LiteFS und Litestream](../funktionen/6.0/sqlite-datenbank.md#mehrere-server-litefs-und-litestream).

**Grenzen.** Ein Schreiber zur selben Zeit (in der Warteschlange), auf einem Host oder auf dem LiteFS-Primary; keine
eigene Replikation (LiteFS und Litestream ergänzen sie); die Zugriffskontrolle ist die des Dateisystems.

**Einzelheiten.** Die vollständige Behandlung mit jedem PRAGMA, dem Verhalten der Warteschlange unter Last,
Überwachung und Wartung (`ANALYZE`, `VACUUM`, die WAL-Datei) finden Sie in
[9.2 SQLite 3: eine Produktionsdatenbank in einer Datei](../installation/09-datenbanken.md#92-sqlite-3-eine-produktionsdatenbank-in-einer-datei).
Die aufgabenorientierte Einführung ist [SQLite-Datenbankunterstützung](../funktionen/6.0/sqlite-datenbank.md), die
Treiberspezifikation [Der SQLite3-Datenbanktreiber](../spezifikationen/6.0/sqlite3-datenbanktreiber.md).

### 2. PostgreSQL

**Stand.** Unterstützt und der empfohlene Datenbankserver: striktes SQL, Sperren auf Zeilenebene, eigene Replikation
und Point-in-Time-Recovery, und es wird bei jedem Push in der CI getestet. Der Treiber ist `eZPostgreSQLDB` auf der
PHP-Erweiterung `pgsql`.

**Versionen.** PostgreSQL **13** oder neuer: Der Installer legt `pgcrypto` an, ab PostgreSQL 13 eine vertrauenswürdige
Erweiterung. Ab 15 muss der Benutzer der Site Eigentümer der Datenbank sein. Im Einsatz gesehen: 13.23 auf dem
Entwicklungsserver; 13, 15, 18 und 19 in der CI (alle Suiten), 13 bis 19 für das DFS-Cluster-Backend; 18.7 und 19.0
zusätzlich geprüft für Installation, Upgrade-Sicherung, die Datenbankstufe des Upgrades, die Umstellung von MySQL auf
PostgreSQL und das Lesereplikat.

**PHP-Erweiterung.** `pgsql`, in PHP enthalten; `php-pgsql`, `php<version>-pgsql`.

**Einstellungen.**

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

**Installer.** Der Setup-Assistent füllt Port 5432 und den Benutzer `postgres` vor und legt `pgcrypto` an oder sagt
Ihnen, wie; der Kickstarter nimmt `Type=pgsql` (`postgresql` wird akzeptiert); `exp:install --db=pgsql` (auch
`postgresql`, `postgres`).

**Die Datenbank anlegen.** Machen Sie den Benutzer der Site zum **Eigentümer** der Datenbank (ab PostgreSQL 15 dürfen
andere Benutzer im Schema `public` keine Tabellen mehr anlegen):

```bash
sudo -u postgres createuser --pwprompt exponential
sudo -u postgres createdb --owner=exponential --encoding=UTF8 --template=template0 exponential
```

**pgcrypto.** Der Treiber berechnet MD5 mit `digest()` aus `pgcrypto`. Der Installer führt
`CREATE EXTENSION IF NOT EXISTS pgcrypto` aus; als vertrauenswürdige Erweiterung (PostgreSQL 13 und neuer) darf der
Eigentümer der Datenbank sie anlegen. Fehlt sie auf dem Server, installieren Sie das Contrib-Paket von PostgreSQL
Ihrer Distribution und legen Sie sie als Eigentümer oder als Superuser an. Die Meldung des Assistenten, wenn sie fehlt,
lautet „The 'digest' function is not available in your database, and Exponential cannot run without it.“

**Sequenzen.** Auto-Increment-Spalten verwenden Sequenzen mit dem Namen `<table>_<column>_seq`. Nachdem Sie Daten mit
expliziten IDs geladen haben, korrigieren Sie sie
(`SELECT setval('ezcontentobject_id_seq', (SELECT max(id) FROM ezcontentobject));`); der Schema-Installer tut das
selbst, nachdem er Daten geladen hat.

**Clustering.** Eine Site auf mehreren Webservern kann ihre DFS-Cluster-Metadaten in PostgreSQL 13 oder neuer halten,
mit `expDFSFileHandlerPostgresqlBackend` aus dem Kernel, den Tabellen aus
`kernel/sql/postgresql/cluster_dfs_schema.sql` und dem Gateway `dfspostgresql`, ohne Erweiterung. Es überarbeitet und
integriert die Erweiterung ezpostgresqlcluster von eZ Systems (GPL-2.0) und den Fork von 7x:
[Clustering auf PostgreSQL](../funktionen/6.0/postgresql-dfs-cluster.md), mit Beispielkonfigurationen für PostgreSQL
und MySQL/MariaDB. Lesezugriffe können an Replikate gehen ([Lesereplikate](../bc/6.0/postgresql-lesereplikat.md)).

**Grenzen.** Keine, die den eigenen Code von Exponential betreffen. Erweiterungscode, der für MySQL geschrieben wurde
(Quoting mit Backticks, `SET`-Anweisungen, die es nur in MySQL gibt), schlägt hier fehl; siehe
[Hinweise für alle Engines](../installation/09-datenbanken.md#98-hinweise-über-engines-hinweg).

**Einzelheiten.** [9.4 PostgreSQL](../installation/09-datenbanken.md#94-postgresql) und
[PostgreSQL](../funktionen/6.0/postgresql-datenbank.md).

### 3. MongoDB

**Stand.** Unterstützt über einen Adapter, der die SQL-artigen Aufrufe des Kernels in MongoDB-Operationen übersetzt.
Es ist die Wahl für Organisationen, die auf MongoDB standardisiert haben; lesen Sie seine
[Grenzen](#grenzen-von-mongodb), bevor Sie sich dafür entscheiden. Der Adapter `expMongoDB` arbeitet auf der
PHP-Erweiterung `mongodb` und dem `MongoDB\Client` der Bibliothek und übersetzt die Aufrufe des Kernels in die
Operationen `find`, `aggregate`, Insert, Upsert und Delete. MongoDB kam mit 6.0.14; sein Schema-Handler ist
`expMongoSchema` (`settings/dbschema.ini`, Typ `mongo`).

**Versionen.** MongoDB-Server **6.0** oder neuer, PHP **8.2** oder neuer, PHP-Erweiterung `mongodb` **1.18** oder
neuer ([MongoDB als Datenbank](../funktionen/6.0/mongodb-datenbankunterstuetzung.md)). Im Einsatz gesehen: Server
8.3.13 mit Erweiterung 2.3.3 auf PHP 8.5 auf dem Entwicklungsserver.

**PHP-Erweiterung.** `mongodb` (PECL) und die Composer-Bibliothek `mongodb/mongodb`: `pecl install mongodb` oder
`php-pecl-mongodb`; die Bibliothek mit `composer require mongodb/mongodb` (`composer.json` schlägt sie nur vor). Die CI
installiert `mongodb/mongodb` `^1.21 || ^2.0`.

**Einstellungen.**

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

**Installer.** Der Setup-Assistent bietet es an, aber sein Konfigurationsschritt kann eine bis drei Minuten dauern;
erhöhen Sie also `request_terminate_timeout` von PHP-FPM oder verwenden Sie die Konsole; der Kickstarter nimmt
`Type=mongodb`; `exp:install --db=mongodb` (auch `mongo`).

**Den Benutzer anlegen**, und zwar in der eigenen Datenbank der Site (der Adapter setzt immer `<user>:<password>@` in
die Verbindungs-URI, und MongoDB verwendet die Datenbank in der URI als Authentifizierungsdatenbank):

```bash
mongosh --eval '
  db.getSiblingDB("exponential").createUser({
    user: "exponential",
    pwd: passwordPrompt(),
    roles: [ { role: "readWrite", db: "exponential" }, { role: "dbAdmin", db: "exponential" } ]
  })'
```

**Nach der Installation** legen Sie die Indizes an, auf die sich die Abfragen des Kernels verlassen
(`mongosh "mongodb://exponential@localhost:27017/exponential" --file bin/mongodb/create_indexes.js`), und führen dann
die Cronjobs einmal aus, um den Suchindex aufzubauen.

**Clustering.** Eine Site auf einem oder mehreren Webservern kann ihre DFS-Cluster-Metadaten in MongoDB 5.0 oder neuer
halten, mit `expDFSFileHandlerMongoDBBackend` aus dem Kernel, den Collections aus
`kernel/sql/mongodb/cluster_dfs_schema.json` und dem Gateway `dfsmongodb`, auf einem einzelnen Server oder einem
Replica Set, nur mit der PHP-Erweiterung; `exp:cluster:enable` richtet das auf einer MongoDB-Site ein:
[Clustering auf MongoDB](../funktionen/6.0/mongodb-dfs-cluster.md).

**Einzelheiten.** [9.5 MongoDB](../installation/09-datenbanken.md#95-mongodb).

#### Grenzen von MongoDB

Aus [MongoDB: Grenzen und Betrieb](datenbankadministratoren/mongodb-grenzen-und-betrieb.md):

- SQL, das der Adapter nicht in MongoDB-Operationen übersetzen kann (Joins, `GROUP BY` mit `HAVING`, `UNION`,
  Unterabfragen), beantwortet seit 6.0.15 sein **SQL-Fallback**: Die Collections, die die Anweisung nennt, werden in
  eine SQLite-Datenbank im Speicher kopiert, und die Anweisung läuft dort (`site.ini [DatabaseSettings]
  MongoSQLFallback`, standardmäßig eingeschaltet; es braucht PHPs `sqlite3`). Eine Collection mit mehr Dokumenten als
  `MongoSQLFallbackMaxRows` (200000) wird nicht kopiert, und eine solche Anweisung wird, wie ein Schreibvorgang, der
  einen Join braucht, abgelehnt und protokolliert.
- Die Funktionen des Kernels, die Ansichten der Administration, `eztags`, die Cronjobs und die Installer liefern
  dieselben Ergebnisse wie auf den SQL-Engines ([Engine-Parität, gemessen](#engine-parität-gemessen)).
- Der SQL-Abfrage-Cache greift nicht.
- Es gibt keine SQL-Update-Dateien. Die Upgrade-Prüfung vergleicht Collections statt Tabellen und gibt die
  `mongosh`-Befehle aus, die die fehlenden anlegen.

### 4. MariaDB

**Stand.** Unterstützt. MariaDB läuft auf demselben Treiber wie MySQL, `eZMySQLiDB`, auf der PHP-Erweiterung `mysqli`,
und ist der MySQL-kompatible Server, den das Projekt bevorzugt. Alles unter [6. MySQL](#6-mysql) gilt auch hier; dieser
Abschnitt nennt nur die Unterschiede.

**Versionen.** Ein Release, das Ihr Anbieter noch unterstützt, mit `utf8mb4` und InnoDB. Im Einsatz gesehen:
MariaDB 10.5.29 auf dem Entwicklungsserver; in der CI 11.4 (eine ganze Site über ODBC) und 11.8 (das Container-Image,
nächtlich).

**PHP-Erweiterung.** `mysqli`, in PHP enthalten (mysqlnd); `php-mysqlnd`, `php<version>-mysql`.

**Einstellungen.** Dieselben für MariaDB und MySQL:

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

**Installer.** Der Setup-Assistent bietet es als „MariaDB / MySQL Improved“ an und prüft, ob die Datenbank UTF-8 ist;
der Kickstarter nimmt `Type=mysqli` (`mysql` wird akzeptiert); `exp:install --db=mariadb` (dasselbe wie `--db=mysql`).

**Die Datenbank anlegen** Sie wie bei MySQL in `utf8mb4` mit InnoDB als Standard. In MariaDB bedeutet der
Verbindungsname `utf8` wie in MySQL das Drei-Byte-`utf8mb3`; siehe
[Zeichensätze und Kollationen](#zeichensätze-und-kollationen). Backups entstehen mit `mariadb-dump` (oder dem älteren
Namen `mysqldump`) `--single-transaction`.

**Grenzen.** Wie bei MySQL. Die CI installiert bei jedem Push eine ganze Site auf MariaDB 11.4 über ODBC (Job ODBC,
Dialekt `mysql`) und jede Nacht eine Site im Container-Image auf MariaDB 11.8; die eigenen `mysqli`-Testsuiten laufen
auf MySQL 8.0, das denselben Treiber prüft.

**Einzelheiten.** [9.3 MySQL und MariaDB](../installation/09-datenbanken.md#93-mysql-und-mariadb) und
[MariaDB und MySQL](../funktionen/6.0/mariadb-und-mysql-datenbank.md).

### 5. Oracle

**Stand.** Unterstützt über die Erweiterung `ezoracle`, die `composer.json` voraussetzt (`~2.3.15`; 2.3.15 zur Zeit
dieser Fassung), sodass sie in jeder Installation unter `extension/ezoracle` liegt; aktiviert wird sie nur für Sites,
die Oracle verwenden. Die Erweiterung liefert den Treiber `eZOracleDB`, den Schema-Handler `eZOracleSchema`,
Konsolenbefehle (`ext:ezoracle:<name>`) und Cronjobs. Exponential 6.0.15 oder neuer ist nötig: Frühere Versionen
bieten Oracle in den Installern nicht an.

**Versionen.** Oracle Database **19c** oder neuer, im Zeichensatz `AL32UTF8`: Der Treiber verwendet `STANDARD_HASH`
und `OFFSET`/`FETCH`; 11g und älter werden nicht unterstützt. Im Einsatz gesehen: Oracle AI Database 26ai Free (23.26)
mit oci8 3.4.1 und Instant Client 23.26 auf PHP 8.5.

**PHP-Erweiterung.** `oci8` (PECL): PECL oci8 3.4 für PHP 8.4 und 8.5, 3.2 für PHP 8.1 bis 8.3, gebaut gegen einen
Oracle-Client (der Instant Client genügt; `ORACLE_HOME` wird mit ihm nicht gebraucht); aus EPEL, Remi oder von Ihrem
Anbieter.

**Einstellungen.**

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

**Installer.** Der Setup-Assistent bietet es an, wenn `oci8` geladen und `extension/ezoracle` vorhanden ist, und
aktiviert die Erweiterung für die neue Site; der Kickstarter nimmt `Type=oci8` (`oracle` wird akzeptiert), mit dem
Connect-String in `Database`; `exp:install --db=oracle` (auch `oci8`, `ezoracle`), wobei `--db-name` der Dienstname ist
(Standard `FREEPDB1`).

**Der Datenbankbenutzer** darf Sitzungen, Tabellen, Views, Trigger, Sequenzen und Prozeduren anlegen.
`php extension/ezoracle/bin/php/ora-grant.php` gibt die Berechtigungen aus, die ein DBA vergeben muss.

**Verbindungen.** `ezoracle.ini [ConnectionSettings]` bietet persistente Verbindungen, Database Resident Connection
Pooling (DRCP, damit sich Hunderte von PHP-Workern einen Pool von Serverprozessen teilen), Wiederholungen, Failover,
Timeouts für Aufrufe und Sitzungs-Tracing. Jede dieser Funktionen ist standardmäßig ausgeschaltet. Kommen die
Einstellungen aus einer Site-Erweiterung statt aus `settings/override/`, führen Sie diese Erweiterung in
`ActiveExtensions[]` **vor** `ezoracle` auf.

**Oracles eigenes Verhalten, das Sie kennen sollten.** Oracle speichert `''` als NULL
(`OracleEmptyStringForNull=enabled` gibt für Textspalten `''` zurück); es vergleicht Zeichenketten unter Beachtung der
Groß- und Kleinschreibung (`OracleCaseInsensitive=enabled` mit linguistischen Indizes aus
`ext:ezoracle:ci-indexes --create`); und es lehnt `AS` vor einem Tabellenalias ab.

**Neu in 6.0.15.** Der Treiber schickt einen Vergleich mit der leeren Zeichenkette als `IS NULL` / `IS NOT NULL`
(Oracle hält `''` als NULL, und auf einer CLOB-Spalte schlug der Vergleich mit ORA-22848 fehl), der Suchindex wird auch
auf Oracle stapelweise geschrieben (eine Installation der Demo-Site dauert etwa ein Drittel weniger), und Zeilen aus den
Datendateien von Erweiterungen erreichen die Spalten, die Oracle umbenennt
(`ezurl_object_link.contentobject_attr_version`).

**Clustering.** Eine Site auf mehreren Webservern kann ihre DFS-Cluster-Metadaten in Oracle 12.1 oder neuer halten,
mit `expDFSFileHandlerOracleBackend` aus dem Kernel, den Tabellen aus `kernel/sql/oracle/cluster_dfs_schema.sql` und
dem Gateway `dfsoracle`, nur mit `oci8`; es ersetzt das Cluster-Backend der Erweiterung `ezoracle`, deren Tabelle
`cluster_dfs_schema_upgrade.sql` aktualisiert, und `exp:cluster:enable` richtet es auf einer Oracle-Site ein:
[Clustering auf Oracle](../funktionen/6.0/oracle-dfs-cluster.md).

**Grenzen.** Oracle ist außer mit seinem DFS-Backend nicht in der CI des Projekts; Tests nur für Oracle in der
Testsuite des Kernels werden auf anderen Engines übersprungen; die [Prüfung der Engine-Parität](#engine-parität-gemessen)
läuft von Hand gegen Oracle AI Database 26ai Free. Der SQL-Abfrage-Cache greift. Oracle sortiert NULL wie PostgreSQL in
aufsteigender Reihenfolge hinter jeden Wert, wo MySQL und SQLite es zuerst sortieren; eine Liste, die nach einer oft
leeren Spalte sortiert ist, kann daher in anderer Reihenfolge erscheinen.

**Einzelheiten.** [9.6 Oracle 19c und neuer](../installation/09-datenbanken.md#96-oracle-19c-und-neuer-ezoracle),
[Oracle](../funktionen/6.0/oracle-datenbank.md) sowie `README.md` und `INSTALL` der Erweiterung in
`extension/ezoracle/`.

### 6. MySQL

**Stand.** Unterstützt auf demselben Treiber wie MariaDB, `eZMySQLiDB` auf `mysqli`, und in der CI getestet. MySQL ist
die Engine, für die die meisten Erweiterungen von Drittanbietern ursprünglich geschrieben wurden. Es steht am Ende der
etablierten Datenbanken, nicht weil es schlechter funktioniert, sondern weil das Projekt für neue Sites zuerst die
anderen empfiehlt.

**Versionen.** Ein Release, das Ihr Anbieter noch unterstützt, mit `utf8mb4` und InnoDB. Im Einsatz gesehen: MySQL 8.0
in der CI.

**PHP-Erweiterung.** `mysqli`, in PHP enthalten (mysqlnd); `php-mysqlnd`, `php<version>-mysql`.

**Einstellungen.** Dieselben wie für [MariaDB](#4-mariadb) (`DatabaseImplementation=ezmysqli`).

**Installer.** Der Setup-Assistent bietet es als „MariaDB / MySQL Improved“ an; der Kickstarter nimmt `Type=mysqli`
(`mysql` wird akzeptiert); `exp:install --db=mysql` (auch `mysqli`).

**Die Datenbank und den Benutzer anlegen.** Eine globale Berechtigung ist nicht nötig:

```sql
CREATE DATABASE exponential CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'exponential'@'localhost' IDENTIFIED BY '<a strong password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, INDEX, ALTER,
      LOCK TABLES, CREATE TEMPORARY TABLES
   ON exponential.* TO 'exponential'@'localhost';
```

**InnoDB.** Der Installer legt InnoDB-Tabellen an, wenn der Server sie anbietet; Transaktionen brauchen InnoDB.
`php bin/php/ezconvertmysqltabletype.php --list` listet die Tabellentypen einer älteren Installation auf,
`--newtype=InnoDB` konvertiert sie.

**Lesereplikate.** `UseSlaveServer=enabled` mit `SlaveServerArray[]` und den zugehörigen Schlüsseln schickt
Lesezugriffe an ein Replikat, das pro Anfrage zufällig gewählt wird; Schreibzugriffe gehen an `Server`. Seit 6.0.15
folgen PostgreSQL, MySQL, MariaDB und Oracle (ezoracle) einer Regel: nur einfache SELECTs anonymer GET-/HEAD-Anfragen,
die noch nichts geschrieben haben, und nur von einem Replikat, das aktuell ist, sodass eine Änderung nie veraltet
zurückgelesen wird; SQLite hat kein Replikat ([Lesereplikate](../bc/6.0/postgresql-lesereplikat.md)).

**Clustering.** Beliebig viele Webserver halten ihre DFS-Metadaten mit dem MySQLi-Backend im Kernel, dem
Standard-Backend.

**Grenzen.** Der Verbindungszeichensatz `utf-8` wird auf MySQLs `utf8` (drei Bytes) abgebildet, sodass Zeichen
außerhalb der Basic Multilingual Plane, etwa Emoji, nicht durch die Verbindung gelangen, selbst wenn die Tabellen
`utf8mb4` sind.

**Einzelheiten.** [9.3 MySQL und MariaDB](../installation/09-datenbanken.md#93-mysql-und-mariadb) und
[MariaDB und MySQL](../funktionen/6.0/mariadb-und-mysql-datenbank.md).

### 7. Microsoft SQL Server und Azure SQL

<a id="microsoft-sql-server-möglich-mit-zusätzlichem-aufwand"></a>

**Stand.** Unterstützt (neu in 6.0.15). SQL Server und Azure SQL laufen auf dem eigenen Treiber des Kernels,
`expSQLServerDB` (`DatabaseImplementation=sqlserver`; `mssql` und `sqlsrv` bezeichnen denselben Treiber), neu unter der
GPL geschrieben, unter Linux und unter Windows, mit seinem Schema-Handler `expSQLServerSchema`, dem Kernel-Schema in
`kernel/sql/sqlserver/`, Einträgen in den Installern und einem DFS-Cluster-Backend. Es ist die Wahl für Organisationen,
die auf die Datenbank von Microsoft standardisiert haben.

**Versionen.** SQL Server **2017**, 2019, 2022 und 2025 (der Treiber verwendet `STRING_AGG`, `TRIM` und `CONCAT_WS`),
Azure SQL Database und Azure SQL Managed Instance (vorübergehende Fehler werden wiederholt). SQL Server 2016 und älter
verbinden sich mit einer Warnung und werden nicht unterstützt; Azure SQL Edge, das Microsoft eingestellt hat, wird
nicht unterstützt. Im Einsatz gesehen: 2022 CU28 auf dem Entwicklungsserver; 2017, 2019, 2022 und 2025 in der CI.

**PHP-Erweiterung.** Microsofts `sqlsrv` (empfohlen) oder `pdo_sqlsrv` (PECL), PHPs `pdo_odbc` mit Microsofts ODBC
Driver 17 oder 18 oder `pdo_dblib` über FreeTDS; `[SQLServerSettings] Layer=auto` nimmt die erste, die geladen ist.
Microsoft liefert Pakete für Linux und DLLs für Windows; `pdo_odbc` und `pdo_dblib` gehören zu PHP
([Schichten](../funktionen/6.0/sqlserver-datenbanktreiber.md#unterstützte-server-und-php-schichten)).

**Einstellungen.** Von der [Seite des Treibers](../funktionen/6.0/sqlserver-datenbanktreiber.md), die jeden Schlüssel
von `[SQLServerSettings]` aufführt:

```ini
[DatabaseSettings]
DatabaseImplementation=sqlserver
Server=sql1.example.com
Port=1433
User=exponential
Password=<the password>
Database=site
```

**Installer.** Legen Sie zuerst die Datenbank an (eine UTF-8-Kollation, `READ_COMMITTED_SNAPSHOT`). Der
Setup-Assistent bietet es an, wenn `sqlsrv` oder `pdo_sqlsrv` geladen ist, und füllt Port 1433 und den Benutzer `sa`
vor; der Kickstarter nimmt `Type=sqlserver` (`mssql`, `sqlsrv` werden akzeptiert), mit `Encrypt` und
`TrustServerCertificate`; `exp:install --apply --db=sqlserver` (auch `mssql`, `sqlsrv`) nimmt `--db-encrypt` und
`--db-trust-server-certificate`. Gemessen auf SQL Server 2022: 16 Schritte, keine Fehler, 323 Inhaltsobjekte.

**Clustering.** `expDFSFileHandlerSQLServerBackend` hält die DFS-Metadaten auf SQL Server oder Azure SQL für beliebig
viele Webserver; `exp:cluster:enable --backend=sqlserver` richtet einen Cluster mit einem Knoten ein. Lesereplikate
sind Always-On-Verfügbarkeitsgruppen mit `ApplicationIntent=ReadOnly`.

**Getestet.** Bei jedem Push auf SQL Server 2017, 2019, 2022 und 2025 mit `sqlsrv`, `pdo_sqlsrv` und `pdo_odbc` und
PHP 8.1 bis 8.5 sowie auf SQL Server LocalDB unter Windows.

**Grenzen.** Es gibt noch keine Dateien für Schema-Updates (das Schema ist `kernel/sql/sqlserver/`), und xne lehnt es
für Upgrades ab: Es gibt noch keine geprüfte Sicherung dafür.

**Einzelheiten.** [Microsoft-SQL-Server-Treiber](../funktionen/6.0/sqlserver-datenbanktreiber.md) und
[Clustering auf SQL Server](../funktionen/6.0/sqlserver-dfs-cluster.md).

### Odoo

[Odoo](https://www.odoo.com/) ist ein ERP, das auf PostgreSQL läuft, und Exponential läuft daneben: auf demselben
PostgreSQL-Server oder -Cluster, in einer eigenen Datenbank, mit denselben Sicherungen und derselben Replikation. Was
PostgreSQL Exponential gibt, gibt es ihm auch neben Odoo: eine ganze Website, die DFS-Metadaten, Lesereplikate
(`UseSlaveServer`) und Upgrades mit xne samt exaktem Zurückrollen der eigenen Datenbank von Exponential. Installieren
Sie Exponential mit dem PostgreSQL-Treiber (`--db=pgsql` oder PostgreSQL im Setup-Assistenten) und einer neuen
Datenbank samt Benutzer auf dem Server, den Odoo verwendet.

> [!IMPORTANT]
> Installieren Sie Exponential nie in die Datenbank von Odoo. Geben Sie ihm eine eigene Datenbank und einen eigenen
> Benutzer.

Einen Odoo-Connector gibt es in Exponential noch nicht: Produkte, Kunden, Bestellungen und Lagerbestand zwischen
beiden über die XML-RPC- und JSON-RPC-APIs von Odoo und die REST- und GraphQL-APIs von Exponential abzugleichen ist
geplant.

## Weitere Site-Datenbanken

Auch diese Datenbanken tragen eine ganze Site. Sie kamen mit 6.0.15 hinzu und gehören nicht zur offiziellen
Reihenfolge oben. Jeder Treiber auf dieser Seite ist im Hauptzweig und kommt mit 6.0.15; keiner ist mehr in
Entwicklung.

### Firebird

**Stand.** Eine Datenbank für eine ganze Site auf `expFirebirdDB` aus dem Kernel, bei jedem Push gegen beide Versionen
getestet. Ein DFS-Cluster-Backend gibt es dafür noch nicht und keine Lesereplikate: Eine Site auf Firebird läuft auf
einem Webserver.

**Versionen.** Firebird **4.0** und 5.0 (4.0 für Namen über 31 Zeichen und `CRYPT_HASH()`). Im Einsatz gesehen: 4.0
und 5.0.4 in der CI.

**PHP-Erweiterung.** `pdo_firebird` von **PHP 8.4 oder neuer**, mit PHP geliefert; es braucht die Client-Bibliothek
von Firebird (`libfbclient2`; `firebird-dev`, um PHP damit zu bauen). Das `pdo_firebird` von PHP 8.3 und älter hält im
Autocommit-Modus eine Transaktion offen und wird abgelehnt.

**Einstellungen.** `DatabaseImplementation=firebird` (Alias `fb`).

**Installer.** Der Setup-Assistent bietet es an, wenn `pdo_firebird` geladen ist; der Kickstarter nimmt
`Type=firebird` (`fb`, `pdo_firebird` werden akzeptiert); `exp:install --db=firebird` (auch `fb`), Standardport 3050
und Benutzer `SYSDBA`. Die Datenbank muss bestehen (`PAGE_SIZE 16384`, UTF8).

**Grenzen und Einzelheiten.** [Firebird-Treiber](../funktionen/6.0/firebird-datenbanktreiber.md).

### DuckDB

**Stand.** Hält eine ganze Site in einer Datei, erreicht über PHPs FFI-Erweiterung. DuckDB lässt immer nur einen
Prozess schreiben; es passt daher zu kleinen Sites, die vor allem gelesen werden, zu einzelnen Redakteuren, Build- und
Demo-Sites; einen DFS-Cluster gibt es darauf nicht.

**Versionen.** DuckDB **1.5** (die stabile C-API) und 2.0. Im Einsatz gesehen: 1.5.6 und 2.0.1 in der CI.

**PHP-Erweiterung.** `ffi` (mit PHP geliefert: `php-ffi`, `php<version>-ffi`) mit DuckDBs C-Bibliothek `libduckdb`
(`libduckdb.so` aus den Releases von DuckDB; `[DuckDBSettings] Library`). `ffi.enable=true` ist im Pool des Web-PHP
nötig: Der PHP-Standard `preload` erlaubt FFI nur auf der Kommandozeile.

**Einstellungen.** `DatabaseImplementation=duckdb`; `Database` ist die Datei.

**Installer.** Der Setup-Assistent bietet es an, wenn FFI verwendet werden darf (`ffi.enable=true`) und `libduckdb`
gefunden wird, und fragt nur nach einem Dateinamen (Standard `exponential.duckdb` in `var/storage/duckdb`); der
Kickstarter nimmt `Type=duckdb`; `exp:install --db=duckdb`, wobei `--db-name` die Datei ist (Standard
`var/storage/duckdb/exponential.duckdb`).

**Grenzen und Einzelheiten.** [DuckDB-Treiber](../funktionen/6.0/duckdb-datenbanktreiber.md),
[was geht und was nicht](../funktionen/6.0/duckdb-datenbanktreiber.md#was-geht-und-was-nicht).

### libSQL, Turso und rqlite

**Stand.** Die Datenbank einer Site auf einem libSQL-Server (`sqld`) oder in der Cloud von Turso, erreicht über die
HTTP-API des Servers. libSQL ist ein Fork von SQLite: Der Treiber `expLibSQLDB` ist der SQLite-Treiber mit einem
HTTP-Transport, SQL und Schema sind die von SQLite. Anders als eine SQLite-Datei können sich mehrere Webserver die
Datenbank teilen; ein DFS-Backend gibt es darauf nicht, die DFS-Metadaten kommen also in eine andere Datenbank. Turso
ist **ungetestet**. rqlite läuft auf einem Treiber derselben Familie (`expRqliteDB`): Eine Site wurde auf 8.43 mit drei
Knoten gemessen, ohne interaktive Transaktionen, und jeder Knoten nimmt Schreibzugriffe an und leitet sie an den
Leader weiter.

**Versionen.** sqld **0.22** oder neuer (Hrana 3; ältere Server in Hrana 2). Im Einsatz gesehen: sqld 0.24.33
(SQLite 3.47.0) in der CI.

**PHP-Erweiterung.** `curl` (`php-curl`, `php<version>-curl`), oder ohne curl `allow_url_fopen=On`; PHPs `sqlite3` ist
für eine Site auf einem libSQL-Server nicht nötig.

**Einstellungen.** `DatabaseImplementation=libsql` (Alias `sqld`), `turso` oder `rqlite`.

**Installer.** Der Setup-Assistent bietet libSQL an, wenn `curl` geladen ist, mit einem Modus (ein Server oder der
eingebettete Dateimodus in `var/storage/sqlite3`), einer URL, TLS, einer CA-Datei und dem Auth-Token, und Turso danach;
der Kickstarter nimmt `Type=libsql` (`sqld` wird akzeptiert) oder `turso`, mit `URL` und `TLS` und `Password` als
Auth-Token; `exp:install --db=libsql` oder `turso` nimmt `--db-url` und `--db-tls`, Port 8080 (443 für turso). Die
Datenbank des Servers wird zuerst geleert.

**Grenzen und Einzelheiten.** [libSQL- und Turso-Treiber](../funktionen/6.0/libsql-datenbanktreiber.md),
[was funktioniert und was nicht](../funktionen/6.0/libsql-datenbanktreiber.md#was-funktioniert-und-was-nicht).

### IBM Db2 und IBM Informix

**Stand.** `expDb2DB` und `expInformixDB` aus dem Kernel erreichen ihre Server über IBMs PECL-Erweiterungen, bei jedem
Push gegen beide Versionen jeder Datenbank getestet. Eine ganze Site installiert sich und läuft auf beiden (Db2 12.1 und
Informix 15, gemessen). Ein DFS-Cluster-Backend gibt es dafür nicht und keine Lesereplikate.

**Versionen.** Db2 **11.5** und 12.1 (11.5.9 und 12.1.6 getestet); Informix **14.10** und 15 (14.10.FC9W1 und 15.0.1
getestet), Informix über seinen DRDA-Listener.

**PHP-Erweiterung.** `pdo_ibm` oder `ibm_db2` mit IBMs Data Server Driver; Informix über `ibm_db2`.

**Einstellungen.** `DatabaseImplementation=db2` (Alias `ibm_db2`) oder `informix` (Alias `ifx`).

**Installer.** Der Setup-Assistent bietet sie an, wenn `pdo_ibm` oder `ibm_db2` geladen ist; der Kickstarter nimmt
`Type=db2` (`ibm_db2` wird akzeptiert) oder `informix` (`ifx`); `exp:install --db=db2` (auch `ibm_db2`, `pdo_ibm`;
Port 50000, Benutzer `db2inst1`, Datenbank `EXP`) oder `--db=informix` (auch `ifx`; der DRDA-Port 9089, Benutzer
`informix`).

**Grenzen und Einzelheiten.** Die Vorbereitung des Servers und die Grenzen:
[IBM-Db2-Treiber](../funktionen/6.0/db2-datenbanktreiber.md),
[IBM-Informix-Treiber](../funktionen/6.0/informix-datenbanktreiber.md).

### SAP HANA

**Stand.** Eine ganze Site läuft auf `expHANADB` aus dem Kernel (die Datenbank ist ein Schema), gemessen auf HANA,
express edition 2.00.088 und bei jedem Push dagegen getestet. Noch kein DFS-Cluster-Backend und keine Lesereplikate.

**Versionen.** SAP HANA 2.0 ab SPS 05 und HANA Cloud.

**PHP-Erweiterung.** PHPs `odbc` oder `pdo_odbc` mit SAPs HANA-ODBC-Treiber (`HDBODBC`).

**Einstellungen.** `DatabaseImplementation=hana` (Alias `saphana`).

**Installer.** Der Setup-Assistent bietet es an, wenn `odbc` oder `pdo_odbc` geladen und der HANA-ODBC-Treiber aus
`[HANASettings] Driver` registriert ist, und füllt Port 39041 vor; der Kickstarter nimmt `Type=hana` (`saphana` wird
akzeptiert); `exp:install --db=hana` (auch `saphana`, `hdb`): Port 39041, Benutzer `SYSTEM`, das Schema
`EXPONENTIAL`.

**Grenzen und Einzelheiten.** [SAP-HANA-Treiber](../funktionen/6.0/hana-datenbanktreiber.md).

### SAP ASE (Sybase)

**Stand.** Ein Treiber, **nicht gegen einen Server getestet**: `expASEDB` aus dem Kernel ist für ASE 15.7 und 16.0
geschrieben und nur ohne Server getestet, da kein ASE-Server zu haben war.

**Versionen.** Geschrieben für ASE 15.7 und 16.0.

**PHP-Erweiterung.** `pdo_dblib` von FreeTDS oder `pdo_odbc`.

**Einstellungen.** `DatabaseImplementation=ase` (Alias `sybase`).

**Installer.** Vom Setup-Assistenten nicht angeboten; der Kickstarter nimmt `Type=ase` (`sybase` wird akzeptiert);
`exp:install --db=ase` (auch `sybase`, `sapase`): Port 5000, Benutzer `sa`.

**Grenzen und Einzelheiten.** [SAP-ASE-Treiber](../funktionen/6.0/ase-datenbanktreiber.md).

### MonetDB

**Stand.** Eine spaltenorientierte Datenbank, die eine ganze Site hält, erreicht ohne PHP-Erweiterung. Ihr Treiber
lässt immer nur einen Schreiber schreiben, da MonetDBs optimistische Transaktionen sonst einen von zwei Schreibern
einer Tabelle scheitern ließen, und jede Anweisung kostet Millisekunden. Ein DFS-Backend gibt es darauf nicht.

**Versionen.** Dec2023 und später (Dec2023-SP4 und Dec2025-SP5 getestet).

**PHP-Erweiterung.** Keine: MAPI in reinem PHP.

**Einstellungen.** `DatabaseImplementation=monetdb`.

**Installer.** Der Setup-Assistent führt sie als Letzte auf, wann immer PHP einen Socket öffnen darf, und füllt Port
50000 und den Benutzer `monetdb` vor; der Kickstarter nimmt `Type=monetdb`; `exp:install --db=monetdb` (auch
`monetdbd`): Port 50000, Benutzer `monetdb`.

**Grenzen und Einzelheiten.**
[Spaltenorientierte Datenbanken: MonetDB und ClickHouse](../funktionen/6.0/spaltenorientierte-datenbanken.md),
[was geht und was nicht](../funktionen/6.0/spaltenorientierte-datenbanken.md#was-geht-und-was-nicht).

### ODBC

**Stand.** ODBC trägt eine Site auf SQL Server, PostgreSQL, MariaDB/MySQL und Db2: `DatabaseImplementation=odbc` mit
dem Dialekt in `[ODBCSettings]`, von jedem Installer installiert und von `exp:cluster:enable` geclustert. SQL Server
und Db2 laufen auf ihren eigenen Treibern mit ODBC als Schicht. Jede andere Datenbank mit ODBC-Treiber wird als
Datentabellen-Verbindung erreicht.

**Versionen.** Der ODBC-Treiber der Datenbank; gemessen auf SQL Server 2022, PostgreSQL 17, MariaDB 11.4 und
SQLite 3.45.

**PHP-Erweiterung.** `pdo_odbc` (der Standard) oder `odbc`, mit PHP geliefert; unter Linux unixODBC und der
ODBC-Treiber der Datenbank.

**Einstellungen.** `DatabaseImplementation=odbc`, mit `[ODBCSettings]`.

**Installer.** Der Setup-Assistent bietet einen Eintrag je Datenbank an, mit „(ODBC)“ gekennzeichnet, wenn `pdo_odbc`
oder `odbc` geladen ist; der Kickstarter nimmt `Type=odbc` mit `Dialect=sqlserver`, `postgresql`, `mysql` oder `db2`
(auch `odbc_sqlserver`, `odbc_pgsql`, `odbc_mysql`, `odbc_db2`) und `ODBCDriver`, `DataSourceName`,
`ConnectionString`; `exp:install --db=odbc` nimmt `--db-dialect`, `--db-odbc-driver`, `--db-dsn` (PostgreSQL, MySQL)
und `--db-connection-string`.

**Grenzen und Einzelheiten.** Die DFS-Metadaten sind die des Dialekts: SQL Server und PostgreSQL über PDO_ODBC,
MariaDB/MySQL über `mysqli`. [ODBC-Treiber](../funktionen/6.0/odbc-datenbanktreiber.md),
[Eine Site über ODBC](../funktionen/6.0/odbc-datenbanktreiber.md#eine-site-über-odbc).

## Protokollkompatible Datenbanken

Viele Produkte sprechen das Protokoll einer Datenbank, für die Exponential schon einen Treiber hat. Jedes läuft auf
diesem Treiber mit einem Profil dessen, was sein Produkt anders macht, und für den Kernel ist es die Datenbank, deren
Protokoll es spricht.

### Datenbanken mit dem PostgreSQL-Protokoll

Die Datenbanken, die das Protokoll von PostgreSQL sprechen, laufen auf einem Treiber, `expPostgreSQLWireDB` (neu in
6.0.15), einer Unterklasse des PostgreSQL-Treibers mit einem Profil je Datenbank. Für den Kernel ist jede von ihnen
PostgreSQL (`databaseName()` ist `postgresql`); das Profil ändert, was anders sein muss: Sperren, Wiederholungen,
Sequenzen, DDL, Pooler, TLS und Kaltstarts. Sie brauchen `pgsql`, installieren sich mit `exp:install --db=<name>`, dem
Kickstarter oder dem Setup-Assistenten (nach PostgreSQL aufgeführt) und nutzen das PostgreSQL-DFS-Backend. Die ersten
sechs:

| Datenbank | `DatabaseImplementation` | Stufe | Live getestet | Geht | Geht nicht oder anders |
|---|---|---|---|---|---|
| CockroachDB 23.2+ | `cockroachdb` | vollständige Site-Datenbank | ja, 25.2 | Kernel-Schema und ein Site-Paket, Inhalte, Administration; `READ COMMITTED`; Sequenzen; Datentabellen-Verbindungen | kein `LOCK TABLE` (Zeilensperren in `exp_wire_lock`); Advisory Locks sperren nichts; `SERIALIZABLE`-Transaktionen müssen eventuell wiederholt werden (`40001`); langsames DDL |
| YugabyteDB 2.20+ | `yugabytedb` | vollständige Site-Datenbank | ja, 2.25 | Kernel-Schema und ein Site-Paket, Inhalte, Administration; Sequenzen, temporäre Tabellen; Datentabellen-Verbindungen | kein `LOCK TABLE ... ACCESS EXCLUSIVE` (Zeilensperren); Advisory Locks nur als Preview-Flag; kein pgcrypto; IDs nicht in Einfügereihenfolge; langsames DDL |
| Google Cloud Spanner (PostgreSQL-Dialekt) | `spanner` | Datentabellen-Verbindung und Import | ja, der Emulator hinter PGAdapter | Tabellen, Indizes, Upserts, 64-Bit-IDs aus bit-umgekehrten Sequenzen (`RETURNING`), persistente Klassen auf der Verbindung | keine Site: keine gewöhnlichen Sequenzen, keine temporären Tabellen, kein `LOCK`, keine Advisory Locks, kein `md5()`, kein `smallint` |
| Neon | `neon` | vollständige Site-Datenbank (PostgreSQL) | **nein** | wie PostgreSQL; Kaltstarts werden wiederholt; TLS | der `-pooler`-Host ist Transaktionsmodus: kein Sitzungszustand |
| Supabase | `supabase` | vollständige Site-Datenbank (PostgreSQL) | **nein** | wie PostgreSQL; TLS; Supavisor im Sitzungsmodus | Port 6543 ist Transaktionsmodus; der direkte Host nur über IPv6 |
| Amazon Aurora PostgreSQL | `aurorapostgresql` | vollständige Site-Datenbank (PostgreSQL) | **nein** | wie PostgreSQL; Neuverbindung beim Failover außerhalb von Transaktionen; Reader-Endpunkt als Replikat | eine Transaktion während eines Failovers ist verloren; IAM-Tokens laufen ab |

AlloyDB Omni (`alloydb`), TimescaleDB (`timescaledb`), Citus und Azure Cosmos DB for PostgreSQL (`citus`), QuestDB
(`questdb`), Materialize (`materialize`), RisingWave (`risingwave`) und CrateDB (`cratedb`) laufen auf demselben
Treiber, jede mit ihrem eigenen Profil; ihre Stufen stehen in der Tabelle [Auf einen Blick](#auf-einen-blick).

**Installer.** Der Setup-Assistent führt sie nach PostgreSQL auf, wenn `pgsql` geladen ist, und füllt Port 26257
(CockroachDB) oder 5433 und den Benutzer `yugabyte` (YugabyteDB) vor; der Kickstarter nimmt `cockroachdb`,
`yugabytedb`, `neon`, `supabase` und `aurorapostgresql`, mit `SSLMode`, `SSLRootCert`, `Pooler` und `Endpoint`;
`exp:install` nimmt dieselben Namen mit `--db-sslmode`, `--db-sslrootcert`, `--db-pooler` und `--db-endpoint`.

**Cluster.** `exp:cluster:enable` gibt den fünf Site-Datenbanken der Tabelle das PostgreSQL-DFS-Backend
(`expDFSFileHandlerPostgresqlBackend`, Gateway `dfspostgresql`), mit seinen Tabellen in der eigenen Datenbank der Site.
Es hat jede DFS-Prüfung live auf CockroachDB 25.2 und YugabyteDB 2.25 bestanden (auf YugabyteDB wird `lock_timeout`
nicht angewandt, ein Speichern wartet also auf eine gehaltene Zeilensperre). Neon, Supabase und Aurora PostgreSQL
werden ebenso zugeordnet, aber nicht gegen den Dienst getestet. Spanner hält keine Site und bekommt keinen Cluster.

**Einzelheiten.** [Datenbanken mit dem PostgreSQL-Protokoll](../funktionen/6.0/postgresql-wire-datenbanken.md).

### Datenbanken, die das MySQL-Protokoll sprechen

TiDB, Vitess und PlanetScale, SingleStore, MariaDB Xpand und Amazon Aurora MySQL laufen ab 6.0.15 auf eigenen
Treibern: Jeder ist der MySQL-Treiber mit einem Profil dessen, was seine Datenbank anders macht (`expTiDBDB`,
`expVitessDB`, `expSingleStoreDB`, `expXpandDB`, `expAuroraMySQLDB`, alle Unterklassen von `expMySQLWireDB`;
`DatabaseImplementation` `tidb`, `vitess`, `singlestore`, `xpand`, `aurora`). Sie brauchen `mysqli`, installieren sich
mit `exp:install --db=<name>`, dem Kickstarter oder dem Setup-Assistenten (nach MySQL aufgeführt) und nutzen das
MySQL-DFS-Backend.

| Datenbank | Erreichte Stufe | Geht | Geht nicht oder anders |
|---|---|---|---|
| TiDB | ganze Site, gemessen auf 8.5.1 | eine ganze Site, DFS-Cluster, Fremdschlüssel, Savepoints | `READ UNCOMMITTED`, `SERIALIZABLE`, `XA`; Lesesperren werden `FOR UPDATE`; `LOCK TABLES` wird `GET_LOCK()`; kein Volltextindex |
| Vitess, PlanetScale | ganze Site in einem ungesplitteten Keyspace, gemessen auf Vitess 25 | eine ganze Site, DFS-Cluster, alles, was MySQL 8 kann | keine Fremdschlüssel (weggelassen); Transaktionen werden nach der Zeitgrenze des Tablets abgebrochen (PlanetScale 20 s): mit einer längeren installieren; gesplittete Keyspaces nicht für eine Site |
| SingleStore | ganze Site, gemessen auf 10.10 | eine ganze Site (Referenztabellen), DFS-Cluster, Zeitstempel nach 2038 | keine Fremdschlüssel, kein `FULLTEXT` auf Rowstore, `SAVEPOINT` tut nichts, nur `READ COMMITTED`, kein `GET_LOCK()` |
| MariaDB Xpand | Treiber und Profil, nicht gemessen | erwartet: wie MySQL | kein `FULLTEXT`; IDs nicht in Einfügereihenfolge |
| Aurora MySQL | Treiber und Profil, nicht gemessen | erwartet: wie MySQL 8.0 | nach einem Failover verbindet sich der Treiber neu mit einem Writer, der nur noch lesbar geworden ist |

Percona Server (`percona`), Percona XtraDB Cluster (`pxc`), Dolt (`dolt`), OceanBase (`oceanbase`), StarRocks
(`starrocks`), Apache Doris (`doris`) und Manticore Search (`manticore`) laufen ebenfalls auf `expMySQLWireDB`, jede
mit ihrem eigenen Profil; ihre Stufen stehen in der Tabelle [Auf einen Blick](#auf-einen-blick).

**Installer.** Der Setup-Assistent führt sie nach MySQL auf, wenn `mysqli` geladen ist, und füllt für TiDB Port 4000
vor; der Kickstarter nimmt `tidb`, `vitess` (`planetscale`), `singlestore` (`memsql`), `xpand` und `aurora`
(`aurora-mysql`, `auroramysql`), mit `SSL` und `SSLCA`; `exp:install` nimmt dieselben Namen mit `--db-ssl=enabled` oder
`verify` und `--db-ssl-ca`. Auf Vitess muss der Keyspace bestehen.

**Einzelheiten.** Die Einstellungen (`[MySQLWireSettings]`) und jede Regel, die die Treiber anwenden:
[Datenbanken, die das MySQL-Protokoll sprechen](../funktionen/6.0/mysql-wire-datenbanken.md).

### Datenbanken mit dem MongoDB-Protokoll

FerretDB (`ferretdb`), Amazon DocumentDB (`documentdb`) und Azure Cosmos DB for MongoDB (`cosmosdb` für Request Units,
`cosmosdbvcore` für vCore) laufen auf Unterklassen des MongoDB-Adapters (`expFerretDB`, `expDocumentDB`,
`expCosmosMongoDB`, `expCosmosVCoreDB`) und brauchen die Erweiterung `mongodb`. Eine Site wurde auf FerretDB 2.7 über
PostgreSQL mit DocumentDB gemessen; DocumentDB und Cosmos DB sind ungetestet (ihre Stufen stehen in der Tabelle
[Auf einen Blick](#auf-einen-blick)). Einzelheiten:
[Datenbanken mit dem MongoDB-Protokoll](../funktionen/6.0/mongodb-wire-datenbanken.md).

## Datentabellen-Verbindungen und Importquellen

Diese Datenbanken tragen keine Site. Sie sind [Datentabellen-Verbindungen](../funktionen/6.0/datentabellen.md),
Importquellen oder beides, alle neu in 6.0.15. Die Graphdatenbanken, die NoSQL-Dienste der Cloud und die
Schlüssel-Wert-Speicher aus der Tabelle [Auf einen Blick](#auf-einen-blick) gehören ebenfalls hierher; jeder Name dort
führt zu seiner Seite.

### ClickHouse

**Stand.** Eine Datentabellen-Verbindung und eine Importquelle: ClickHouse setzt keine Schlüssel durch und hat keine
Transaktionen über Anweisungen, deshalb kann keine Site darauf laufen
([warum keine Site](../funktionen/6.0/spaltenorientierte-datenbanken.md#warum-keine-site-datenbank)).

**Versionen.** 24.8 und später (24.8 und 25.8 getestet).

**PHP-Erweiterung.** Keine: HTTP über `curl` oder PHPs HTTP-Stream.

**Einstellungen.** `DatabaseImplementation=clickhouse`, nur für Datentabellen-Verbindungen.

**Einzelheiten.** [Spaltenorientierte Datenbanken: MonetDB und ClickHouse](../funktionen/6.0/spaltenorientierte-datenbanken.md).

### Apache Cassandra und ScyllaDB

**Stand.** Datentabellen-Verbindungen und eine Importquelle (`exp:cassandra:import`), keine Site-Datenbanken: CQL
kennt keine Joins, keine Unterabfragen und keine Transaktionen über mehrere Zeilen, und der Kernel löst jede URL mit
einem Join auf
([warum keine Site](../funktionen/6.0/cassandra-scylladb-treiber.md#warum-keine-site-auf-cassandra-läuft)).

**Versionen.** Cassandra 4.0 bis 5.0, ScyllaDB 2025.1 und neuer (5.0.9 und 2025.1.17 getestet).

**PHP-Erweiterung.** PHP 8.1 und die Bibliothek `mroosz/php-cassandra`.

**Einstellungen.** `cassandra`; `scylladb` (Alias `scylla`), nur für Datentabellen-Verbindungen.

**Einzelheiten.** [Cassandra- und ScyllaDB-Treiber](../funktionen/6.0/cassandra-scylladb-treiber.md).

### Couchbase und Apache CouchDB

**Stand.** Datentabellen-Verbindungen und Importquellen (`exp:couchbase:import`, `exp:couchdb:import`); keine von
beiden trägt eine Site, und beide wurden dafür gemessen. `expCouchbaseDB` (`couchbase`) macht aus dem SQL des Kernels
das SQL++ von Couchbase und beantwortet es in einem Scope eines Buckets, über die REST-API des Query-Dienstes;
`expCouchDBDB` (`couchdb`) hält Tabellen als Dokumente einer CouchDB-Datenbank und beantwortet SQL auf einer
SQLite-Kopie der Dokumente, die eine Anweisung braucht, im Speicher.

**Versionen.** Couchbase Server 7.2 und neuer, Community oder Enterprise (7.6.2 und 7.2.4 getestet); CouchDB 3.3 und
3.4 (3.4.3 und 3.3.3 getestet).

**PHP-Erweiterung.** `curl`; CouchDB zusätzlich `sqlite3`. Weder ein Couchbase-SDK noch eine CouchDB-Erweiterung ist
nötig.

**Einstellungen.** `couchbase` oder `couchdb`, nur für Datentabellen-Verbindungen.

**Einzelheiten.** [Couchbase-Treiber](../funktionen/6.0/couchbase-treiber.md) und
[Apache-CouchDB-Treiber](../funktionen/6.0/couchdb-treiber.md).

### Microsoft Access

**Stand.** MS Access trägt keine Site: `exp:access:import` kopiert die Tabellen einer Access-Datei (`.accdb`, `.mdb`)
in die Datenbank der Site oder in eine Datentabellen-Verbindung, und unter Windows liest und schreibt der kleine
Treiber `expMSAccessDB` Access-Dateien an Ort und Stelle.

**Versionen.** Access 97 (JET3) bis ACE.

**PHP-Erweiterung.** Unter Windows `odbc` und `pdo_odbc` mit der Access Database Engine 2016 x64 (dem Redistributable
von Microsoft); unter Linux die Programme von MDBTools (`mdb-tables`, `mdb-schema`, `mdb-json`) für den Import, aus dem
Paket `mdbtools` (Debian, Ubuntu, EPEL).

**Einstellungen.** `DatabaseImplementation=msaccess` (Alias `access`), unter Windows.

**Einzelheiten.** [MS-Access-Unterstützung](../funktionen/6.0/ms-access-unterstuetzung.md).

## Konfiguration

Wie eine Site ihre Datenbank benennt, welche Serverversionen und PHP-Erweiterungen jede Datenbank braucht, wie jede
Text speichert und wie Sie herausfinden, welche Datenbank eine laufende Site verwendet.

### Die Einstellungen: DatabaseSettings in site.ini

Die Verbindung wird in `settings/site.ini` im Block `[DatabaseSettings]` konfiguriert und in
`settings/override/site.ini.append.php` oder in der `site.ini.append.php` eines Siteaccess überschrieben (nie an Ort
und Stelle geändert). Die Installer schreiben diese Überschreibung für Sie. `DatabaseImplementation` benennt den
Treiber mit einem Alias, den `ImplementationAlias[]` einer Klasse zuordnet. Das Beispiel für die Einstellungen jeder
Datenbank steht in ihrem Abschnitt unter [Eine Datenbank wählen](#eine-datenbank-wählen).

| Alias in `DatabaseImplementation` | Klasse |
|---|---|
| `sqlite3` | `eZSQLite3DB` (`lib/ezdb/classes/ezsqlite3db.php`) |
| `ezpostgresql`, `postgresql`, `pgsql` | `eZPostgreSQLDB` (`lib/ezdb/classes/ezpostgresqldb.php`) |
| `mongodb` | `expMongoDB` (`lib/ezdb/classes/expmongodb.php`) |
| `ezmysqli`, `mysqli`, `ezmysql`, `mysql` | `eZMySQLiDB` (`lib/ezdb/classes/ezmysqlidb.php`) |
| `ezoracle`, `oracle` | `eZOracleDB` (in der Erweiterung `ezoracle`, registriert durch deren eigene `site.ini.append.php`) |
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
| `cassandra`; `scylladb`, `scylla` | `expCassandraDB`; `expScyllaDB` (`lib/ezdb/classes/expcassandradb.php`, `expscylladb.php`); nur Datentabellen-Verbindungen |
| `couchbase` | `expCouchbaseDB` (`lib/ezdb/classes/expcouchbasedb.php`); nur Datentabellen-Verbindungen |
| `couchdb` | `expCouchDBDB` (`lib/ezdb/classes/expcouchdbdb.php`); nur Datentabellen-Verbindungen |
| `clickhouse` | `expClickHouseDB` (`lib/ezdb/classes/expclickhousedb.php`); nur Datentabellen-Verbindungen |
| `neo4j`; `neptune`; `arangodb`; `surrealdb` | `expNeo4jDB`, `expNeptuneDB`, `expArangoDBDB`, `expSurrealDBDB`; nur Datentabellen-Verbindungen |

Leeren Sie nach einer Änderung den INI-Cache, damit jeder Prozess sie liest, und starten Sie die Worker von Velocity
neu, wenn Velocity die Site ausliefert:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/console exp:velocity restart --allow-root-user
```

Den wirksamen Wert lesen Sie mit `php bin/php/console exp:ini get site.ini/DatabaseSettings/DatabaseImplementation`.

> [!NOTE]
> Ein falsch geschriebener Alias bricht die Anfrage nicht sofort ab: Der Kernel weicht auf eine Null-Datenbank aus
> und protokolliert „Database implementation not supported“ in `var/log/error.log`, und danach schlägt jede
> Inhaltsseite fehl. Lesen Sie zuerst `error.log`, wenn sich eine Site verhält, als wäre ihre Datenbank nicht
> erreichbar.

### Versionen, am Code überprüft

Für jede Datenbank gibt es drei verschiedene Zahlen, die man leicht verwechselt:

- **Untergrenze des Assistenten**: die älteste Serverversion, die der Setup-Assistent akzeptiert, aus
  `eZSetupDatabaseMap()` in `kernel/setup/ezsetupcommon.php`. Sie ist eine technische Untergrenze aus früheren
  Releases, keine Empfehlung.
- **Praktisches Minimum**: die älteste Version, die die aktuellen Treiber tatsächlich brauchen, wie es der Treibercode
  und die Treiberdokumentation angeben.
- **Im Einsatz gesehen**: die Versionen, auf denen das Projekt seinen Entwicklungsserver und seine CI betreibt.

| Datenbank | Untergrenze des Assistenten | Praktisches Minimum | Im Einsatz gesehen |
|---|---|---|---|
| 1. SQLite 3 | 3.0.1 | **3.33** (der Treiber schreibt MySQLs `UPDATE ... JOIN` in `UPDATE ... FROM` um, das SQLite ab 3.33 kennt; `eZSQLite3DB::rewriteJoinedUpdate()`) | Bibliothek 3.34.1 in PHP 8.5 auf dem Entwicklungsserver; die SQLite-Bibliothek der CI-Images (Version nicht festgelegt) |
| 2. PostgreSQL | 8.0 | **13** (der Installer legt `pgcrypto` an, ab PostgreSQL 13 eine vertrauenswürdige Erweiterung); ab 15 muss der Benutzer der Site Eigentümer der Datenbank sein | 13.23 auf dem Entwicklungsserver; 13, 15, 18 und 19 in der CI (alle Suiten), 13 bis 19 für das DFS-Cluster-Backend; 18.7 und 19.0 zusätzlich geprüft für Installation, Upgrade-Sicherung, die Datenbankstufe des Upgrades, die Umstellung von MySQL auf PostgreSQL und das Lesereplikat |
| 3. MongoDB | 4.0 | Server **6.0**, PHP **8.2** oder neuer, PHP-Erweiterung `mongodb` **1.18** oder neuer ([MongoDB als Datenbank](../funktionen/6.0/mongodb-datenbankunterstuetzung.md)) | Server 8.3.13 mit Erweiterung 2.3.3 auf PHP 8.5 auf dem Entwicklungsserver |
| 4. MariaDB | 4.1.1 (die MySQL-Nummer) | ein Release, das Ihr Anbieter noch unterstützt; `utf8mb4` und InnoDB | 10.5.29 auf dem Entwicklungsserver; 11.4 (eine ganze Site über ODBC) und 11.8 (das Container-Image, nächtlich) in der CI |
| 5. Oracle | 19.0 | **19c** (der Treiber verwendet `STANDARD_HASH` und `OFFSET`/`FETCH`; 11g und älter werden nicht unterstützt) | Oracle AI Database 26ai Free (23.26) mit oci8 3.4.1 und Instant Client 23.26 auf PHP 8.5 |
| 6. MySQL | 4.1.1 | ein Release, das Ihr Anbieter noch unterstützt; `utf8mb4` und InnoDB | 8.0 in der CI |
| 7. SQL Server, Azure SQL | 14.0 | **SQL Server 2017** (`STRING_AGG`, `TRIM`, `CONCAT_WS`); 2016 und älter verbinden sich mit einer Warnung, Azure SQL Edge ist eingestellt | 2022 CU28 auf dem Entwicklungsserver; 2017, 2019, 2022 und 2025 in der CI |
| Firebird | 4.0 | **4.0** (Namen über 31 Zeichen, `CRYPT_HASH()`); PHP **8.4** für `pdo_firebird` | 4.0 und 5.0.4 in der CI |
| DuckDB | 1.5 | **1.5** (die stabile C-API) | 1.5.6 und 2.0.1 in der CI |
| libSQL (sqld), Turso | 3.33 (das `sqlite_version()` des Servers, im Dateimodus das von PHP) | **sqld 0.22** (Hrana 3; ältere Server in Hrana 2) | sqld 0.24.33 (SQLite 3.47.0) in der CI |
| IBM Db2 | 11.5 | **11.5** | 11.5.9 und 12.1.6 in der CI |
| IBM Informix | 14.10 | **14.10** | 14.10.FC9W1 und 15.0.1 in der CI |
| SAP HANA | 2.00.050 | **2.0 SPS 05** | HANA, express edition 2.00.088 in der CI |
| SAP ASE | 15.7 | geschrieben für 15.7 und 16.0 | keine: kein Server zum Testen |
| MonetDB | 11.49 | **Dec2023** | Dec2023-SP4 und Dec2025-SP5 in der CI |
| TiDB | 5.7.25 (was TiDB als MySQL-Version meldet) | **6.5** | 8.5.1 in der CI |
| Vitess, PlanetScale | 5.7.0 | ein ungesplitteter Keyspace | Vitess 25 `vttestserver` in der CI |
| SingleStore | 5.7.0 | **8.5** | 10.10 in der CI |
| MariaDB Xpand, Aurora MySQL | 5.0.45, 8.0.0 | Xpand 6, Aurora MySQL 3 (nach der Dokumentation der Hersteller) | keine: nicht gemessen |
| CockroachDB | 23.2 | **23.2** (`READ COMMITTED`) | 25.2 in der CI |
| YugabyteDB | 11.2 (das PostgreSQL, auf dem es aufbaut) | **2.20** | 2.25 in der CI |
| Neon, Supabase, Aurora PostgreSQL | 14.0, 14.0, 13.0 | wie das PostgreSQL des Dienstes | keine: nicht gemessen |

Verwenden Sie eine Serverversion, für die Ihr Anbieter noch Sicherheitskorrekturen liefert. Die Untergrenzen gibt es,
damit der Assistent einen alten Server nicht von vornherein ablehnt; sie sind kein Versprechen, dass ein Server dieses
Alters mit den aktuellen Treibern funktioniert.

**PHP.** Exponential 6.0.x läuft auf PHP 8.0 bis 8.5 (PHP 7.4 ohne Support nutzbar) (`composer.json`,
`"php": "^7.4 || ... || ^8.8"`). Die Datenbanktreiber folgen diesem Bereich mit diesen Ausnahmen: Der MongoDB-Adapter
braucht PHP 8.2 oder neuer, und Firebird braucht das `pdo_firebird` von PHP 8.4 oder neuer. Velocity, der empfohlene
Webserver, braucht PHP 8.0. Siehe [Kapitel 2](../installation/02-voraussetzungen.md#22-php).

### PHP-Erweiterungen

Eine Datenbankerweiterung ist erforderlich. Der kritische Test `database_extensions` des Setup-Assistenten ist
bestanden, wenn mindestens eine von `sqlite3`, `mysqli`, `pgsql`, `mongodb`, `oci8`, `sqlsrv`, `pdo_sqlsrv`,
`pdo_firebird`, `pdo_ibm`, `ibm_db2`, `ffi`, `pdo_odbc`, `odbc` und `curl` geladen ist (`settings/setup.ini`, Block
`[database_extensions]`:
`Extensions=sqlite3;mysqli;pgsql;mongodb;oci8;sqlsrv;pdo_sqlsrv;pdo_firebird;pdo_ibm;ibm_db2;ffi;pdo_odbc;odbc;curl`,
`Require=one`). Die Datenbankseite des Assistenten bietet dann die Datenbanken jeder gefundenen Erweiterung an:
`sqlite3`, `mysqli` (mit den Datenbanken des MySQL-Protokolls), `pgsql` (mit den Datenbanken des PostgreSQL-Protokolls),
`mongodb`, `oci8`, `sqlsrv` oder `pdo_sqlsrv` (SQL Server), `pdo_firebird`, `pdo_ibm` oder `ibm_db2` (Db2, Informix),
`ffi` (DuckDB), `pdo_odbc` oder `odbc` (die ODBC-Einträge, SAP HANA) und `curl` (libSQL, Turso). `ffi` zählt nur, wo
FFI im Prozess verwendet werden darf: mit `ffi.enable=true`. Der PHP-Standard `preload` erlaubt FFI nur auf der
Kommandozeile; dann zählt der Assistent im Web `ffi` nicht und bietet DuckDB nicht an. DuckDB braucht außerdem
`libduckdb` (`[DuckDBSettings] Library`). Die Systemprüfung hat für jede Datenbankerweiterung, die sie als fehlend
melden kann, eine Erklärungsseite. Installieren Sie nur die Erweiterung, die Ihre Site verwendet.

| Datenbank | Erweiterung | Woher sie kommt |
|---|---|---|
| 1. SQLite 3 | `sqlite3` | in PHP enthalten; RHEL-Familie `php-pdo` (enthält auch `pdo_sqlite`), Debian und Ubuntu `php<version>-sqlite3`. `pdo_sqlite` braucht der Kernel nicht; die Installer von Exponential Platform verwenden es. |
| 2. PostgreSQL | `pgsql` | in PHP enthalten; `php-pgsql`, `php<version>-pgsql` |
| 3. MongoDB | `mongodb` (PECL) und die Composer-Bibliothek `mongodb/mongodb` | `pecl install mongodb` oder `php-pecl-mongodb`; die Bibliothek mit `composer require mongodb/mongodb` (`composer.json` schlägt sie nur vor). Die CI installiert `mongodb/mongodb` `^1.21 || ^2.0`. |
| 4. MariaDB, 6. MySQL | `mysqli` | in PHP enthalten (mysqlnd); `php-mysqlnd`, `php<version>-mysql` |
| 5. Oracle | `oci8` (PECL) | PECL oci8 3.4 für PHP 8.4 und 8.5, 3.2 für PHP 8.1 bis 8.3, gebaut gegen einen Oracle-Client (der Instant Client genügt); EPEL, Remi oder Ihr Anbieter |
| 7. SQL Server, Azure SQL | `sqlsrv` oder `pdo_sqlsrv` (PECL, Microsoft), oder `pdo_odbc` mit Microsofts ODBC Driver 17 oder 18, oder `pdo_dblib` (FreeTDS) | Microsofts Pakete für Linux und seine DLLs für Windows; `pdo_odbc` und `pdo_dblib` gehören zu PHP ([Schichten](../funktionen/6.0/sqlserver-datenbanktreiber.md#unterstützte-server-und-php-schichten)) |
| Firebird | `pdo_firebird` von **PHP 8.4 oder neuer** | mit PHP geliefert; braucht die Client-Bibliothek von Firebird (`libfbclient2`; `firebird-dev`, um PHP damit zu bauen). PHP 8.3 und älter: dessen `pdo_firebird` hält im Autocommit-Modus eine Transaktion offen und wird abgelehnt |
| DuckDB | `ffi` und die C-Bibliothek `libduckdb` von DuckDB | `ffi` wird mit PHP geliefert (`php-ffi`, `php<version>-ffi`); `ffi.enable=true` im Pool des Web-PHP (der Standard `preload` erlaubt FFI nur auf der Kommandozeile); `libduckdb.so` aus den Releases von DuckDB |
| libSQL (sqld), Turso | `curl`, oder ohne curl `allow_url_fopen=On` | mit PHP geliefert (`php-curl`, `php<version>-curl`); PHPs `sqlite3` ist für eine Site auf einem libSQL-Server nicht nötig |
| IBM Db2, IBM Informix | `pdo_ibm` oder `ibm_db2` (PECL) | mit IBMs Data Server Driver; Informix über `ibm_db2` und seinen DRDA-Listener |
| SAP HANA | `odbc` oder `pdo_odbc` | mit PHP geliefert; SAPs HANA-ODBC-Treiber (`HDBODBC`) |
| SAP ASE | `pdo_dblib` (FreeTDS) oder `pdo_odbc` | mit PHP geliefert |
| MonetDB, ClickHouse | keine | MonetDB: MAPI in reinem PHP; ClickHouse: HTTP über `curl` oder PHPs HTTP-Stream |
| TiDB, Vitess, SingleStore, Xpand, Aurora MySQL | `mysqli` | wie MySQL |
| CockroachDB, YugabyteDB, Spanner, Neon, Supabase, Aurora PostgreSQL | `pgsql` | wie PostgreSQL |
| ODBC | `pdo_odbc` (Standard) oder `odbc` | mit PHP geliefert; unter Linux unixODBC und der ODBC-Treiber der Datenbank |
| MS Access | Windows: `odbc` und `pdo_odbc` mit der Access Database Engine 2016 x64; Linux: die Programme von MDBTools (`mdb-tables`, `mdb-schema`, `mdb-json`) für den Import | das Redistributable von Microsoft; `mdbtools` (Debian, Ubuntu, EPEL) |
| Apache Cassandra, ScyllaDB | die Bibliothek `mroosz/php-cassandra` (PHP 8.1) | Composer |
| Couchbase, Apache CouchDB | `curl`; CouchDB zusätzlich `sqlite3` | mit PHP geliefert (`php-curl`, `php<version>-curl`); weder ein Couchbase-SDK noch eine CouchDB-Erweiterung ist nötig |

Prüfen Sie mit `php -m`, welche Erweiterungen ein PHP hat, und denken Sie daran, dass das PHP des Webservers und das
PHP der Kommandozeile getrennt konfiguriert sind: Prüfen Sie beide. Der optionale Test `database_all_extensions` des
Assistenten listet die fehlenden Datenbankerweiterungen auf; er dient nur zur Information.

### Zeichensätze und Kollationen

Exponential speichert und liefert Text als UTF-8. Jede Engine nennt das anders:

| Datenbank | Die Datenbank anlegen mit | Hinweise |
|---|---|---|
| 1. SQLite 3 | nichts zu wählen | SQLite speichert Text als UTF-8. `=` vergleicht unter Beachtung der Groß- und Kleinschreibung; `LIKE` ignoriert sie nur für ASCII-Buchstaben. |
| 2. PostgreSQL | `--encoding=UTF8 --template=template0` | Mit `template0` können Sie die Kodierung unabhängig vom Standard des Servers wählen. Vergleiche beachten die Groß- und Kleinschreibung. |
| 3. MongoDB | nichts zu wählen | BSON-Zeichenketten sind UTF-8. Vergleiche beachten die Groß- und Kleinschreibung, sofern für die Abfrage oder den Index keine Kollation gesetzt ist. |
| 4. MariaDB | `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` | Der Assistent lehnt eine Datenbank ab, deren Standardzeichensatz nicht UTF-8 ist („cannot be used, the setup wizard wants to create the site in ...“). Die Standardkollationen vergleichen ohne Beachtung der Groß- und Kleinschreibung. |
| 5. Oracle | Datenbankzeichensatz `AL32UTF8` | Der Treiber verbindet sich in AL32UTF8; `NLS_LANG` wird nicht gebraucht. Beachtet die Groß- und Kleinschreibung, sofern nicht `OracleCaseInsensitive=enabled` gesetzt ist. |
| 6. MySQL | `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` | Wie bei MariaDB. |
| 7. SQL Server, Azure SQL | eine UTF-8-Kollation (`_UTF8`, 2019 und neuer) oder `NVARCHAR` | Siehe [Microsoft-SQL-Server-Treiber](../funktionen/6.0/sqlserver-datenbanktreiber.md). |

**Die Verbindung bei MySQL und MariaDB.** `Charset=utf-8` (der Standard) wird als `utf8` an den Server geschickt, was
beide Server als das Drei-Byte-`utf8mb3` behandeln. Halten Sie die Datenbank trotzdem in `utf8mb4`: Es kostet nichts.
Lässt sich der Zeichensatz der Verbindung nicht setzen, läuft der Treiber weiter und protokolliert die Warnung „could
not set the connection charset“; sie wird nur protokolliert, wenn Warnungen protokolliert werden
(`site.ini [DebugSettings] AlwaysLog[]=warning`).

**Groß- und Kleinschreibung.** Eine Suche nach Login oder Kennung, die für die Kollationen von MySQL ohne Beachtung der
Groß- und Kleinschreibung geschrieben wurde, findet auf PostgreSQL, Oracle oder MongoDB unter Umständen nichts.
Vergleichen Sie `lower(...)` auf beiden Seiten, wo die Groß- und Kleinschreibung keine Rolle spielen darf.

**Die Seite Systeminformationen** (Setup > Systeminformationen) warnt, wenn der Zeichensatz der Verbindung nicht UTF-8
ist.

### Welche Datenbank verwendet meine Site?

- In der Administration: **Setup > Systeminformationen**, die Karte **Datenbank**: Engine und Serverversion,
  Treiberklasse, die Datei (SQLite) oder Server und Datenbankname, Zeichensatz, Anzahl der Tabellen und Größe.
- Auf der Kommandozeile:

  ```bash
  php bin/php/console exp:ini get site.ini/DatabaseSettings/DatabaseImplementation --allow-root-user
  ```

- **Setup > Upgrade-Prüfung**, „Überprüfe Datenbankkonsistenz“, vergleicht die Tabellen, Felder und Indizes mit dem
  Schema des Release für MySQL und MariaDB, PostgreSQL, SQLite und MongoDB
  ([Die Upgrade-Prüfung](../anleitungen/upgrade-pruefung.md)).
- Im Code: `eZDB::instance()->databaseName()` liefert `sqlite`, `postgresql`, `mongo`, `mysql`, `oracle`, `SQLServer`,
  `firebird`, `duckdb`, `MSAccess` oder, für den allgemeinen ODBC-Dialekt, `odbc`. Die Datenbanken des
  MySQL-Protokolls antworten `mysql`, die des PostgreSQL-Protokolls `postgresql`; bei letzteren nennt
  `databaseVariant()` die Datenbank selbst. libSQL und Turso antworten `sqlite` (der Treiber ist der SQLite-Treiber
  über HTTP); `instanceof expLibSQLDB` unterscheidet sie.

## Installation und Upgrades

Drei Installer im Kernel richten eine Site auf einer Datenbank ein, xne aktualisiert eine installierte Site, und die
Schemawerkzeuge ziehen eine Site von einer Datenbank auf eine andere um.

### Unterstützung durch die Installer

Exponential hat drei Installer im Kernel. Alle drei unterstützen die sieben Datenbanken der offiziellen Reihenfolge,
Firebird, DuckDB, IBM Db2 und Informix, SAP HANA, libSQL und Turso, MonetDB und die Datenbanken des MySQL- und des
PostgreSQL-Protokolls; der Setup-Assistent bietet jede an, wenn das PHP, das ihn ausführt, die Datenbank erreicht (ihre
Erweiterung, bei SAP HANA zusätzlich SAPs registrierter ODBC-Treiber, bei MonetDB nur ein Socket). Über ODBC
installieren alle drei SQL Server, PostgreSQL, MariaDB/MySQL und Db2 (`--db=odbc` mit `--db-dialect`). SAP ASE
installieren nur der Kickstarter und `exp:install`. MS Access, Spanner, ClickHouse, Cassandra und ScyllaDB, Couchbase
und CouchDB sind keine Site-Datenbanken und haben keinen Eintrag in den Installern.

**Die Seite „Datenbanksystem wählen“ des Setup-Assistenten** gruppiert die angebotenen Datenbanken nach den Stufen
dieser Seite:

- **Empfohlen** (SQLite, PostgreSQL).
- **Ganze Site, in der CI getestet** (auch rqlite: 8.43 auf drei Knoten, ohne interaktive Transaktionen; auch IBM Db2:
  eine ganze Site läuft live auf Db2 12.1.6 mit PHP 8.5, Startseite, Administration und Suche).
- **Ganze Site, kompatibler Dienst** (Turso, Neon, Supabase, Aurora PostgreSQL, Xpand, Aurora MySQL: dieselbe Engine,
  der Dienst nicht live getestet; Db2 über ODBC: dieselbe Db2-Engine wie die erprobte Site, der Weg über ODBC noch
  nicht live getestet).
- **Experimentell: noch nicht gegen einen Server getestet** (eine Datenbank, die eine Site installieren kann, aber noch
  nicht gegen einen laufenden Server erprobt wurde; die Gruppe erscheint nur, wenn sie eine enthält).

Alles, was der Assistent anbietet, ist für eine Site. Empfohlen steht offen und zuerst; die Gruppen kompatibler Dienst
und experimentell sind eingeklappt (ein geschlossenes `<details>`, geöffnet, wenn es die vorausgewählte Datenbank
enthält), damit neue Benutzer zuerst die empfohlenen Datenbanken sehen. Cloudflare D1 wird gar nicht angeboten
(`NOT_OFFERED_TYPES` in `kernel/setup/steps/ezstep_database_choice.php`): Seine API erlaubt 1.200 Anfragen in
5 Minuten, zu wenige für eine Site; wie die Datenbanken für Datentabellen wird es nur auf dieser Seite genannt. Jede
Datenbank hat ein Feld mit den öffentlich bekannten Datenbanken und Diensten, die sie umfasst, ihrer
Cluster-Unterstützung und den getesteten Versionen. Die Seite liest diese Angaben aus `settings/setup.ini`
(`[DatabaseChoiceSettings]` und ein `[DatabaseChoice_<type>]` je Datenbank); ändern Sie sie dort und auf dieser Seite
gemeinsam. Eine Datenbank ohne ihr `[DatabaseChoice_<type>]` (ein veralteter INI-Cache, ein neuer Treiber) steht unter
„Weitere unterstützte Datenbanken“ ohne Stufe, nie als experimentell, und ganz ohne Einstellungen bleiben SQLite und
PostgreSQL empfohlen; die Debug-Ausgabe zeigt dann eine Warnung.

**Die Reihenfolge der Liste des Assistenten** (seit dem 27. November 2026): MariaDB / MySQL Improved, PostgreSQL,
SQLite (vorausgewählt, daher zuerst angezeigt), MongoDB und Oracle; direkt unter Oracle Microsoft SQL Server, SQL
Server über ODBC, Firebird und DuckDB; dann die Datenbanken des MySQL- und des PostgreSQL-Protokolls; dann jede später
hinzugekommene Datenbank (Db2, Informix, die übrigen ODBC-Dialekte, SAP HANA, libSQL und Turso); MonetDB zuletzt.
Einzelheiten: [Kapitel 5, Datenbanksystem auswählen](../installation/05-setup-assistent.md#535-datenbanksystem-auswählen).

| Datenbank | Setup-Assistent (Browser) | Kickstarter (`kickstart.ini`, `[database_choice] Type=`) | `exp:install --db=` |
|---|---|---|---|
| 1. SQLite 3 | ja, als Erstes aufgeführt und vorgewählt (`settings/setup.ini [DatabaseSettings] DefaultType=sqlite3`); schlägt `sqlite.db` vor | `sqlite3` (der Standard in `kickstart.ini-dist`) | `sqlite` (der Standard; auch `sqlite3`), Datei `exponential.db` |
| 2. PostgreSQL | ja; füllt Port 5432 und Benutzer `postgres` vor; legt `pgcrypto` an oder sagt Ihnen, wie | `pgsql` (`postgresql` wird akzeptiert) | `pgsql` (auch `postgresql`, `postgres`) |
| 3. MongoDB | ja; der Konfigurationsschritt kann eine bis drei Minuten dauern, erhöhen Sie also `request_terminate_timeout` von PHP-FPM oder verwenden Sie die Konsole | `mongodb` | `mongodb` (auch `mongo`) |
| 4. MariaDB | ja, als „MariaDB / MySQL Improved“; prüft, ob die Datenbank UTF-8 ist | `mysqli` (`mysql` wird akzeptiert) | `mariadb` (dasselbe wie `mysql`) |
| 5. Oracle | ja, wenn `oci8` geladen und `extension/ezoracle` vorhanden ist; aktiviert die Erweiterung für die neue Site | `oci8` (`oracle` wird akzeptiert); `Database` ist der Connect-String | `oracle` (auch `oci8`, `ezoracle`); `--db-name` ist der Dienstname, Standard `FREEPDB1` |
| 6. MySQL | ja, als „MariaDB / MySQL Improved“ | `mysqli` (`mysql` wird akzeptiert) | `mysql` (auch `mysqli`) |
| 7. SQL Server, Azure SQL | ja, wenn `sqlsrv` oder `pdo_sqlsrv` geladen ist; trägt Port 1433 und den Benutzer `sa` vor | `sqlserver` (`mssql`, `sqlsrv` werden akzeptiert), mit `Encrypt` und `TrustServerCertificate` | `sqlserver` (auch `mssql`, `sqlsrv`); `--db-encrypt`, `--db-trust-server-certificate`; die Datenbank muss existieren |
| CockroachDB, YugabyteDB, Neon, Supabase, Aurora | ja, nach PostgreSQL aufgeführt, wenn `pgsql` geladen ist; trägt Port 26257 (CockroachDB) oder 5433 und den Benutzer `yugabyte` (YugabyteDB) vor | `cockroachdb`, `yugabytedb`, `neon`, `supabase`, `aurorapostgresql`, mit `SSLMode`, `SSLRootCert`, `Pooler`, `Endpoint` | dieselben Namen; `--db-sslmode`, `--db-sslrootcert`, `--db-pooler`, `--db-endpoint` |
| TiDB, Vitess / PlanetScale, SingleStore, Xpand, Aurora MySQL | ja, nach MySQL aufgeführt, wenn `mysqli` geladen ist; TiDB trägt Port 4000 vor | `tidb`, `vitess` (`planetscale`), `singlestore` (`memsql`), `xpand`, `aurora` (`aurora-mysql`, `auroramysql`), mit `SSL` und `SSLCA` | dieselben Namen; `--db-ssl=enabled` oder `verify`, `--db-ssl-ca`; auf Vitess muss der Keyspace bestehen |
| Firebird | ja, wenn `pdo_firebird` geladen ist | `firebird` (auch `fb`, `pdo_firebird`) | `firebird` (auch `fb`); die Datenbank muss bestehen (`PAGE_SIZE 16384`, UTF8); Standardport 3050, Benutzer `SYSDBA` |
| DuckDB | ja, wenn FFI verwendet werden darf (`ffi.enable=true`) und `libduckdb` gefunden wird; fragt nur nach einem Dateinamen (Standard `exponential.duckdb` in `var/storage/duckdb`) | `duckdb`; `Database` ist die Datei | `duckdb`; `--db-name` ist die Datei (Standard `var/storage/duckdb/exponential.duckdb`) |
| libSQL (sqld), Turso | ja, wenn `curl` geladen ist: libSQL mit einem Modus (ein Server oder der eingebettete Dateimodus in `var/storage/sqlite3`), einer URL, TLS, einer CA-Datei und dem Auth-Token; Turso danach | `libsql` (`sqld` geht auch), `turso`, mit `URL` und `TLS`; `Password` ist das Auth-Token | `libsql`, `turso`; `--db-url`, `--db-tls`; Port 8080 (443 für turso); die Datenbank des Servers wird zuerst geleert |
| IBM Db2, IBM Informix | ja, wenn `pdo_ibm` oder `ibm_db2` geladen ist | `db2` (`ibm_db2` geht auch), `informix` (`ifx`) | `db2` (auch `ibm_db2`, `pdo_ibm`; Port 50000, Benutzer `db2inst1`, Datenbank `EXP`), `informix` (auch `ifx`; der DRDA-Port 9089, Benutzer `informix`) |
| SAP HANA | ja, wenn `odbc` oder `pdo_odbc` geladen und der HANA-ODBC-Treiber aus `[HANASettings] Driver` registriert ist; Port 39041 vorbelegt | `hana` (`saphana` geht auch) | `hana` (auch `saphana`, `hdb`); Port 39041, Benutzer `SYSTEM`, das Schema `EXPONENTIAL` |
| SAP ASE | nein: nie gegen einen Server getestet | `ase` (`sybase` geht auch) | `ase` (auch `sybase`, `sapase`); Port 5000, Benutzer `sa` |
| MonetDB | ja, als Letzte aufgeführt, wann immer PHP einen Socket öffnen darf (keine Extension nötig); Port 50000 und Benutzer `monetdb` vorbelegt | `monetdb` | `monetdb` (auch `monetdbd`); Port 50000, Benutzer `monetdb` |
| Über ODBC: SQL Server, PostgreSQL, MariaDB/MySQL, Db2 | ja, wenn `pdo_odbc` oder `odbc` geladen ist: ein Eintrag je Datenbank, „(ODBC)“ | `odbc` mit `Dialect=sqlserver`, `postgresql`, `mysql` oder `db2` (auch `odbc_sqlserver`, `odbc_pgsql`, `odbc_mysql`, `odbc_db2`); `ODBCDriver`, `DataSourceName`, `ConnectionString` | `odbc` mit `--db-dialect`; `--db-odbc-driver`, `--db-dsn` (PostgreSQL, MySQL), `--db-connection-string` ([Eine Site über ODBC](../funktionen/6.0/odbc-datenbanktreiber.md#eine-site-über-odbc)) |

- Fehlt die Erweiterung `sqlite3`, wählt der Assistent die erste Datenbank, deren Erweiterung geladen ist, und weist
  darauf hin.
- Keiner der Installer legt die Datenbank oder den Benutzer auf einem Datenbankserver an. Legen Sie beides vorher an;
  die Abschnitte unter [Eine Datenbank wählen](#eine-datenbank-wählen) zeigen, wie.
- `exp:install` nimmt das Passwort aus der Umgebungsvariablen `EXP_INSTALL_DB_PASSWORD`, sodass es weder in der
  Shell-History noch in der Prozessliste erscheint.
- **Demo-Installationen.** Dieses Repository hat keinen eigenen Demo-Installer; Demonstrations-Sites werden mit
  denselben Befehlen installiert (`exp:install` oder der Kickstarter), meist auf SQLite.
- **Exponential Platform** (das auf Symfony basierende Schwesterprodukt, nicht der 6.0.x-Kernel) hat einen eigenen
  SQLite-Installer, der `pdo_sqlite` verwendet; siehe
  [SQLite für Exponential Platform](../funktionen/6.0/plattform-sqlite-installation.md).

Die Installer sind in [Kapitel 5, der Setup-Assistent](../installation/05-setup-assistent.md),
[Kapitel 6, der Kickstarter](../installation/06-kickstarter.md) und
[Kapitel 7, die Installation über die Konsole](../installation/07-installation-ueber-die-konsole.md) beschrieben.

### Upgrades mit xne

xne, das Upgrade-Werkzeug, sichert eine Site, aktualisiert sie und kann Dateien und Datenbank exakt zurückrollen. Das
tut es auf **fünf Datenbank-Engines**: SQLite (unter Linux und Windows), PostgreSQL, MariaDB und MySQL (ein Treiber,
auf MariaDB getestet), MongoDB und Oracle. PostgreSQL und MariaDB rollen auch nach einem fehlgeschlagenen Schritt exakt
zurück; MongoDB und Oracle haben je einen vollständigen Probelauf bestanden. xne lehnt jede Datenbank ab, für die es
keine geprüfte Sicherung hat; eine Site auf einer anderen Datenbank wird nach einer eigenen Sicherung mit
`exp:upgrade` aktualisiert ([Backup und Wiederherstellung](#backup-und-wiederherstellung)). Das Vorgehen steht in
[Aktualisieren mit xne](../anleitungen/aktualisieren-mit-xne.md#datenbanken).

Jede Engine liest die Schema-Update-Dateien ihres eigenen Verzeichnisses (`update/database/sqlite/`, `postgresql/`,
`mysql/`; die von Oracle liegen in `ezoracle`; MongoDB braucht keine). **Setup > Upgrade-Prüfung**, „Überprüfe
Datenbankkonsistenz“, vergleicht das Schema mit dem Release auf MySQL und MariaDB, PostgreSQL, SQLite und MongoDB.

### Eine Site auf eine andere Datenbank umziehen

Die Inhalte bleiben dieselben, wenn eine Site ihre Datenbank wechselt; nur der Ort, an dem sie gespeichert sind,
ändert sich. Planen Sie ein Wartungsfenster ein: Zwischen dem Dump und der Umstellung darf nichts veröffentlicht
werden.

- **Zwischen SQL-Engines** (SQLite, PostgreSQL, MariaDB, MySQL und Oracle mit `ezoracle`): mit
  `bin/php/ezsqldumpschema.php --format=generic --output-array --output-types=all` in eine `.dba`-Datei exportieren und
  mit `bin/php/ezsqlinsertschema.php --insert-types=all` laden, wobei Sie die Engine mit `--type` wählen (`mysql`,
  `postgresql`, `sqlite3`, `oracle`). Richten Sie dann `DatabaseImplementation` und die Verbindungsschlüssel auf die
  neue Engine aus, leeren Sie alle Caches und starten Sie die Worker neu.
- **Nach Oracle**: die eigenen Befehle der Erweiterung, `ext:ezoracle:mysql2oracle-schema` und
  `ext:ezoracle:mysql2oracle-data`.
- **Nach MongoDB**: die Skripte in `bin/mongodb/` (`export_mysql.sh`, `mysql2ndjson.py`, `import_all.sh`,
  `validate_ndjson.sh`) und Abschnitt 18 der Portierungsreferenz.
- **Vor dem Wiederfreigeben prüfen**: Vergleichen Sie die Zeilenzahlen von `ezcontentobject`, `ezcontentobject_tree`
  und `ezcontentobject_attribute` auf beiden Seiten; korrigieren Sie auf PostgreSQL die Sequenzen; melden Sie sich an
  und veröffentlichen Sie ein Testobjekt.
- **Spätere Upgrades** verwenden die Update-Dateien der Engine, auf der die Site jetzt läuft, nicht die der Engine, auf
  der sie installiert wurde.

Die Schritt-für-Schritt-Fassung ist
[9.9 Eine bestehende Site auf eine andere Engine umstellen](../installation/09-datenbanken.md#99-eine-bestehende-site-auf-eine-andere-engine-umstellen);
warum und wann Sie umziehen und auf welche Engine: [Weg von einer alten Datenbank](weg-von-einer-alten-datenbank.md).

## Clustering und Skalierung

### DFS-Cluster-Backends und Lesereplikate

Mehrere Webserver teilen sich eine Site über einen DFS-Cluster: die Dateien liegen auf einem gemeinsamen Dateisystem,
ihre Metadaten in einer Datenbank. `exp:cluster:enable` richtet ihn in der eigenen Datenbank der Site ein. Der Kernel
hat für jede dieser Datenbanken ein DFS-Metadaten-Backend:

| Datenbank | DFS-Metadaten-Backend | Lesereplikate |
|---|---|---|
| MySQL und MariaDB (gemessen auch auf TiDB, Vitess und SingleStore) | das MySQLi-Backend, der Standard | `UseSlaveServer` |
| PostgreSQL (gemessen auch auf CockroachDB und YugabyteDB) | `expDFSFileHandlerPostgresqlBackend` (PostgreSQL 13 und neuer) | `UseSlaveServer` |
| MongoDB | `expDFSFileHandlerMongoDBBackend` (MongoDB 5.0 und neuer, ein Server oder ein Replica Set) | das Replica Set |
| Oracle | `expDFSFileHandlerOracleBackend` (Oracle 12.1 und neuer) | `UseSlaveServer` |
| Microsoft SQL Server, Azure SQL | `expDFSFileHandlerSQLServerBackend` (SQL Server 2017 und neuer) | Always On, `ApplicationIntent=ReadOnly` |
| SQLite 3 | `expDFSFileHandlerSQLiteBackend`, für eine Maschine | LiteFS: ein Primary schreibt, Lesereplikate auf den anderen Knoten |

Eine Site auf Firebird, DuckDB, IBM Db2, IBM Informix, SAP HANA oder MonetDB läuft auf einem Webserver; eine Site auf
libSQL können sich mehrere Webserver teilen, mit den DFS-Metadaten in einer anderen Datenbank. Die Einzelheiten stehen
im Abschnitt jeder Datenbank, das Gesamtbild in [Clustering in Exponential 6.0](../funktionen/6.0/clustering-ueberblick.md).

### Performance und Skalierung

- **Die meisten Anfragen erreichen die Datenbank nie.** Der Response-Cache von Velocity (anonyme Besucher), der
  View-Cache für Inhalte und der Template-Block-Cache antworten zuerst; darunter beantwortet der optionale
  SQL-Abfrage-Cache (`settings/querycache.ini`, standardmäßig `Mode=off`) wiederholte `SELECT`-Anweisungen auf jeder
  Engine außer MongoDB. Messen Sie mit `php bin/php/console exp:benchmark`.
- **SQLite** skaliert Lesezugriffe mit der Anzahl der Prozesse, mit LiteFS auch mit der Anzahl der Knoten;
  Schreibzugriffe kommen auf einem Primary in die Warteschlange. Rechnen Sie mit bis zu 64 MB Seiten-Cache je Prozess,
  der die Datenbank geöffnet hat (`SQLitePragmas[]=cache_size=-16384` senkt das auf 16 MB).
- **PostgreSQL, MariaDB, MySQL** skalieren Schreibzugriffe mit Sperren auf Zeilenebene.
  `UsePersistentConnection=enabled` hält eine Verbindung je PHP-Prozess; unter den persistenten Workern von Velocity
  behält jeder Worker seine Verbindung ohnehin. MySQL, MariaDB, PostgreSQL und Oracle können Lesezugriffe an Replikate
  schicken (`UseSlaveServer`).
- **MongoDB**: Die Performance hängt von der Anzahl der Anweisungen pro Seite ab; legen Sie die Indizes aus
  `bin/mongodb/create_indexes.js` an, ohne die Abfragen auf Teilbäume und Suchen nach URL-Aliasen ganze Collections
  durchlaufen.
- **Oracle**: Eine neue dedizierte Sitzung kostet einige zehn Millisekunden; verwenden Sie `Persistent=enabled` und
  DRCP (`ezoracle.ini [ConnectionSettings]`) sowie die `Prefetch`-Einstellungen von `[PerformanceSettings]`.
- **Langsame Anweisungen**: `[DatabaseSettings] SlowQueriesOutput=<milliseconds>` mit `SQLOutput=enabled` listet auf
  jeder Engine die langsameren Anweisungen in der Debug-Ausgabe auf; auf MySQL und MariaDB ergänzt
  `QueryAnalysisOutput=enabled` ein `EXPLAIN`; Oracle protokolliert langsame Anweisungen in `var/log/oracle-slow.log`,
  wenn `[LogSettings] SlowQueryThreshold` gesetzt ist.

Die Vergleichstabelle in [9.7](../installation/09-datenbanken.md#97-vergleich) stellt Nebenläufigkeit, Replikate und
persistente Verbindungen nebeneinander.

## Backup und Wiederherstellung

Ein vollständiges Backup umfasst die Datenbank **und** die Dateien: `var/storage` (Uploads und Bildvarianten),
`settings/override` und `settings/siteaccess`. Das vollständige Verfahren steht in
[Kapitel 10, Backups und Wiederherstellung](../installation/10-nach-der-installation.md#109-sicherung-und-wiederherstellung).

> [!IMPORTANT]
> Eine Wiederherstellung ersetzt die Daten der Site. Schalten Sie zuerst den Wartungsmodus ein
> (`php bin/php/maintenance.php on --allow-root-user`) und leeren Sie danach jeden Cache
> (`php bin/php/ezcache.php --clear-all --allow-root-user` und, mit Velocity, `php bin/php/console exp:velocity cache clear --apply --allow-root-user`).

| Datenbank | Backup | Wiederherstellung |
|---|---|---|
| 1. SQLite 3 | `sqlite3 var/storage/sqlite3/exponential.db ".backup '/backup/exponential.db'"` (online, konsistent) oder `"VACUUM INTO '/backup/exponential.db'"`; prüfen mit `PRAGMA integrity_check` | `sqlite3 var/storage/sqlite3/exponential.db ".restore '/backup/exponential.db'"`; kopieren Sie nie eine Datenbankdatei, die in Gebrauch ist |
| 2. PostgreSQL | `pg_dump -U exponential -Fc exponential > exponential.dump` | `pg_restore -U exponential -d exponential --clean exponential.dump` |
| 3. MongoDB | `mongodump --uri="mongodb://exponential@localhost:27017/exponential" --out=/backup/exponential` | `mongorestore --uri="mongodb://exponential@localhost:27017/exponential" --drop /backup/exponential` |
| 4. MariaDB | `mariadb-dump --single-transaction -u exponential -p exponential > exponential.sql` | `mariadb -u exponential -p exponential < exponential.sql` |
| 5. Oracle | `php bin/php/console ext:ezoracle:datapump` (siehe dessen `--help`) oder Oracles `expdp` | Oracles `impdp` |
| 6. MySQL | `mysqldump --single-transaction -u exponential -p exponential > exponential.sql` | `mysql -u exponential -p exponential < exponential.sql` |
| 7. SQL Server, Azure SQL | `BACKUP DATABASE [site] TO DISK = '/backup/site.bak'` oder die automatischen Sicherungen des Dienstes | `RESTORE DATABASE` |
| Firebird | `gbak -b -user SYSDBA exponential /backup/exponential.fbk` | `gbak -c` in eine neue Datenbank |
| DuckDB | die Datei kopieren, solange kein Prozess schreibt, oder `EXPORT DATABASE '/backup/site'` im Programm `duckdb` | die Kopie oder `IMPORT DATABASE` |
| libSQL (sqld), Turso | eine Kopie des Datenverzeichnisses von sqld, während er angehalten ist; die Point-in-Time-Wiederherstellung von Turso | die Kopie; die Wiederherstellung von Turso |
| YugabyteDB | `ysql_dump` (nicht `pg_dump` aus PostgreSQL 17, dessen Dump YugabyteDB 2.25 ablehnte) | `ysqlsh` |
| TiDB, Vitess, SingleStore, CockroachDB, die Cloud-Dienste | die eigene Sicherung der Datenbank oder des Dienstes | dieselbe |

Die Sicherheitskopie, die `exp:upgrade` vor dem Schreiben anlegt (`exp:upgrade:backup`), hat einen eingebauten Dump nur
für SQLite, MySQL/MariaDB, PostgreSQL und MongoDB; auf Oracle, SQL Server, Firebird, DuckDB und libSQL meldet sie „no
built-in dump“, und die Aktualisierung läuft nach Ihrer eigenen Sicherung mit `--no-backup`
([Eine Datenbank wählen](datenbank-waehlen.md#sicherungen-und-sicherungspunkte-vor-aktualisierungen)).

`--single-transaction` erzeugt einen konsistenten Dump von InnoDB-Tabellen, ohne sie zu sperren. Befehle, die ein
Passwort auf der Kommandozeile erhalten, zeigen es anderen Benutzern des Rechners; verwenden Sie lieber die
Passwortabfragen der Werkzeuge oder Optionsdateien.

## Tests und Qualität

Jede Datenbank mit Treiber in einer Matrix, das Ergebnis, wenn dieselbe Website auf drei Engines installiert und jede
Seite verglichen wird, und was die Continuous Integration je Datenbank bei jedem Push ausführt.

### Unterstützungsmatrix

Versionen, PHP-Erweiterung, Installer, Clustering, CI und Stand jeder Datenbank mit einem Treiber, je eine Zeile.

| Engine | Versionen | PHP-Erweiterung | Installer | Cluster (DFS-Metadaten) | Bei jedem Push in der CI getestet | Stand |
|---|---|---|---|---|---|---|
| SQLite 3 | 3.33 und neuer | `sqlite3` | Setup-Assistent (Standard), Kickstarter, `exp:install` (Standard) | nur ein Rechner (`expDFSFileHandlerSQLiteBackend`) | Treibertests auf PHP 8.1 bis 8.5; das DFS-Backend | unterstützt, der Standard; mehrere Knoten mit LiteFS ([ein Schreiber, Lesereplikate](../funktionen/6.0/sqlite-datenbank.md#mehrere-server-litefs-und-litestream)) |
| PostgreSQL | 13 bis 19 | `pgsql` | Setup-Assistent, Kickstarter, `exp:install` | beliebig viele Server (`expDFSFileHandlerPostgresqlBackend`), Lesereplikate | 13, 15, 18 und 19 für die Site, 13 bis 19 für das DFS-Backend | unterstützt, der empfohlene Server |
| MongoDB | 6.0 und neuer, PHP 8.2 und neuer | `mongodb` und die Bibliothek `mongodb/mongodb` | Setup-Assistent, Kickstarter, `exp:install` | beliebig viele Server, ein Server oder ein Replica Set (`expDFSFileHandlerMongoDBBackend`, 5.0 und neuer) | Adaptertests; MongoDB 7 und 8.0 in den Datenbank- und DFS-Jobs | unterstützt |
| MariaDB | Versionen, die Ihr Anbieter noch pflegt | `mysqli` | Setup-Assistent, Kickstarter, `exp:install` | beliebig viele Server (MySQLi-Backend), Lesereplikate | eine ganze Site über ODBC auf 11.4; die Jobs für MySQL 8.0 (derselbe Treiber); 11.8 im Test des Container-Images (nächtlich) | unterstützt |
| Oracle | 19c und neuer | `oci8` | Setup-Assistent, Kickstarter, `exp:install` (Treiber aus `ezoracle`) | beliebig viele Server (`expDFSFileHandlerOracleBackend`, 12.1 und neuer), Lesereplikate | das DFS-Backend auf Oracle Free 23 | unterstützt |
| MySQL | Versionen, die Ihr Anbieter noch pflegt | `mysqli` | Setup-Assistent, Kickstarter, `exp:install` | beliebig viele Server (das Standard-Backend), Lesereplikate | MySQL 8.0 | unterstützt |
| Microsoft SQL Server, Azure SQL | 2017, 2019, 2022, 2025; Azure SQL Database und Managed Instance | `sqlsrv`, `pdo_sqlsrv`, `pdo_odbc` oder `pdo_dblib` | Setup-Assistent (mit `sqlsrv` oder `pdo_sqlsrv`), Kickstarter, `exp:install` | beliebig viele Server (`expDFSFileHandlerSQLServerBackend`), Lesereplikate mit Always On | 2017, 2019, 2022 und 2025 auf PHP 8.1 bis 8.5 über drei PHP-Schichten; LocalDB unter Windows | unterstützt (neu in 6.0.15) |
| TiDB, Vitess / PlanetScale, SingleStore | TiDB 6.5+, Vitess (ein ungesplitteter Keyspace), SingleStore 8.5+ | `mysqli` | Setup-Assistent (mit `mysqli`), Kickstarter, `exp:install` | beliebig viele Server (das MySQLi-Backend) | TiDB 8.5, Vitess und SingleStore in Containern (Job `mysqlwire`) | unterstützt (neu in 6.0.15): [das MySQL-Protokoll](#datenbanken-die-das-mysql-protokoll-sprechen) |
| MariaDB Xpand, Amazon Aurora MySQL | Xpand 6, Aurora MySQL 3 | `mysqli` | Setup-Assistent (mit `mysqli`), Kickstarter, `exp:install` | das MySQLi-Backend | nein (kein Image; ein verwalteter Dienst) | Treiber und Profile, nicht gemessen |
| DuckDB | 1.5 und 2.0 (1.5.6 und 2.0.1 getestet) | `ffi` mit DuckDBs C-Bibliothek `libduckdb` | Setup-Assistent (mit `ffi` und `ffi.enable=true`), Kickstarter, `exp:install` | keiner: es schreibt immer nur ein Prozess | Treiber- und Live-Tests auf DuckDB 1.5.6 und 2.0.1 und eine ganz installierte Site | unterstützt für kleine Sites, die vor allem gelesen werden (neu in 6.0.15); [was geht und was nicht](../funktionen/6.0/duckdb-datenbanktreiber.md#was-geht-und-was-nicht) |
| libSQL (sqld), Turso | sqld 0.22 und neuer (0.24.33 getestet, SQLite 3.47); Turso | `curl` (oder `allow_url_fopen`); kein `sqlite3` nötig | Setup-Assistent (mit `curl`; Server- oder lokaler Dateimodus), Kickstarter, `exp:install` (`libsql`, `turso`) | die Datenbank: beliebig viele Webserver teilen sie; kein DFS-Backend darauf | Treibertests ohne Server, Live-Tests gegen sqld 0.24.33 und eine ganze Site installiert (Job `libsql`) | ganze Site-Datenbank (neu in 6.0.15); Turso **ungetestet**; [was funktioniert und was nicht](../funktionen/6.0/libsql-datenbanktreiber.md#was-funktioniert-und-was-nicht) |
| MonetDB | Dec2023 und später (Dec2023-SP4 und Dec2025-SP5 getestet) | keine: MAPI in reinem PHP | Setup-Assistent (als Letzte aufgeführt, wann immer PHP einen Socket öffnen darf), Kickstarter, `exp:install` (`monetdb`) | keiner: kein DFS-Backend; immer nur ein Schreiber | Treiber- und Live-Tests auf Dec2023-SP4 und Dec2025-SP5 und eine ganz installierte Site (Job `columnar`) | vollständige Site-Datenbank (neu in 6.0.15); [was geht und was nicht](../funktionen/6.0/spaltenorientierte-datenbanken.md#was-geht-und-was-nicht) |
| ClickHouse | 24.8 und später (24.8 und 25.8 getestet) | keine: HTTP über `curl` oder PHPs HTTP-Stream | keiner: keine Site-Datenbank | keiner | Treiber- und Live-Tests auf 24.8 und 25.8 (Job `columnar`) | Datentabellen-Verbindung und Importquelle (neu in 6.0.15); [warum keine Site](../funktionen/6.0/spaltenorientierte-datenbanken.md#warum-keine-site-datenbank) |
| CockroachDB (PostgreSQL-Protokoll) | 23.2 und neuer | `pgsql` | Setup-Assistent, Kickstarter, `exp:install` (`cockroachdb`) | beliebig viele Server (`expDFSFileHandlerPostgresqlBackend`, in der Datenbank der Site; gemessen) | die Live-Suite `pgwire-live` auf CockroachDB 25.2, PHP 8.1 und 8.5 | vollständige Site-Datenbank (neu in 6.0.15) |
| YugabyteDB (PostgreSQL-Protokoll) | 2.20 und neuer | `pgsql` | Setup-Assistent, Kickstarter, `exp:install` (`yugabytedb`) | beliebig viele Server (`expDFSFileHandlerPostgresqlBackend`, in der Datenbank der Site; gemessen, kein Lock-Timeout) | die Live-Suite `pgwire-live` auf YugabyteDB 2.25, PHP 8.1 und 8.5 | vollständige Site-Datenbank (neu in 6.0.15) |
| Google Cloud Spanner, PostgreSQL-Dialekt (PGAdapter) | der Spanner-Emulator, PGAdapter | `pgsql` | keiner: keine Site-Datenbank | keins | die Live-Suite `pgwire-live` auf dem Emulator hinter PGAdapter | Datentabellen-Verbindung und Import (neu in 6.0.15) |
| Neon, Supabase, Amazon Aurora PostgreSQL | das PostgreSQL der Dienste (13 und neuer) | `pgsql` | Setup-Assistent, Kickstarter, `exp:install` (`neon`, `supabase`, `aurorapostgresql`) | das PostgreSQL-Backend (`expDFSFileHandlerPostgresqlBackend`), **ungetestet** | nur Profile und Unit-Tests; **nicht live getestet** | vollständige Site-Datenbank wie PostgreSQL, **ungetestet**; Profile neu in 6.0.15 |
| Firebird | 4.0 und 5.0 | `pdo_firebird` ab PHP 8.4 | Setup-Assistent (mit `pdo_firebird`), Kickstarter, `exp:install` (`firebird`) | noch keins: ein Webserver | 4.0 und 5.0 auf PHP 8.4 und 8.5 (Job `firebird`) | vollständige Site-Datenbank (neu in 6.0.15): [Firebird-Treiber](../funktionen/6.0/firebird-datenbanktreiber.md) |
| Jede Datenbank über ODBC | der ODBC-Treiber der Datenbank; gemessen auf SQL Server 2022, PostgreSQL 17, MariaDB 11.4, SQLite 3.45 | `pdo_odbc` oder `odbc` | Einrichtungsassistent, Kickstarter, `exp:install` (`--db=odbc --db-dialect=sqlserver`, `postgresql`, `mysql` oder `db2`) | das des Dialekts: SQL Server und PostgreSQL über PDO_ODBC, MariaDB/MySQL über `mysqli` | Live-Tests auf vier Datenbanken und beiden Schichten, ganze Sites auf SQL Server, MariaDB und PostgreSQL installiert (Job `odbc`); LocalDB unter Windows | volle Site-Datenbank auf SQL Server, PostgreSQL, MariaDB/MySQL und Db2, Datentabellen-Verbindungen und Importe (neu in 6.0.15): [Eine Site über ODBC](../funktionen/6.0/odbc-datenbanktreiber.md#eine-site-über-odbc) |
| MS Access (`.accdb`, `.mdb`) | Access 97 (JET3) bis ACE | Windows: `odbc`, `pdo_odbc` mit der Access Database Engine x64; Linux: die Programme von MDBTools | keiner: `exp:access:import` | keins | der Import unter Linux; Treiber und Import unter Windows (Job `msaccess-windows`) | Import und unter Windows ein kleiner Treiber für Datentabellen (neu in 6.0.15): [MS Access](../funktionen/6.0/ms-access-unterstuetzung.md) |
| IBM Db2 | 11.5 und 12.1 (11.5.9 und 12.1.6 getestet) | `pdo_ibm` oder `ibm_db2` mit IBMs Data Server Driver | Setup-Assistent, Kickstarter, `exp:install` (`db2`) | noch keiner: ein Webserver | Treiber- und Live-Tests auf Db2 12.1 und 11.5, auf beiden PHP-Schichten, und eine ganz installierte Site | vollständige Site-Datenbank (neu in 6.0.15); [was geht und was nicht](../funktionen/6.0/db2-datenbanktreiber.md#was-geht-und-was-nicht) |
| IBM Informix | 14.10 und 15 (14.10.FC9W1 und 15.0.1 getestet) | `ibm_db2` mit IBMs Data Server Driver, über den DRDA-Listener | Setup-Assistent, Kickstarter, `exp:install` (`informix`) | noch keiner: ein Webserver | Treiber- und Live-Tests auf Informix 15 und 14.10; eine ganze Site außerhalb der CI auf 15 installiert | vollständige Site-Datenbank (neu in 6.0.15); [was geht und was nicht](../funktionen/6.0/informix-datenbanktreiber.md#was-geht-und-was-nicht) |
| SAP HANA | 2.0 ab SPS 05, HANA Cloud (HANA, express edition 2.00.088 getestet) | `odbc` oder `pdo_odbc` mit SAPs HANA-ODBC-Treiber (`HDBODBC`) | Setup-Assistent (wenn der HANA-ODBC-Treiber registriert ist), Kickstarter, `exp:install` (`hana`) | noch keiner: ein Webserver | Treiber-, Live- und Kernel-Schema-Tests auf HANA, express edition, beide ODBC-Schichten (Job `hana`) | ganze Site-Datenbank (neu in 6.0.15); [was geht und was nicht](../funktionen/6.0/hana-datenbanktreiber.md#was-geht-und-was-nicht) |
| SAP ASE (Sybase) | geschrieben für 15.7 und 16.0 | `pdo_dblib` (FreeTDS) oder `pdo_odbc` | Kickstarter, `exp:install` (`ase`); vom Setup-Assistenten nicht angeboten | keiner | nur Tests ohne Datenbank (Testsuite `ase`): kein ASE-Server war verfügbar | ein Treiber, **nicht gegen einen Server getestet** (neu in 6.0.15); [SAP-ASE-Treiber](../funktionen/6.0/ase-datenbanktreiber.md) |
| Apache Cassandra, ScyllaDB (CQL) | Cassandra 4.0 bis 5.0, ScyllaDB ab 2025.1 (5.0.9 und 2025.1.17 getestet) | PHP 8.1 und die Bibliothek `mroosz/php-cassandra` | keiner: keine Site-Datenbank | keins | die Live-Suite `cassandra-live` auf Cassandra 5.0 und ScyllaDB 2025.1, PHP 8.1 und 8.5 | Datentabellen-Verbindung und Import (neu in 6.0.15); [warum keine Site](../funktionen/6.0/cassandra-scylladb-treiber.md#warum-keine-site-auf-cassandra-läuft) |
| Couchbase | Server 7.2 und neuer, Community oder Enterprise (7.6.2 und 7.2.4 getestet) | `curl` (die REST-API des Query-Dienstes) | keiner: keine Site-Datenbank | keins | Treiber- und Live-Tests auf Community 7.6.2 und 7.2.4 (Job `couch`) | Datentabellen-Verbindungen und Import (neu in 6.0.15): [Couchbase-Treiber](../funktionen/6.0/couchbase-treiber.md) |
| Apache CouchDB | 3.3 und 3.4 (3.4.3 und 3.3.3 getestet) | `curl` und `sqlite3` | keiner: keine Site-Datenbank | keins | Treiber- und Live-Tests auf 3.4.3 und 3.3.3 (Job `couch`) | Datentabellen-Verbindungen und Import (neu in 6.0.15): [CouchDB-Treiber](../funktionen/6.0/couchdb-treiber.md) |

### Engine-Parität, gemessen

Am 18. und 19. November 2026 wurde das Paket der Demo-Site (`sevenx_multisite`) mit dem Kickstarter aus demselben
Kernel auf SQLite 3 (der Referenz), MongoDB 8.0 und Oracle AI Database 26ai Free installiert, und dieselben Seiten
wurden aus jeder Installation abgerufen und verglichen: Status und Titel der Seite, ihre Überschriften, die
Layout-Blöcke, die Tabellenzeilen, die Links und der sichtbare Text, mit maskierten Datums- und Zeitangaben und
maskierter eigener Adresse der Site.

| | SQLite 3 | MongoDB | Oracle |
|---|---|---|---|
| Installation (Kickstarter, 16 Schritte) | 0 Fehler, 54–128 s | 0 Fehler, 588–916 s | 0 Fehler, 901–1030 s (1502 s, bevor der Suchindex stapelweise geschrieben wurde) |
| Migrationen nach der Installation | 4 angewandt | 4 angewandt (der Lauf hing vorher: siehe unten) | 4 angewandt |
| Verglichene Seiten (151 Frontend, 299 Administration) | Referenz | 405 von 450 identisch | 424 von 450 identisch |
| Dieselben Seiten vor den Korrekturen von 6.0.15 | entfällt | 187 von 380 identisch | 115 von 380 identisch, mit der während des Laufs gebauten Hilfe |
| Inhaltsobjekte, URL-Links, Relationslisten, Layouts | 380, 910, 196, 24 | dieselben | dieselben |
| Anlegen, Veröffentlichen, neue Version, Verschieben mit URL-Alias und Teilbaum, Rollen, Tags, Suche, Entfernen (17 Prüfungen) | 17 bestanden | 17 bestanden | 17 bestanden |
| Cronjob-Teile `global`, `frequent`, `infrequent` | keine Fehler | keine Fehler | keine Fehler |

**Was die verbleibenden Unterschiede sind.** Keiner davon ist eine Funktion, die auf einer Engine funktioniert und auf
einer anderen nicht:

- Listen, die nach einem Wert sortiert sind, den mehrere Einträge teilen (die Showcase-Einträge haben ein
  Veröffentlichungsdatum, die zuletzt geänderten Klassen und Layouts eine Zeit), erscheinen in anderer Reihenfolge:
  Jede Engine gibt Gleichstände in ihrer eigenen Reihenfolge zurück.
- Oracle sortiert NULL wie PostgreSQL in aufsteigender Reihenfolge zuletzt (die Richtlinien einer Rolle, sortiert nach
  Einschränkung).
- Werte der Installation selbst: IDs von Audit-Ereignissen, IDs von Migrationsläufen, der Pfad der Sandbox, ihre
  Crontab, die Reihenfolge der aktiven Erweiterungen (`ezoracle` wird für eine Oracle-Site aktiviert).
- Setup > Systeminformationen zeigt den SQL-Abfrage-Cache nur, wo er greift (nicht auf MongoDB).
- Auf MongoDB übernehmen die deutschen URLs der Site Bold den deutschen Pfad der übergeordneten Ordner, wo die
  SQL-Engines den englischen behalten, und die Suche nach „running“ findet 26 Objekte, wo die SQL-Engines 29 finden.

**Was der Vergleich fand und 6.0.15 behob.** MongoDB: SQL, das der Adapter nicht übersetzen konnte, lieferte nichts
(jetzt beantwortet es das SQL-Fallback); `LIKE` passte nicht auf Text über mehrere Zeilen, sodass der Installer jede
Objekt-Relationsliste unaufgelöst ließ; Objektnamen kamen aus der falschen Übersetzung; Tag-Seiten listeten jeden
Knoten auf; ein verschobener Knoten behielt seinen alten Pfad und verlor seinen URL-Alias; eine Rolle, die zweimal auf
verschiedenen Teilbäumen vergeben war, zählte einmal; nicht aktivierte Benutzer listeten aktivierte Konten auf; die
Sicherheitsaktivität, das Benutzer-Audit, die Kennzahlen der Rollen, die Reihenfolge der Bestellstatus, die URL-Liste
und die Tabellen von SQLI Import. Oracle: Vergleiche mit `''` auf CLOB-Spalten schlugen fehl, die Standard-Layouts der
Administration und 495 URL-Links der Ausgangsdaten erreichten die Datenbank nicht, und der Suchindex wurde Wort für
Wort geschrieben. Beide: `DatabaseAction=remove` ließ die Tabellen und Collections von Erweiterungen mit den Zeilen der
vorherigen Installation stehen, und ein Migrationslauf hing an einer MongoDB-Sicherung (`git_manager`).

Die Skripte, die den Vergleich ausgeführt haben, liegen bei den Entwicklungswerkzeugen des Projekts; sie brauchen nur
den Kickstarter, eine Wegwerf-Datenbank je Engine und den eingebauten Webserver von PHP.

### Testabdeckung (CI)

Was die Continuous Integration des Projekts (`.github/workflows/`) bei jedem Push ausführt, je Datenbank.
„Unit-Tests des Treibers“ bedeutet Tests, die eine echte Datenbankdatei öffnen oder das SQL des Treibers ohne Server
testen; „Datenbanktests“ bedeutet die Tests des Legacy-Toolkits, die gegen einen laufenden Server mit einer
Wegwerf-Datenbank pro Test laufen.

| Datenbank | In der CI | Wie |
|---|---|---|
| 1. SQLite 3 | ja, Unit-Tests des Treibers | der PHPUnit-Job auf PHP 8.1, 8.2, 8.3, 8.4 und 8.5 lädt `sqlite3`; die SQLite-Tests in `tests/tests/lib/ezdb/` prüfen den Treiber, teils auf einer In-Memory- oder temporären Datenbank (Anzahl der Abfragen, das Schema-Spiegelbild von `kernel/sql/sqlite/`), teils durch Lesen seiner Einstellungen (die Wartezeit für Transaktionen) |
| 2. PostgreSQL | ja, Datenbanktests | die Jobs „Database tests (postgresql 13, 15, 18 und 19, PHP 8.3)“ mit einem `postgres:<Version>`-Service, dem PGDG-Client dieser Version und `pgcrypto`, `tests/runtests.php --dsn postgresql://... --db-per-test`; das DFS-Backend auf PostgreSQL 13 bis 19 |
| 3. MongoDB | Unit-Tests des Adapters und die Live-Tests der Migrationen | der PHPUnit-Job lädt `mongodb` und installiert `mongodb/mongodb`; die Suite `mongodb` (Adaptertests ohne Server) läuft; der Job „Database tests (mongodb, PHP 8.3)“ führt die `mongodb-live`-Tests der Migrationen (`--filter '^expMigration'`) gegen einen `mongo:7`-Service aus; der Job des DFS-Backends verwendet MongoDB 8.0; der Rest der Gruppe `mongodb-live` braucht laufende MongoDB- und MySQL-Server und läuft nicht in der CI |
| 4. MariaDB | ja, eine ganze Site | der Job `odbc` installiert eine ganze Site auf `mariadb:11.4` über ODBC (Dialekt `mysql`) und ruft ihre Seiten ab; der nächtliche Test des Container-Images installiert eine Site auf MariaDB 11.8; die eigenen `mysqli`-Suiten laufen auf MySQL 8.0 (derselbe Treiber) |
| 5. Oracle | das DFS-Cluster-Backend | der Job „cluster-oracle“ führt die Tests des Oracle-DFS-Backends gegen Oracle Free 23 mit `oci8` aus; Oracle-spezifische Kernel-Tests werden auf anderen Engines übersprungen |
| 6. MySQL | ja, Datenbanktests | der Job „Database tests (mysql, PHP 8.3)“ mit einem `mysql:8.0`-Service |
| 7. SQL Server | ja, Treiber-, Live- und DFS-Tests | der Job „sqlserver“ mit `mcr.microsoft.com/mssql/server` 2017, 2019, 2022 und 2025 und ODBC Driver 18, auf `sqlsrv`, `pdo_sqlsrv` und `pdo_odbc` und PHP 8.1 bis 8.5; der Job „SQL Server LocalDB smoke“ unter Windows mit PHP 8.4 |
| Firebird | ja, Treiber-, Live- und Kernel-Schema-Tests | der Job „firebird“ mit `firebirdsql/firebird` 5 und 4 als Service-Container und `pdo_firebird`, PHP 8.4 und 8.5 |
| DuckDB | ja, Treiber- und Live-Tests und eine ganze Site | der Job `duckdb` auf DuckDB 2.0.1 (PHP 8.5) und 1.5.6 (PHP 8.3); auf 2.0.1 installiert er eine Site und ruft ihre Startseite und die Anmeldung der Administration ab |
| libSQL | ja, Treiber- und Live-Tests und eine ganze Site | der Job `libsql` mit sqld 0.24.33 als Service-Container (PHP 8.5 und 8.3): die Suiten `libsql` und `libsql-live`; auf PHP 8.5 installiert er eine Site auf dem Server und ruft ihre Startseite und die Anmeldung der Administration ab |
| IBM Db2, IBM Informix | ja, Treiber-, Live- und Kernel-Schema-Tests, eine ganze Site auf Db2 | der Job „db2“ mit Db2 Community Edition 12.1 und 11.5 und Informix Developer Edition 15 und 14.10 als Container, `pdo_ibm` und `ibm_db2`, PHP 8.5 und 8.3 |
| SAP HANA | ja, Treiber-, Live- und Kernel-Schema-Tests | der Job „hana“ mit `saplabs/hanaexpress` und SAPs HANA-ODBC-Treiber aus dem Image, PHP 8.5 auf `odbc` und `pdo_odbc` |
| SAP ASE | nur Tests ohne Server | der Job „hana“ führt die Testsuite `ase` aus; ein ASE-Image gibt es nicht |
| MonetDB, ClickHouse | ja, Treiber- und Live-Tests | die Testsuite `columnar` und der Job „Columnar“, der `columnar-live` gegen MonetDB Dec2025-SP5 mit ClickHouse 25.8 (PHP 8.5) und MonetDB Dec2023-SP4 mit ClickHouse 24.8 (PHP 8.1) ausführt und eine ganze Site auf MonetDB installiert |
| ODBC | ja, Treiber- und Live-Tests | der Job `odbc` unter Linux (SQL Server, PostgreSQL, MariaDB und SQLite, `pdo_odbc` und `odbc`); der Windows-Job „ODBC on Windows“ gegen LocalDB |
| MS Access | Import und Treiber | der Live-Test des Imports unter Linux mit MDBTools; der Job `msaccess-windows` (windows-2022, windows-2025, Access Database Engine 2016 x64, PHP 8.4) für Treiber und Import |
| PostgreSQL-Protokoll | ja, Treiber- und Live-Tests | die Testsuite `pgwire` im PHPUnit-Job; der Job „PostgreSQL wire protocol“ führt `pgwire-live` gegen CockroachDB 25.2, YugabyteDB 2.25 und den Spanner-Emulator hinter PGAdapter aus, PHP 8.1 und 8.5. Neon, Supabase und Aurora: nur Unit-Tests |
| MySQL-Protokoll | ja, Treiber- und Live-Tests | die Testsuite `mysqlwire`; der Job `mysqlwire` führt `mysqlwire-live` gegen TiDB 8.5, Vitess (`vttestserver`) und SingleStore (Dev-Image) in Containern aus. Xpand und Aurora MySQL: nur Tests ohne Server |
| Cassandra und ScyllaDB | ja, Treiber-, Datentabellen- und Importtests | die Testsuite `cassandra` im PHPUnit-Job; der Job „Cassandra and ScyllaDB“ führt `cassandra-live` gegen Cassandra 5.0 und ScyllaDB 2025.1 (mit Anmeldung) aus, PHP 8.1 und 8.5 |
| Couchbase, Apache CouchDB | ja, Treiber-, Datentabellen- und Importtests | der Job `couch` führt die Testsuiten `couch` und `couch-live` gegen Couchbase Server Community 7.6.2 und CouchDB 3.4.3 (PHP 8.5) sowie 7.2.4 und 3.3.3 (PHP 8.1) in Containern aus |

PHP 8.0, die älteste unterstützte Version, und PHP 7.4 (ohne Support nutzbar) prüft der Quality-Workflow mit einer
Syntaxprüfung jeder PHP-Datei und einem Boot-Smoke-Test ohne Datenbank. Die Testsuiten und wie man sie lokal ausführt,
beschreibt [Continuous Integration](../spezifikationen/6.0/kontinuierliche-integration.md).

## Grenzen und geplante Arbeit

### Die Grenzen in Kürze

Was Sie vor der Wahl wissen sollten, zusammengetragen aus den Abschnitten oben:

- **SQLite 3** schreibt eine Transaktion zur selben Zeit, in der Warteschlange, auf einem Host oder auf dem
  LiteFS-Primary.
- **MongoDB** beantwortet SQL, das es nicht übersetzen kann (Joins, `UNION`, Unterabfragen), mit seinem SQL-Fallback;
  es hat keinen SQL-Abfrage-Cache und keine SQL-Update-Dateien ([Grenzen von MongoDB](#grenzen-von-mongodb)).
- **Oracle** läuft in der CI über sein DFS-Backend; die vollständige Prüfung der Engine-Parität läuft von Hand gegen
  Oracle AI Database 26ai Free.
- **Microsoft SQL Server und Azure SQL** haben noch keine Schema-Update-Dateien, und xne aktualisiert sie, sobald es
  eine geprüfte Sicherung für sie hat.
- **Firebird, IBM Db2, IBM Informix und SAP HANA** bedienen eine Site von einem Webserver aus (noch kein DFS-Backend);
  bei **DuckDB** und **MonetDB** schreibt jeweils ein Schreiber zur selben Zeit.
- Die **11 experimentellen** Datenbanken stehen zum Ausprobieren bereit und werden für den Produktivbetrieb bestätigt,
  sobald ein Live-Test sie ausführt.
- Upgrades mit **xne** decken fünf Engines ab; jede andere Datenbank wird nach einer eigenen Sicherung mit
  `exp:upgrade` aktualisiert.

### Geplante Datenbanken und was jede bräuchte

Zwei Arten von Arbeit sind geplant. Erstens Datenbanken, die ein Protokoll sprechen, für das Exponential schon einen
Treiber hat (die Familien von PostgreSQL, MySQL, SQLite und MongoDB, und alles mit einem ODBC-Treiber): Sie müssen
gemessen werden, nicht neu programmiert, und jede kommt erst in die Tabelle [Auf einen Blick](#auf-einen-blick), wenn
eine Website oder eine Datentabellen-Verbindung hier auf ihr gelaufen ist. Zweitens Datenbanken, die neue
Treiberarbeit brauchen. Die Größen sind Schätzungen (S: Tage, M: ein bis zwei Wochen, L: mehr).

> [!NOTE]
> Nichts auf dieser Liste ist eine Zusage für ein Release.

<!-- exp-db-planned:start -->
| Datenbanken | Art der Arbeit | Realistische Stufe | Weg | Umfang |
|---|---|---|---|---|
| Amazon DocumentDB, Azure Cosmos DB for MongoDB (Request Units und vCore) | gegen die Dienste prüfen | DocumentDB und Cosmos DB (Request Units): Datentabellen erwartet; vCore: ganze Website erwartet | Treiber und Profile auf main; braucht ein AWS- und ein Azure-Konto (kein Emulator: der Cosmos-DB-Emulator mit der MongoDB-API startet nicht mehr) | S |
| Snowflake, Google BigQuery, ein Databricks SQL Warehouse, Teradata, Progress OpenEdge, FileMaker Server und Ingres | gegen die Dienste prüfen | Datentabellen und Import | Dialekte des allgemeinen ODBC-Treibers auf main; braucht Konten oder Lizenzen; Exasol und der Databricks-Dialekt sind gemessen | je S |
| Cloudflare D1 | gegen den Dienst prüfen | höchstens eine kleine Datentabelle | der Treiber ist auf main; eine HTTPS-Anfrage je Anweisung gegen die API-Grenzen von Cloudflare schließt eine Website aus | S |
| Amazon Neptune, Riak KV und die Dienste hinter den Emulatoren (DynamoDB, Firestore, Datastore, Cosmos DB for NoSQL) | gegen die Dienste prüfen | Import (Neptune: Datentabellen und Import) | Leser und Treiber sind auf main und gegen Neo4j und die Emulatoren gemessen; Riaks Image startet unter podman nicht | S |
| Eine Website-Datenbank auf einer Cloud-Dokumentdatenbank (DynamoDB, Firestore, Cosmos DB for NoSQL) | neue Treiberarbeit | ganze Website | ein Dokument-Adapter wie der für MongoDB | L |
| SurrealDB als Website-Datenbank | neue Treiberarbeit | ganze Website, zu prüfen | SurrealQL ist nah genug an SQL für einen Website-Treiber neben dem für Datentabellen | M bis L |
| Redis und Valkey als Hauptspeicher | nicht geplant | nur Cache und Import | Valkey bleibt ein Cache (sevenx_valkey_cache); keine Tabellen, keine Joins | entfällt |
| InterBase, Sybase vor SAP, Apache Derby, H2 und HSQLDB | Profile entworfen, noch nicht auf main | Datentabellen und Import, InterBase vielleicht eine Website | InterBase über den Firebird-Treiber mit einem Profil, Sybase über den SAP-ASE-Treiber (kein Server zum Testen); Derby, H2 und HSQLDB über ODBC, wo die ersten Läufe Arbeit zeigten: H2s PostgreSQL-Server lehnt psqlODBCs `SET extra_float_digits` ab, HyperSQLs scheitert an einem verdoppelten Anführungszeichen, Derby braucht IBMs installierten CLI-Treiber | S bis M |
<!-- exp-db-planned:end -->

## Verwandte Seiten

- [Exponential-Datenbanken](../DATABASES.md): der Überblick über jede Datenbank und die maßgebliche Quelle für ihren Stand.
- [PostgreSQL](../funktionen/6.0/postgresql-datenbank.md), [MariaDB und MySQL](../funktionen/6.0/mariadb-und-mysql-datenbank.md)
  und [Oracle](../funktionen/6.0/oracle-datenbank.md): je eine Seite, wie jede andere Datenbank sie hat.
- [Eine Datenbank wählen](datenbank-waehlen.md): jede Datenbank von 6.0.15 in einer Matrix, mit einer Hilfe je
  Einsatzzweck.
- [Kapitel 9, Datenbanken](../installation/09-datenbanken.md): die Referenz für den Betrieb jeder Engine.
- [Kapitel 2, Anforderungen](../installation/02-voraussetzungen.md#26-datenbanken) und
  [Unterstützte Betriebssysteme](betriebssystemunterstuetzung.md).
- [Weg von einer alten Datenbank](weg-von-einer-alten-datenbank.md), [Exponential unter Windows](exponential-unter-windows.md).
- [Microsoft-SQL-Server-Treiber](../funktionen/6.0/sqlserver-datenbanktreiber.md),
  [Datenbanken mit dem PostgreSQL-Protokoll](../funktionen/6.0/postgresql-wire-datenbanken.md),
  [Datenbanken, die das MySQL-Protokoll sprechen](../funktionen/6.0/mysql-wire-datenbanken.md),
  [Firebird-Treiber](../funktionen/6.0/firebird-datenbanktreiber.md), [DuckDB-Treiber](../funktionen/6.0/duckdb-datenbanktreiber.md),
  [libSQL- und Turso-Treiber](../funktionen/6.0/libsql-datenbanktreiber.md),
  [ODBC-Treiber](../funktionen/6.0/odbc-datenbanktreiber.md), [MS-Access-Unterstützung](../funktionen/6.0/ms-access-unterstuetzung.md),
  [Clustering in Exponential 6.0](../funktionen/6.0/clustering-ueberblick.md).
- [SQLite-Datenbankunterstützung](../funktionen/6.0/sqlite-datenbank.md),
  [SQLite: Transaktionen warten in einer Warteschlange auf die Schreibsperre](../bc/6.0/sqlite-transaktionen.md),
  [Der SQLite3-Datenbanktreiber](../spezifikationen/6.0/sqlite3-datenbanktreiber.md).
- [MongoDB als Datenbank](../funktionen/6.0/mongodb-datenbankunterstuetzung.md) und die
  [Portierungsreferenz zur MongoDB-Unterstützung im Kernel](../bc/6.0/mongodb-kernel-unterstuetzung.md).
- [Die Treiber für SQLite und Oracle](../spezifikationen/6.0/datenbanktreiber-sqlite-oracle.md),
  [Datenbanktreiber und Installer, September 2026](../spezifikationen/6.0/datenbanktreiber-2026-09.md).
- [SQL-Abfrage-Cache](../bc/6.0/sql-abfrage-cache.md), [Installation mit einem Befehl](../funktionen/6.0/installation-mit-einem-befehl.md),
  [Kickstarter](../funktionen/6.0/kickstarter-cli.md), [Systeminformationen](../anleitungen/systeminformationen.md).
- [Freie Dokumentation](freie-dokumentation.md): Diese Seiten dürfen frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
