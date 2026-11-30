# Exponential-Datenbanken

Diese Seite ist der Überblick über jede Datenbank, mit der Exponential 6.0.x arbeitet: welche eine Website tragen,
welche getestet sind und wie, was jede braucht, wie Sie eine wählen und installieren, wie Cluster und Replikate sie
nutzen, welche anderen Produkte ihre Protokolle sprechen, welche Datenbanken nur Datentabellen-Verbindungen und
Importquellen sind, die bekannten Lücken, und wie Sie eine Website sichern, aktualisieren und von einer Datenbank auf
eine andere umziehen. Sie richtet sich an Administratoren, die eine Website betreiben, und an Entwickler, deren Code
auf jeder Datenbank laufen muss.

Jede Aussage hier wurde am Code des Kernels (den Treiberklassen in `lib/ezdb/classes/`, den Aliasen in
`settings/site.ini`, den Installern) und an der Continuous Integration in `.github/workflows/` des Branches main
(6.0.15) am 30. November 2026 geprüft. Was Code oder CI nicht belegen, behauptet diese Seite nicht. Die Einzelheiten
jeder Datenbank stehen unter [Datenbankunterstützung](hilfe/datenbankunterstuetzung.md) und auf der eigenen Seite
jedes Treibers, die die Tabellen unten verlinken.

## Inhalt

1. [Kurz gefasst](#kurz-gefasst)
2. [Was die Statusbegriffe bedeuten](#was-die-statusbegriffe-bedeuten)
3. [Jede Engine auf einen Blick](#jede-engine-auf-einen-blick)
    - [Die sieben unterstützten Datenbanken](#die-sieben-unterstützten-datenbanken)
    - [Weitere Datenbanken für eine Website](#weitere-datenbanken-für-eine-website)
    - [Engines, die keine Website tragen](#engines-die-keine-website-tragen)
4. [Wie Sie wählen](#wie-sie-wählen)
5. [Installieren und einrichten](#installieren-und-einrichten)
    - [Vor der Installation](#vor-der-installation)
    - [SQLite 3](#sqlite-3)
    - [PostgreSQL](#postgresql)
    - [MongoDB](#mongodb)
    - [MariaDB und MySQL](#mariadb-und-mysql)
    - [Oracle](#oracle)
    - [Microsoft SQL Server und Azure SQL](#microsoft-sql-server-und-azure-sql)
    - [Die übrigen Datenbanken für eine Website](#die-übrigen-datenbanken-für-eine-website)
    - [Eine Website über ODBC](#eine-website-über-odbc)
    - [Welche Datenbank eine Website nutzt](#welche-datenbank-eine-website-nutzt)
6. [Einstellungen in site.ini](#einstellungen-in-siteini)
7. [Cluster, DFS und Lesereplikate](#cluster-dfs-und-lesereplikate)
    - [DFS-Metadaten-Backends](#dfs-metadaten-backends)
    - [Lesereplikate](#lesereplikate)
    - [Mehrere Server mit SQLite](#mehrere-server-mit-sqlite)
8. [Datenbanken mit kompatiblem Protokoll](#datenbanken-mit-kompatiblem-protokoll)
    - [Das PostgreSQL-Protokoll](#das-postgresql-protokoll)
    - [Das MySQL-Protokoll](#das-mysql-protokoll)
    - [Das MongoDB-Protokoll](#das-mongodb-protokoll)
    - [SQLite über HTTP](#sqlite-über-http)
9. [Datentabellen-Verbindungen und Importquellen](#datentabellen-verbindungen-und-importquellen)
    - [Verbindungen](#verbindungen)
    - [Importbefehle](#importbefehle)
10. [In der CI getestet](#in-der-ci-getestet)
11. [Grenzen und bekannte Lücken](#grenzen-und-bekannte-lücken)
12. [Sicherungen, Upgrades und der Wechsel zwischen Engines](#sicherungen-upgrades-und-der-wechsel-zwischen-engines)
    - [Sicherungen](#sicherungen)
    - [Upgrades](#upgrades)
    - [Eine Website auf eine andere Engine umziehen](#eine-website-auf-eine-andere-engine-umziehen)
13. [Wie diese Seite aktuell bleibt](#wie-diese-seite-aktuell-bleibt)
14. [Verwandte Seiten](#verwandte-seiten)

## Kurz gefasst

- **SQLite 3 ist die Voreinstellung.** Es braucht keinen Datenbankserver: die ganze Website ist eine Datei unter
  `var/storage/sqlite3/`. Der Setup-Assistent wählt es vor, und `exp:install` nimmt es, wenn kein `--db` angegeben ist.
- **PostgreSQL ist der empfohlene Datenbankserver** (13 bis 19), bei jedem Push in der CI getestet.
- **Die offizielle Reihenfolge** der unterstützten Datenbanken für Exponential 6.0.x: 1. SQLite 3 · 2. PostgreSQL ·
  3. MongoDB · 4. MariaDB · 5. Oracle · 6. MySQL · 7. Microsoft SQL Server und Azure SQL.
- **6.0.15 bringt weitere Datenbanken für eine Website** mit eigenen Kernel-Treibern, jede in der CI gegen einen
  laufenden Server getestet: Firebird, DuckDB, libSQL, IBM Db2, IBM Informix, SAP HANA, MonetDB, einen allgemeinen
  ODBC-Treiber und Produkte, die das Protokoll von MySQL, PostgreSQL oder MongoDB sprechen (TiDB, Vitess,
  SingleStore, CockroachDB, YugabyteDB und weitere).
- **Manche Datenbanken tragen keine Website**, sind aber Datentabellen-Verbindungen oder Importquellen: ClickHouse,
  Cassandra und ScyllaDB, Couchbase, CouchDB, Microsoft Access, die Analysedatenbanken der MySQL- und
  PostgreSQL-Protokolle sowie Key-Value- und Dokumentenspeicher wie Redis und Valkey.
- **Mehrere Webserver** können sich eine Website auf PostgreSQL, MongoDB, MariaDB, MySQL, Oracle, SQL Server und den
  darauf aufbauenden Protokollfamilien teilen, mit einem DFS-Cluster für die Dateien; eine SQLite-Website läuft mit
  LiteFS auf mehreren Knoten.
- **xne**, das Upgrade-Werkzeug, sichert, aktualisiert und rollt Websites auf SQLite, PostgreSQL, MariaDB und MySQL,
  MongoDB und Oracle zurück. Jede andere Datenbank lehnt es ab, bis es für sie eine geprüfte Sicherung hat.

## Was die Statusbegriffe bedeuten

| Status | Bedeutung |
|---|---|
| **Voreinstellung** | Was die Installer wählen, wenn Sie nichts wählen: SQLite 3. |
| **Empfohlen** | Der Datenbankserver, den das Projekt für neue Websites empfiehlt: PostgreSQL. |
| **Unterstützt** | Ein Treiber im Kernel (bei Oracle in der Erweiterung `ezoracle`, die `composer.json` verlangt), ein Weg in den Installern und eine CI, die ihn gegen einen laufenden Server ausführt: Treibertests, Live-Tests, eine ganze installierte Website oder das DFS-Backend. |
| **Experimentell** | Treiber und Installationsweg gibt es, sie bestehen ihre Tests ohne Server, aber die CI führt sie nicht gegen einen laufenden Server aus: ein Cloud-Dienst, der in der CI nicht laufen kann, oder ein Produkt, das nur von Hand gemessen wurde. Zum Ausprobieren, nicht für den Betrieb. |
| **Datentabellen, Import** | Keine Datenbank für eine Website: eine [Datentabellen-Verbindung](funktionen/6.0/datentabellen.md) kann darauf Tabellen anlegen, lesen und schreiben, oder ein Befehl `exp:<name>:import` kopiert ihre Daten in eine Website. |

„Unterstützt“ sagt, was die CI belegt, nicht, was ein Hersteller verspricht. Ein Produkt, das das Protokoll einer
unterstützten Datenbank spricht, ist nur dort unterstützt, wo sein eigener Lauf in der CI stattfindet; sonst ist es
experimentell, auch wenn es voraussichtlich funktioniert.

## Jede Engine auf einen Blick

Die Spalte **CI** nennt die Serverversionen, die die Workflows ausführen (was sie jeweils ausführen, steht unter
[In der CI getestet](#in-der-ci-getestet)). **DFS** sagt, ob die Datenbank die Dateimetadaten eines DFS-Clusters
halten kann, sodass sich mehrere Webserver eine Website teilen.

### Die sieben unterstützten Datenbanken

| Datenbank | Status | `DatabaseImplementation` | PHP-Erweiterung | CI | `exp:install --db=` | DFS |
|---|---|---|---|---|---|---|
| [SQLite 3](funktionen/6.0/sqlite-datenbank.md) | Voreinstellung | `sqlite3` | `sqlite3` | die Bibliothek der CI-Images, PHP 8.1 bis 8.5; eine Website auf Windows Server 2022 und 2025 | `sqlite` (Voreinstellung) | nur eine Maschine |
| [PostgreSQL](funktionen/6.0/postgresql-datenbank.md) | empfohlen | `ezpostgresql` (`pgsql`, `postgresql`) | `pgsql` | 13, 15, 18 und 19 (Datenbanktests); 13 bis 19 (DFS-Backend); 17 (Website über ODBC, Container-Image) | `pgsql` | ja |
| [MongoDB](funktionen/6.0/mongodb-datenbankunterstuetzung.md) | unterstützt | `mongodb` | `mongodb` und die Bibliothek `mongodb/mongodb` | 7 (Migrationstests), 8.0 (DFS-Backend), 5.0 (eine ganze Website, wenn sich der Code des MongoDB-Protokolls ändert) | `mongodb` | ja |
| [MariaDB](funktionen/6.0/mariadb-und-mysql-datenbank.md) | unterstützt | `ezmysqli` (`mysqli`) | `mysqli` | 11.4 (eine ganze Website über ODBC), 11.8 (Container-Image, nächtlich); die eigene `mysqli`-Testreihe läuft auf MySQL 8.0 | `mariadb` | ja |
| [Oracle](funktionen/6.0/oracle-datenbank.md) | unterstützt, über `ezoracle` | `ezoracle` (`oracle`) | `oci8` | Oracle Free 23 (nur das DFS-Backend) | `oracle` | ja |
| [MySQL](funktionen/6.0/mariadb-und-mysql-datenbank.md) | unterstützt | `ezmysqli` (`mysqli`, `mysql`) | `mysqli` | 8.0 (Datenbanktests, DFS-Backend) | `mysql` | ja |
| [Microsoft SQL Server und Azure SQL](funktionen/6.0/sqlserver-datenbanktreiber.md) | unterstützt (neu in 6.0.15) | `sqlserver` (`mssql`, `sqlsrv`) | `sqlsrv`, `pdo_sqlsrv`, `pdo_odbc` oder `pdo_dblib` | 2017, 2019, 2022 und 2025; LocalDB unter Windows. Azure SQL läuft auf demselben Treiber; der Dienst ist nicht in der CI | `sqlserver` | ja |

### Weitere Datenbanken für eine Website

Alle sind neu in 6.0.15. „Ein Webserver“ heißt, dass es noch kein DFS-Backend auf der Datenbank gibt.

| Datenbank | Status | `DatabaseImplementation` | PHP-Erweiterung | CI | `exp:install --db=` | DFS |
|---|---|---|---|---|---|---|
| [Firebird](funktionen/6.0/firebird-datenbanktreiber.md) | unterstützt, ein Webserver | `firebird` (`fb`) | `pdo_firebird` von PHP 8.4 oder neuer | 4 und 5 | `firebird` | nein |
| [DuckDB](funktionen/6.0/duckdb-datenbanktreiber.md) | unterstützt für kleine Websites, die meist gelesen werden | `duckdb` | `ffi` (mit `ffi.enable=true`) und `libduckdb` | 1.5.6 und 2.0.1; eine ganze Website auf 2.0.1 | `duckdb` | nein |
| [libSQL-Server (sqld)](funktionen/6.0/libsql-datenbanktreiber.md) | unterstützt | `libsql` (`sqld`) | `curl` | sqld 0.24.33; eine ganze Website | `libsql` | nein: die DFS-Metadaten liegen in einer anderen Datenbank |
| [IBM Db2](funktionen/6.0/db2-datenbanktreiber.md) | unterstützt, ein Webserver | `db2` (`ibm_db2`) | `pdo_ibm` oder `ibm_db2` | 11.5.9 und 12.1.6; eine ganze Website auf 12.1 | `db2` | nein |
| [IBM Informix](funktionen/6.0/informix-datenbanktreiber.md) | unterstützt, ein Webserver | `informix` (`ifx`) | `ibm_db2` | 14.10 und 15.0.1 | `informix` | nein |
| [SAP HANA](funktionen/6.0/hana-datenbanktreiber.md) | unterstützt, ein Webserver (HANA Cloud ungetestet) | `hana` (`saphana`) | `odbc` oder `pdo_odbc` mit SAPs HANA-ODBC-Treiber | HANA, express edition 2.00 | `hana` | nein |
| [MonetDB](funktionen/6.0/spaltenorientierte-datenbanken.md) | unterstützt, ein Schreiber zugleich | `monetdb` | keine (MAPI in reinem PHP) | Dec2023-SP4 und Dec2025-SP5; eine ganze Website auf Dec2025-SP5 | `monetdb` | nein |
| [ODBC: SQL Server, PostgreSQL, MariaDB und MySQL](funktionen/6.0/odbc-datenbanktreiber.md) | unterstützt | `odbc` mit `[ODBCSettings] Dialect` | `pdo_odbc` oder `odbc` | ganze Websites auf SQL Server 2022, PostgreSQL 17 und MariaDB 11.4; LocalDB unter Windows | `odbc` mit `--db-dialect` | die des Dialekts |
| ODBC: Db2 | experimentell | `odbc`, Dialekt `db2` | `pdo_odbc` oder `odbc` | keine: der eigene Db2-Treiber ist getestet, der Weg über ODBC nicht | `odbc --db-dialect=db2` | nein |
| [MySQL-Protokoll](funktionen/6.0/mysql-wire-datenbanken.md): TiDB, Vitess und PlanetScale, SingleStore | unterstützt | `tidb`, `vitess`, `singlestore` | `mysqli` | TiDB 8.5, Vitess (`vttestserver`), SingleStore (Dev-Image): Live-Tests | dieselben Namen | ja, das MySQL-Backend |
| MySQL-Protokoll: Percona Server, Percona XtraDB Cluster, Dolt, OceanBase | unterstützt | `percona`, `pxc`, `dolt`, `oceanbase` | `mysqli` | Percona 8.4, PXC 8.4, Dolt und OceanBase CE (aktuelle Images): Live-Tests und eine ganze Website, wenn sich der Treiber ändert | dieselben Namen | wie MySQL, nicht getestet |
| [PostgreSQL-Protokoll](funktionen/6.0/postgresql-wire-datenbanken.md): CockroachDB, YugabyteDB | unterstützt | `cockroachdb`, `yugabytedb` | `pgsql` | CockroachDB 25.2, YugabyteDB 2.25: Live-Tests | dieselben Namen | ja, das PostgreSQL-Backend |
| PostgreSQL-Protokoll: AlloyDB Omni, TimescaleDB, Citus | unterstützt | `alloydb`, `timescaledb`, `citus` | `pgsql` | aktuelle Images (TimescaleDB auf PostgreSQL 17): Live-Tests und eine ganze Website, wenn sich der Treiber ändert | dieselben Namen | wie PostgreSQL, nicht getestet |
| [MongoDB-Protokoll](funktionen/6.0/mongodb-wire-datenbanken.md): FerretDB | unterstützt | `ferretdb` | `mongodb` | FerretDB 2 auf PostgreSQL mit DocumentDB: Live-Tests und eine ganze Website, wenn sich der Treiber ändert | `ferretdb` | wie MongoDB, nicht getestet |
| Cloud-Dienste dieser Protokolle: MariaDB Xpand, Amazon Aurora MySQL, Neon, Supabase, Amazon Aurora PostgreSQL, Amazon DocumentDB, Azure Cosmos DB for MongoDB | experimentell | `xpand`, `aurora`, `neon`, `supabase`, `aurorapostgresql`, `documentdb`, `cosmosdb`, `cosmosdbvcore` | die des Protokolls | keine: Profile und Tests ohne Server | dieselben Namen | nicht getestet |
| [Turso](funktionen/6.0/libsql-datenbanktreiber.md) | experimentell | `turso` | `curl` | keine: der libSQL-Treiber über HTTPS | `turso` | nein |
| rqlite | experimentell | `rqlite` | `curl` | nur Tests ohne Server; eine Website wurde von Hand auf 8.43 mit drei Knoten gemessen | `rqlite` | nicht getestet |
| SQLCipher | experimentell | `sqlite3` mit `SQLiteEncryptionKey` | `sqlite3`, gegen SQLCipher gelinkt | keine; von Hand auf 4.6 gemessen | `sqlite` | wie SQLite |
| [SAP ASE (Sybase)](funktionen/6.0/ase-datenbanktreiber.md) | experimentell | `ase` (`sybase`) | `pdo_dblib` oder `pdo_odbc` | nur Tests ohne Server: kein ASE-Server zum Testen | `ase` | nein |

### Engines, die keine Website tragen

Jeder dieser Datenbanken fehlt etwas, das jede Website braucht (Transaktionen über mehrere Anweisungen, Joins,
erzwungene Schlüssel, Sequenzen oder schlichtes SQL), deshalb bieten die Installer sie nicht an. Sie sind neu in
6.0.15.

| Datenbank | Wofür | Treiber oder Befehl | CI |
|---|---|---|---|
| [ClickHouse](funktionen/6.0/spaltenorientierte-datenbanken.md) | Datentabellen, Import | `clickhouse` (HTTP, keine Erweiterung) | 24.8 und 25.8 |
| [Apache Cassandra und ScyllaDB](funktionen/6.0/cassandra-scylladb-treiber.md) | Datentabellen, `exp:cassandra:import` | `cassandra`, `scylladb` (die Bibliothek `mroosz/php-cassandra`) | Cassandra 5.0, ScyllaDB 2025.1 |
| [Couchbase](funktionen/6.0/couchbase-treiber.md) | Datentabellen, `exp:couchbase:import` | `couchbase` (`curl`) | Community 7.2.4 und 7.6.2 |
| [Apache CouchDB](funktionen/6.0/couchdb-treiber.md) | Datentabellen, `exp:couchdb:import` | `couchdb` (`curl` und `sqlite3`) | 3.3.3 und 3.4.3 |
| [Microsoft Access](funktionen/6.0/ms-access-unterstuetzung.md) | `exp:access:import` überall; Datentabellen unter Windows | `msaccess` (Windows, ACE-Treiber); MDBTools unter Linux | der Import unter Linux; Treiber und Import auf Windows Server 2022 und 2025 |
| Google Cloud Spanner, PostgreSQL-Dialekt | Datentabellen, Import | `spanner` (`pgsql`, über PGAdapter) | der Spanner-Emulator hinter PGAdapter |
| StarRocks, Apache Doris, Manticore Search | Datentabellen | `starrocks`, `doris`, `manticore` (`mysqli`) | aktuelle Images (Doris 2.1), wenn sich der Treiber ändert |
| QuestDB, Materialize, RisingWave, CrateDB | Datentabellen | `questdb`, `materialize`, `risingwave`, `cratedb` (`pgsql`) | aktuelle Images, wenn sich der Treiber ändert |
| [Exasol und Databricks](funktionen/6.0/odbc-plattformen.md) | Datentabellen, `exp:odbc:import` | ODBC-Dialekte | Exasol und ein Spark-Thrift-Server für den Databricks-Dialekt, wenn sich der Treiber ändert |
| Snowflake, BigQuery, Teradata, OpenEdge, FileMaker, Ingres | Datentabellen | ODBC-Dialekte | keine: sie brauchen Konten oder Lizenzen (experimentell) |
| Jede andere Datenbank mit ODBC-Treiber | Datentabellen | `odbc` | wie ODBC |
| [Redis, Valkey, RethinkDB, RavenDB, Riak KV](funktionen/6.0/schluessel-wert-importe.md) | nur Import | `exp:redis:import`, `exp:valkey:import`, `exp:rethinkdb:import`, `exp:ravendb:import`, `exp:riak:import` | Redis 6.2 und 7.4, Valkey 7.2 und 8.1, RethinkDB 2.4, RavenDB 6.0 und 6.2, Riak KV 2.2.3 |
| [Neo4j, ArangoDB, SurrealDB, Amazon Neptune](funktionen/6.0/graph-datenbanken.md) | Datentabellen, Import | `neo4j`, `arangodb`, `surrealdb`, `neptune` | keine: Tests ohne Server im PHPUnit-Job; Live-Tests von Hand (experimentell) |
| [DynamoDB, Firestore, Datastore, Cosmos DB for NoSQL](funktionen/6.0/cloud-nosql-import.md) | nur Import | `exp:dynamodb:import`, `exp:firestore:import`, `exp:datastore:import`, `exp:cosmosdb:import` | keine: von Hand gegen die Emulatoren gemessen (experimentell) |
| Cloudflare D1 | höchstens eine kleine Datentabelle | `d1` (`curl`) | keine (experimentell): eine HTTPS-Anfrage je Anweisung gegen Cloudflares API-Grenzen schließt eine Website aus |

Valkey und Redis dienen über die Erweiterung `sevenx_valkey_cache` auch als Cache-Backend; das ist Caching, keine
Datenbank für Inhalte.

## Wie Sie wählen

| Ihre Lage | Wählen Sie |
|---|---|
| Ein Server, eine kleine bis große Redaktionswebsite, kein Datenbankadministrator | **SQLite 3**: nichts zu installieren, eine Sicherung ist eine Datei, Leser skalieren mit den Prozessen, Schreiber stellen sich an. |
| Ein Datenbankserver, mehrere Webserver, Replikation, Wiederherstellung auf einen Zeitpunkt | **PostgreSQL**, der empfohlene Server. |
| Die Organisation betreibt MongoDB (oder Atlas) und will nichts anderes | **MongoDB** über den Adapter; lesen Sie zuerst seine [Grenzen](hilfe/datenbankadministratoren/mongodb-grenzen-und-betrieb.md). |
| Eine bestehende MariaDB- oder MySQL-Plattform, oder Erweiterungen, die für MySQL geschrieben wurden | **MariaDB** (bevorzugt) oder **MySQL**. |
| Die Organisation setzt auf Oracle | **Oracle** 19c oder neuer über `ezoracle`. |
| Die Organisation setzt auf Microsoft | **SQL Server** 2017 oder neuer, oder **Azure SQL**. |
| Eine Cluster-Datenbank, die Schreibzugriffe über viele Knoten verteilt | **CockroachDB**, **YugabyteDB** oder **TiDB** über ihre Protokolltreiber. |
| Firebird, Db2, Informix oder SAP HANA ist die Hausdatenbank | Ihr Treiber, für eine Website auf **einem Webserver**. |
| Eine Demo-, Build- oder Ein-Redakteur-Website in einer Datei | **SQLite**, oder **DuckDB** für eine, die meist gelesen wird. |
| Analyse-, Warehouse- oder NoSQL-Daten neben einer Website | Eine **Datentabellen-Verbindung** oder ein **Import**, keine Datenbank für die Website. |

Im Zweifel beginnen Sie mit SQLite und wechseln zu PostgreSQL, wenn ein zweiter Webserver oder ein Datenbankteam
dazukommt; der Umzug steht unter [Eine Website auf eine andere Engine umziehen](#eine-website-auf-eine-andere-engine-umziehen).
Die Entscheidungshilfe je Anwendungsfall, mit jeder Datenbank von 6.0.15 in einer Matrix, ist
[Eine Datenbank wählen](hilfe/datenbank-waehlen.md).

## Installieren und einrichten

### Vor der Installation

- **Eine PHP-Erweiterung der gewählten Datenbank muss geladen sein**, im PHP, das den Installer ausführt, und im PHP
  des Webservers; beide werden getrennt konfiguriert, prüfen Sie also beide mit `php -m`. Die Prüfung
  `database_extensions` des Setup-Assistenten besteht, wenn eine von `sqlite3`, `mysqli`, `pgsql`, `mongodb`, `oci8`,
  `sqlsrv`, `pdo_sqlsrv`, `pdo_firebird`, `pdo_ibm`, `ibm_db2`, `ffi`, `pdo_odbc`, `odbc` oder `curl` geladen ist
  (`settings/setup.ini`).
- **Die Installer legen weder Datenbank noch Benutzer eines Servers an.** Legen Sie beide vorher an, in UTF-8; die
  Abschnitte unten zeigen wie. SQLite und DuckDB legen ihre Datei selbst an.
- **Drei Installer, dasselbe Ergebnis:** der Setup-Assistent im Browser, der Kickstarter (`kickstart.ini`,
  `[database_choice] Type=`) und die Konsoleninstallation `exp:install`. Alle drei installieren das Kernel-Schema, ein
  Seitenpaket und seine Siteaccesses ([Erste Schritte](GETTING_STARTED.md)).
- **`exp:install` ist ein Probelauf bis `--apply`.** Es nimmt `--db`, `--db-host`, `--db-port`, `--db-name`,
  `--db-user` und `--db-socket`, und das Passwort aus der Umgebungsvariablen `EXP_INSTALL_DB_PASSWORD`, damit es weder
  in der Shell-History noch in der Prozessliste steht. `--db-action=remove` (die Voreinstellung) leert die Datenbank
  zuerst.
- **Committen Sie nie** die Override-Datei, die die Installer schreiben (`settings/override/site.ini.append.php`): sie
  enthält das Passwort.

### SQLite 3

Die Voreinstellung; nichts vorzubereiten.

```bash
php bin/php/console exp:install --apply
```

Die Datei ist `var/storage/sqlite3/exponential.db` (`--db-name` ändert sie). Nötig ist SQLite **3.33** oder neuer.
Jeder Prozess, der die Website nutzt (das PHP des Webservers, die Worker von Velocity, Cronjobs, Konsolenbefehle),
muss das Verzeichnis und seine vier Dateien (die Datenbank, `-wal`, `-shm` und `.writer-lock`) schreiben können: eine
gemeinsame Gruppe, Verzeichnismodus `2775`, umask `0002`. Schreiber warten an der Sperre bis zu
`SQLiteTransactionWait` Sekunden (25 im Web, `SQLiteCLITransactionWait` 300 auf der Kommandozeile). Einzelheiten:
[SQLite-Datenbankunterstützung](funktionen/6.0/sqlite-datenbank.md).

### PostgreSQL

PostgreSQL **13** oder neuer. Machen Sie den Benutzer der Website zum Eigentümer seiner Datenbank:

```bash
sudo -u postgres createuser --pwprompt exponential
sudo -u postgres createdb --owner=exponential --encoding=UTF8 --template=template0 exponential
EXP_INSTALL_DB_PASSWORD='<das Passwort>' php bin/php/console exp:install --apply --db=pgsql \
    --db-host=localhost --db-name=exponential --db-user=exponential
```

Der Installer legt die Erweiterung `pgcrypto` an (ab PostgreSQL 13 vertrauenswürdig); fehlt sie dem Server,
installieren Sie das contrib-Paket Ihrer Distribution. Einzelheiten:
[PostgreSQL](funktionen/6.0/postgresql-datenbank.md).

### MongoDB

MongoDB **6.0** oder neuer, PHP **8.2** oder neuer, die PECL-Erweiterung `mongodb` **1.18** oder neuer und die
Composer-Bibliothek (`composer require mongodb/mongodb`). Legen Sie in der eigenen Datenbank der Website einen Benutzer
mit den Rollen `readWrite` und `dbAdmin` an, dann:

```bash
EXP_INSTALL_DB_PASSWORD='<das Passwort>' php bin/php/console exp:install --apply --db=mongodb \
    --db-name=exponential --db-user=exponential
mongosh "mongodb://exponential@localhost:27017/exponential" --file bin/mongodb/create_indexes.js
```

Die Indizes sind wichtig: ohne sie durchsuchen Unterbaum-Abfragen und URL-Alias-Abfragen ganze Collections. Im
Setup-Assistenten kann der Konfigurationsschritt ein bis drei Minuten dauern; nehmen Sie lieber die Konsole.
Einzelheiten: [MongoDB als Datenbank](funktionen/6.0/mongodb-datenbankunterstuetzung.md).

### MariaDB und MySQL

Ein Treiber, `eZMySQLiDB`, auf `mysqli`. Legen Sie die Datenbank in `utf8mb4` mit InnoDB an:

```sql
CREATE DATABASE exponential CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'exponential'@'localhost' IDENTIFIED BY '<ein starkes Passwort>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, INDEX, ALTER, LOCK TABLES, CREATE TEMPORARY TABLES
   ON exponential.* TO 'exponential'@'localhost';
```

```bash
EXP_INSTALL_DB_PASSWORD='<das Passwort>' php bin/php/console exp:install --apply --db=mariadb \
    --db-name=exponential --db-user=exponential
```

`--db=mariadb` und `--db=mysql` sind derselbe Weg; `--db-socket` nimmt einen Unix-Socket statt Host und Port.
Verwenden Sie eine Version, die Ihr Hersteller noch pflegt. Einzelheiten:
[MariaDB und MySQL](funktionen/6.0/mariadb-und-mysql-datenbank.md).

### Oracle

Oracle Database **19c** oder neuer in `AL32UTF8`, PHPs `oci8`, gegen einen Oracle-Client gebaut (der Instant Client
genügt), und die Erweiterung `ezoracle`, die jede Installation hat, weil `composer.json` sie verlangt; die Installer
aktivieren sie für eine Oracle-Website.

```bash
EXP_INSTALL_DB_PASSWORD='<das Passwort>' php bin/php/console exp:install --apply --db=oracle \
    --db-host=127.0.0.1 --db-port=1521 --db-name=FREEPDB1 --db-user=exponential
```

`--db-name` ist der Servicename; ein vollständiger Connect-String oder ein TNS-Alias (`@alias`) wird so genommen, wie
er ist. `php extension/ezoracle/bin/php/ora-grant.php` gibt die Rechte aus, die ein DBA vergeben muss. Einzelheiten:
[Oracle](funktionen/6.0/oracle-datenbank.md).

### Microsoft SQL Server und Azure SQL

SQL Server **2017** oder neuer, Azure SQL Database oder Azure SQL Managed Instance. Legen Sie die Datenbank vorher mit
einer UTF-8-Sortierung an (zum Beispiel `Latin1_General_100_CI_AS_SC_UTF8`, ab SQL Server 2019) und mit
`READ_COMMITTED_SNAPSHOT`, dann:

```bash
EXP_INSTALL_DB_PASSWORD='<das Passwort>' php bin/php/console exp:install --apply --db=sqlserver \
    --db-host=sql1.example.com --db-name=site --db-user=exponential
```

`--db-encrypt` (voreingestellt `yes`, sonst `no` oder `strict`) und `--db-trust-server-certificate` bestimmen das TLS
der Verbindung. `[SQLServerSettings] Layer=auto` nimmt die erste geladene von `sqlsrv`, `pdo_sqlsrv`, `pdo_odbc` und
`pdo_dblib`; der Setup-Assistent bietet SQL Server an, wenn `sqlsrv` oder `pdo_sqlsrv` geladen ist. Einzelheiten:
[Microsoft-SQL-Server-Treiber](funktionen/6.0/sqlserver-datenbanktreiber.md).

### Die übrigen Datenbanken für eine Website

Jede nimmt `exp:install --apply --db=<name>` mit den Voreinstellungen unten; die Datenbank muss vorhanden sein, wenn
die Tabelle nichts anderes sagt.

| Datenbank | `--db=` | Voreinstellungen und Hinweise |
|---|---|---|
| Firebird 4 oder 5 | `firebird` | Port 3050, Benutzer `SYSDBA`; `pdo_firebird` von PHP 8.4 oder neuer; die Datenbank mit `PAGE_SIZE 16384` und UTF8 angelegt |
| DuckDB 1.5 oder neuer | `duckdb` | `--db-name` ist die Datei (voreingestellt `var/storage/duckdb/exponential.duckdb`), vom Installer angelegt; `ffi.enable=true` im PHP des Webservers |
| libSQL-Server (sqld) 0.22 oder neuer | `libsql` | Port 8080 oder `--db-url`; `--db-tls`; das Passwort ist das Auth-Token des Servers; `--db-mode=file` für den eingebetteten Dateimodus |
| IBM Db2 11.5 oder 12.1 | `db2` | Port 50000, Benutzer `db2inst1`, Datenbank `EXP` |
| IBM Informix 14.10 oder 15 | `informix` | der DRDA-Port 9089, Benutzer `informix` |
| SAP HANA 2.0 SPS 05 oder neuer | `hana` | Port 39041, Benutzer `SYSTEM`, das Schema `EXPONENTIAL`; SAPs HANA-ODBC-Treiber als `HDBODBC` registriert |
| MonetDB Dec2023 oder neuer | `monetdb` | Port 50000, Benutzer `monetdb`; vorher `monetdb create` und `monetdb release` |
| MySQL-Protokoll | `tidb`, `vitess`, `singlestore`, `xpand`, `aurora`, `percona`, `pxc`, `dolt`, `oceanbase` | `--db-ssl=enabled` oder `verify` und `--db-ssl-ca`; TiDB Port 4000, OceanBase 2881; bei Vitess muss der Keyspace vorhanden sein |
| PostgreSQL-Protokoll | `cockroachdb`, `yugabytedb`, `neon`, `supabase`, `aurorapostgresql`, `alloydb`, `timescaledb`, `citus` | `--db-sslmode`, `--db-sslrootcert`, `--db-pooler`, `--db-endpoint` (Neon); CockroachDB Port 26257, YugabyteDB 5433 und Benutzer `yugabyte` |
| MongoDB-Protokoll | `ferretdb`, `documentdb`, `cosmosdb`, `cosmosdbvcore` | Port 27017 (Cosmos DB 10255, vCore 10260) |
| SQLite über HTTP | `turso`, `rqlite`, `d1` | Turso Port 443 und ein Auth-Token als Pflicht; rqlite und D1 haben keine interaktiven Transaktionen |
| SAP ASE 15.7 oder 16.0 | `ase` | Port 5000, Benutzer `sa`; nur Kickstarter und `exp:install`, nicht der Setup-Assistent |

Der Kickstarter nimmt dieselben Datenbanken in `kickstart.ini` (`[database_choice] Type=`). Der Setup-Assistent
bietet jede an, wenn das PHP, das ihn ausführt, sie erreichen kann: ihre Erweiterung ist geladen (bei SAP HANA auch
SAPs ODBC-Treiber registriert, bei MonetDB genügt ein Socket). SAP ASE und Cloudflare D1 bietet er nicht an. Die
vollständige Tabelle der drei Installer ist
[Installer support per path](hilfe/datenbankunterstuetzung.md).

### Eine Website über ODBC

`DatabaseImplementation=odbc` trägt eine Website auf SQL Server, PostgreSQL und MariaDB oder MySQL über deren
ODBC-Treiber, auf `pdo_odbc` (Voreinstellung) oder `odbc`, unter Linux mit unixODBC:

```bash
EXP_INSTALL_DB_PASSWORD='<das Passwort>' php bin/php/console exp:install --apply --db=odbc \
    --db-dialect=postgresql --db-host=localhost --db-name=exponential --db-user=exponential
```

`--db-dialect` ist `sqlserver`, `postgresql`, `mysql` (auch für MariaDB) oder `db2`; `--db-odbc-driver`, `--db-dsn`
(eine Datenquelle aus `odbc.ini`, für PostgreSQL und MySQL) und `--db-connection-string` ergänzen es. SQL Server und
Db2 laufen auf ihren eigenen Treibern mit ODBC als Schicht. Einzelheiten:
[A site over ODBC](funktionen/6.0/odbc-datenbanktreiber.md).

### Welche Datenbank eine Website nutzt

- **Setup > System information**, die Karte Database: Engine und Serverversion, Treiberklasse, Server oder Datei,
  Zeichensatz, Zahl der Tabellen und Größe.
- Auf der Kommandozeile:
  `php bin/php/console exp:ini get site.ini/DatabaseSettings/DatabaseImplementation --allow-root-user`.
- Im Code: `eZDB::instance()->databaseName()` gibt `sqlite`, `postgresql`, `mongo`, `mysql`, `oracle`, `SQLServer`
  und so weiter zurück. Die Treiber des MySQL-Protokolls antworten `mysql`, die des PostgreSQL-Protokolls
  `postgresql` (`databaseVariant()` nennt das Produkt), libSQL und Turso `sqlite`.

## Einstellungen in site.ini

Die Verbindung ist der Block `[DatabaseSettings]` von `settings/site.ini`, überschrieben (nie an Ort und Stelle
geändert) in `settings/override/site.ini.append.php` oder in der `site.ini.append.php` eines Siteaccess. Die
Installer schreiben den Override.

| Schlüssel | Bedeutung |
|---|---|
| `DatabaseImplementation` | Der Treiber, über einen Alias, den `ImplementationAlias[]` einer Klasse zuordnet. `site.ini` selbst sagt `ezmysqli`; die Installer schreiben die Datenbank, die Sie gewählt haben (voreingestellt `sqlite3`). |
| `Server`, `Port`, `Socket` | Wo der Server ist; `Socket` ist ein Unix-Socket von MySQL und MariaDB statt Host und Port. |
| `User`, `Password`, `Database` | Das Konto und die Datenbank (bei SQLite die Datei, bei Oracle der Connect-String). |
| `Charset` | `utf-8`; halten Sie die Datenbank selbst in UTF-8 (`utf8mb4`, `UTF8`, `AL32UTF8`, eine `_UTF8`-Sortierung). |
| `UsePersistentConnection` | Eine Verbindung je PHP-Prozess; unter den dauerhaften Workern von Velocity behält jeder Worker seine Verbindung ohnehin. |
| `UseSlaveServer`, `SlaveServerArray[]` und die zugehörigen Schlüssel | Lesereplikate (PostgreSQL, MySQL und MariaDB, Oracle); siehe [Lesereplikate](#lesereplikate). |
| `ConnectRetries` | Wie oft neu verbunden wird, wenn der erste Versuch scheitert. |
| `SQLOutput`, `SlowQueriesOutput`, `QueryAnalysisOutput` | Anweisungen in der Debug-Ausgabe, nur die langsameren, und `EXPLAIN` auf MySQL und MariaDB. |
| `InListChunkSize`, `InListChunkSizes[]` | Wie viele IDs in eine `IN`-Liste kommen (voreingestellt 1000; bei Oracle nie mehr als 1000). |
| `SQLitePragmas[]`, `SQLiteTransactionWait`, `SQLiteCLITransactionWait`, `SQLiteBusyTimeout`, `SQLiteCLIBusyTimeout`, `SQLiteEncryptionKey`, `SQLiteLockDirectory` | Nur SQLite: PRAGMAs, die Schreibwarteschlange, der Schlüssel von SQLCipher (ein Verweis wie `env:NAME`, nie der Schlüssel selbst) und das Verzeichnis der Sperrdateien (für LiteFS). |
| `MongoSQLFallback`, `MongoSQLFallbackMaxRows` | Nur MongoDB: SQL, das der Adapter nicht übersetzen kann, läuft auf einer SQLite-Kopie der genannten Collections im Speicher (voreingestellt an, bis 200000 Dokumente). |

Treiber mit weiteren Einstellungen haben einen eigenen Block: `[SQLServerSettings]`, `[ODBCSettings]`,
`[DuckDBSettings]`, `[HANASettings]`, `[ASESettings]`, `[MonetDBSettings]`, `[MySQLWireSettings]`,
`[MongoWireSettings]`, und `ezoracle.ini` für Oracle. Leeren Sie nach einer Änderung den INI-Cache und starten Sie
die Worker von Velocity neu:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/console exp:velocity restart --allow-root-user
```

> **Hinweis:** Ein vertippter Wert von `DatabaseImplementation` hält die Anfrage nicht sofort an: der Kernel weicht
> auf eine Null-Datenbank aus und schreibt „Database implementation not supported“ in `var/log/error.log`, und jede
> Inhaltsseite schlägt fehl.

Jeder Alias mit seiner Klasse:
[The settings: DatabaseSettings in site.ini](hilfe/datenbankunterstuetzung.md).

## Cluster, DFS und Lesereplikate

### DFS-Metadaten-Backends

Ein DFS-Cluster lässt mehrere Webserver eine Website ausliefern: die Dateien liegen in einem gemeinsamen Ordner,
ihre Metadaten in einer Datenbank. `exp:cluster:enable` macht eine Website zum Cluster, `exp:cluster:status` zeigt
ihn, `exp:cluster:disable` macht es rückgängig. `exp:cluster:enable --backend=` nimmt `auto` (die eigene Engine der
Website), `mysqli`, `postgresql`, `oracle`, `sqlserver`, `mongodb` oder `sqlite` und lehnt eine Engine ohne Backend
ab. `exp:install --cluster=one-node` erledigt es schon bei der Installation, auf der MySQL-Familie, auf PostgreSQL
und auf ODBC mit dem Dialekt PostgreSQL, SQL Server oder MySQL.

| Datenbank der Website | DFS-Backend | Hinweise |
|---|---|---|
| MariaDB, MySQL und die Datenbanken des MySQL-Protokolls | `eZDFSFileHandlerMySQLiBackend`, Gateway `dfsmysqli` (die Voreinstellung) | MySQL 8.0 in der CI; gemessen auf TiDB, Vitess und SingleStore |
| PostgreSQL und die Datenbanken des PostgreSQL-Protokolls | `expDFSFileHandlerPostgresqlBackend`, Gateway `dfspostgresql` | PostgreSQL 13 bis 19 in der CI; gemessen auf CockroachDB und YugabyteDB. Es ersetzt die veraltete Erweiterung ezpostgresqlcluster, die `composer.json` nicht mehr vorschlägt |
| MongoDB | `expDFSFileHandlerMongoDBBackend`, Gateway `dfsmongodb` | MongoDB 5.0 und neuer, ein einzelner Server oder ein Replica Set; 8.0 in der CI |
| Oracle | `expDFSFileHandlerOracleBackend`, Gateway `dfsoracle` | Oracle 12.1 und neuer, nur mit `oci8`; Oracle Free 23 in der CI |
| SQL Server, Azure SQL | `expDFSFileHandlerSQLServerBackend`, Gateway `dfssqlserver` | SQL Server 2017 und neuer, Azure SQL; in der CI |
| SQLite | `expDFSFileHandlerSQLiteBackend`, Gateway `dfssqlite` | nur eine Maschine: die PHP-Server eines Hosts an einer Freigabe; `pdo_sqlite`, SQLite 3.24 und neuer |
| ODBC | das Backend des Dialekts | SQL Server und PostgreSQL über PDO_ODBC, MariaDB und MySQL über `mysqli` |
| Firebird, DuckDB, libSQL, rqlite, Db2, Informix, SAP HANA, SAP ASE, MonetDB | noch keines: `exp:cluster:enable` lehnt sie ab | die Website läuft auf einem Webserver; eine libSQL-Website können sich mehrere Webserver teilen, mit den DFS-Metadaten in einer anderen Datenbank |

Der Überblick über den Cluster, seine Freigabe, die Gateways und die Regeln für den Webserver ist
[Clustering in Exponential 6.0](funktionen/6.0/clustering-ueberblick.md).

### Lesereplikate

`UseSlaveServer=enabled` mit `SlaveServerArray[]` schickt Lesezugriffe an ein Replikat, auf PostgreSQL, MySQL und
MariaDB sowie Oracle (`ezoracle`). Seit 6.0.15 gilt für alle eine Regel: eine Anweisung geht nur dann an ein
Replikat, wenn sie ein schlichtes `SELECT` einer anonymen `GET`- oder `HEAD`-Anfrage ist, die noch nichts geschrieben
hat, außerhalb einer Transaktion, und nur an ein Replikat, das aktuell ist (`SlaveServerStatusCheck`,
`SlaveServerMaxLag`, `SlaveServerCatchUp`). Cronjobs, Skripte, `POST`-Anfragen und angemeldete Benutzer nutzen immer
den Primärserver, sodass eine Änderung nie veraltet zurückgelesen wird. SQL Server liest aus Always-On-
Verfügbarkeitsgruppen mit `ApplicationIntent=ReadOnly`. Einzelheiten:
[Lesereplikate](bc/6.0/postgresql-lesereplikat.md).

### Mehrere Server mit SQLite

Eine SQLite-Datei können sich mehrere Webserver nicht über ein Netzwerkdateisystem teilen. Eine SQLite-Website kann
stattdessen mit LiteFS auf mehreren Knoten laufen: ein Knoten ist der Primärknoten und der einzige Schreiber, die
anderen halten schreibgeschützte Replikate, und Exponential Velocity leitet jede Anfrage, die schreiben könnte, an
den Primärknoten weiter (`SQLiteLockDirectory` hält die Sperrdateien außerhalb des LiteFS-Mounts). Litestream fügt
eine fortlaufende Kopie für Sicherung und Wiederherstellung auf einen Zeitpunkt hinzu; es ist kein zweiter
Schreiber. Die Dateien brauchen weiter das DFS, mit ihren Metadaten in einer Serverdatenbank:
[Several servers: LiteFS and Litestream](funktionen/6.0/sqlite-datenbank.md).
LiteFS ist nicht in der CI.

## Datenbanken mit kompatiblem Protokoll

Viele Produkte sprechen das Protokoll einer Datenbank, für die Exponential schon einen Treiber hat. Jedes läuft auf
diesem Treiber mit einem **Profil** dessen, was sein Produkt anders macht (Sperren, Wiederholungen, Sequenzen, DDL,
Pooler, TLS), und für den Kernel ist es die Datenbank, deren Protokoll es spricht. Mehr als die PHP-Erweiterung des
Protokolls braucht es nicht.

### Das PostgreSQL-Protokoll

`expPostgreSQLWireDB`, eine Unterklasse des PostgreSQL-Treibers, mit einem Profil je Produkt. Websites: CockroachDB
23.2 oder neuer (`cockroachdb`), YugabyteDB 2.20 oder neuer (`yugabytedb`), AlloyDB Omni (`alloydb`), TimescaleDB
(`timescaledb`), Citus (`citus`, auch Azure Cosmos DB for PostgreSQL) und, ungetestet, Neon (`neon`), Supabase
(`supabase`) und Amazon Aurora PostgreSQL (`aurorapostgresql`). Nur Datentabellen: der PostgreSQL-Dialekt von Google
Cloud Spanner über PGAdapter (`spanner`), QuestDB, Materialize, RisingWave und CrateDB. Auf CockroachDB wird
`LOCK TABLE` durch Zeilensperren ersetzt und Serialisierungsfehler werden wiederholt; YugabyteDB hat kein `pgcrypto`
und wendet kein Sperr-Timeout an. Einzelheiten:
[Databases of the PostgreSQL wire protocol](funktionen/6.0/postgresql-wire-datenbanken.md).

### Das MySQL-Protokoll

`expMySQLWireDB`, der MySQL-Treiber mit einem Profil je Produkt. Websites: TiDB 6.5 oder neuer (`tidb`), Vitess und
PlanetScale in einem nicht geshardeten Keyspace (`vitess`), SingleStore 8.5 oder neuer (`singlestore`), Percona
Server (`percona`), Percona XtraDB Cluster (`pxc`, schreibt auf einen Knoten), Dolt (`dolt`) und OceanBase im
MySQL-Modus (`oceanbase`); ungetestet: MariaDB Xpand (`xpand`) und Amazon Aurora MySQL (`aurora`). Nur Datentabellen:
StarRocks, Apache Doris und Manticore Search. Vitess und SingleStore haben keine Fremdschlüssel; auf PlanetScale wird
eine Transaktion nach dem Timeout des Tablets beendet, installieren Sie also mit einem längeren. Einzelheiten:
[Databases that speak the MySQL protocol](funktionen/6.0/mysql-wire-datenbanken.md).

### Das MongoDB-Protokoll

Unterklassen des MongoDB-Adapters: FerretDB (`ferretdb`, eine Website in der CI auf FerretDB 2 über PostgreSQL mit
DocumentDB) und, ungetestet, Amazon DocumentDB (`documentdb`) und Azure Cosmos DB for MongoDB (`cosmosdb` für Request
Units, `cosmosdbvcore` für vCore). Einzelheiten:
[Databases of the MongoDB wire protocol](funktionen/6.0/mongodb-wire-datenbanken.md).

### SQLite über HTTP

libSQL ist ein Fork von SQLite: `expLibSQLDB` ist der SQLite-Treiber mit einem HTTP-Transport, SQL und Schema sind
also die von SQLite, und mehrere Webserver können sich einen libSQL-Server teilen. Turso ist libSQL als Cloud-Dienst
(ungetestet). rqlite (`rqlite`) und Cloudflare D1 (`d1`) laufen auf Treibern derselben Familie, ohne interaktive
Transaktionen. Einzelheiten: [libSQL and Turso driver](funktionen/6.0/libsql-datenbanktreiber.md).

## Datentabellen-Verbindungen und Importquellen

### Verbindungen

Eine [Datentabellen-Verbindung](funktionen/6.0/datentabellen.md) ist eine Datenbank, die die Installation neben
ihrer eigenen nutzt: die eigene Datenbank der Website (`site`), ein Block `[Connection_<Kennung>]` der
`datatable.ini` oder eine Verbindung, die in der Administration unter **Setup > Data tables > Connections** angelegt
wurde. Persistente Klassen können auf einer Verbindung liegen, und die Administration legt ihre Tabellen an,
beschreibt, liest und schreibt sie. Die Engines sind `sqlite`, `mysql` (auch MariaDB), `postgresql`, `oracle`,
`sqlserver`, `mongodb`, `odbc`, `msaccess`, `firebird`, `duckdb`, die Produkte der PostgreSQL- und MySQL-Protokolle
und die Datentabellen-Treiber der vorigen Abschnitte (die Seite Connections kennzeichnet die Engines, die dort noch
nicht gemessen sind, etwa `sqlserver` und die Cloud-Dienste, als ungetestet); eine Engine ohne Kernel-Treiber läuft
über `expPDODB`, einen allgemeinen Treiber über PDO. Das Passwort ist der Name eines Geheimnisses
(`Secret=env:NAME`), nie das Passwort selbst.

```ini
[Connection_archive]
Name=Archivdatenbank
Engine=postgresql
Server=db2.example.com
Port=5432
Database=archive
User=archive
Secret=env:ARCHIVE_DB_PASSWORD
ReadOnly=true
```

### Importbefehle

Jeder Import kopiert die Tabellen, Collections oder Schlüssel einer Quelle in die Datenbank der Website oder in eine
Datentabellen-Verbindung:

| Befehl | Quelle |
|---|---|
| `exp:access:import` | Microsoft-Access-Dateien (`.accdb`, `.mdb`), unter Linux mit MDBTools |
| `exp:cassandra:import` | Apache Cassandra, ScyllaDB |
| `exp:couchbase:import`, `exp:couchdb:import` | Couchbase, Apache CouchDB |
| `exp:odbc:import` | jede Datenbank mit ODBC-Treiber (Exasol in der CI gemessen) |
| `exp:neo4j:import`, `exp:arangodb:import`, `exp:surrealdb:import`, `exp:neptune:import` | Graphdatenbanken |
| `exp:redis:import`, `exp:valkey:import`, `exp:rethinkdb:import`, `exp:ravendb:import`, `exp:riak:import` | Key-Value- und Dokumentenspeicher |
| `exp:dynamodb:import`, `exp:firestore:import`, `exp:datastore:import`, `exp:cosmosdb:import` | NoSQL-Cloud-Dienste |

Jeder zeigt mit `--help` seine Optionen; Zeilen können auch über 7x SQLI Import hereinkommen
([Importing rows with 7x SQLI Import](funktionen/6.0/datentabellen.md)).

## In der CI getestet

Was die Workflows in `.github/workflows/` ausführen. Der Workflow PHPUnit läuft bei jedem Push und jedem Pull Request
auf main; die mit „wenn sich der Treiber ändert“ markierten Workflows laufen, wenn sich die Dateien ihres Treibers
ändern, und der Test des Container-Images läuft nächtlich.

| Datenbank | Job | Was läuft |
|---|---|---|
| SQLite 3 | PHPUnit (PHP 8.1 bis 8.5); Windows | Treibertests; auf Windows Server 2022 und 2025 eine mit `exp:install` installierte Website mit abgerufenen Seiten, und xne, das eine SQLite-Website von 6.0.14 auf main aktualisiert und zurückrollt |
| PostgreSQL | Database tests; DFS cluster backends | die Testreihen auf PostgreSQL 13, 15, 18 und 19 mit einer Datenbank je Test; das DFS-Backend auf 13 bis 19 |
| MySQL | Database tests; DFS cluster backends | die Testreihen und das DFS-Backend auf MySQL 8.0 |
| MariaDB | ODBC; Container-Image (nächtlich) | eine ganze Website über ODBC auf MariaDB 11.4; eine Website im Container-Image auf MariaDB 11.8 |
| MongoDB | Database tests; DFS cluster backends; MongoDB wire databases (wenn sich der Treiber ändert) | die Live-Tests der Migrationen auf MongoDB 7; das DFS-Backend auf 8.0; die Tests des Adapters ohne Server; eine ganze Website auf 5.0 und auf FerretDB 2 |
| Oracle | DFS cluster backend | das Oracle-DFS-Backend auf Oracle Free 23 mit `oci8` |
| SQL Server | sqlserver; SQL Server LocalDB smoke | Treiber-, Live- und DFS-Tests: 2022 auf `sqlsrv`, `pdo_sqlsrv` und `pdo_odbc`, 2025 und 2017 auf `sqlsrv`, 2019 auf `pdo_sqlsrv`, PHP 8.1 bis 8.5; LocalDB unter Windows |
| Firebird | firebird | Treiber-, Live- und Kernel-Schema-Tests auf 4 und 5, PHP 8.4 und 8.5 |
| DuckDB | duckdb | Treiber- und Live-Tests auf 1.5.6 und 2.0.1; eine ganze Website auf 2.0.1 |
| libSQL | libsql | Treiber- und Live-Tests auf sqld 0.24.33; eine ganze Website |
| IBM Db2, IBM Informix | db2 | Treiber-, Live- und Kernel-Schema-Tests auf Db2 11.5 und 12.1 und Informix 14.10 und 15; eine ganze Website auf Db2 12.1 |
| SAP HANA, SAP ASE | hana | HANA, express edition: Treiber-, Live- und Kernel-Schema-Tests auf `odbc` und `pdo_odbc`; ASE: Tests ohne Server |
| MonetDB, ClickHouse | columnar | Live-Tests auf MonetDB Dec2023-SP4 und Dec2025-SP5 und ClickHouse 24.8 und 25.8; eine ganze Website auf MonetDB |
| ODBC | odbc; ODBC on Windows; ODBC platforms (wenn sich der Treiber ändert) | Live-Tests auf SQL Server, PostgreSQL, MariaDB und SQLite auf beiden Schichten, ganze Websites auf den ersten dreien; LocalDB unter Windows; Exasol und der Databricks-Dialekt |
| MS Access | msaccess-windows; odbc | Treiber und Import auf Windows Server 2022 und 2025; der Import unter Linux mit MDBTools |
| PostgreSQL-Protokoll | pgwire; PostgreSQL wire engines (wenn sich der Treiber ändert) | CockroachDB 25.2, YugabyteDB 2.25 und der Spanner-Emulator, PHP 8.1 und 8.5; AlloyDB Omni, TimescaleDB, Citus (mit einer ganzen Website), QuestDB, Materialize, RisingWave, CrateDB |
| MySQL-Protokoll | mysqlwire; MySQL wire engines (wenn sich der Treiber ändert) | TiDB 8.5, Vitess und SingleStore; Percona Server, Percona XtraDB Cluster, Dolt, OceanBase (mit einer ganzen Website), StarRocks, Doris, Manticore |
| Cassandra, ScyllaDB | cassandra | Live-Tests für Datentabellen und Import auf Cassandra 5.0 und ScyllaDB 2025.1 |
| Couchbase, CouchDB | couch | Live-Tests auf Couchbase 7.2.4 und 7.6.2 und CouchDB 3.3.3 und 3.4.3 |
| Key-Value-Speicher | keyvalue | die Importe aus Redis, Valkey, RethinkDB, RavenDB und Riak KV |

PHP 8.0, die älteste unterstützte Version, und PHP 7.4 (ohne Support nutzbar) bekommen im Workflow Quality eine
Syntaxprüfung und einen Starttest ohne Datenbank. Wie Sie die Testreihen lokal ausführen:
[Continuous integration](spezifikationen/6.0/kontinuierliche-integration.md).

## Grenzen und bekannte Lücken

- **SQLite**: ein Schreiber zugleich, in der Warteschlange, auf einem Host oder auf dem LiteFS-Primärknoten; keine
  eigene Replikation.
- **MongoDB**: SQL, das der Adapter nicht übersetzen kann (Joins, `GROUP BY ... HAVING`, `UNION`, Unterabfragen),
  läuft auf einer SQLite-Kopie im Speicher; eine Collection mit mehr als `MongoSQLFallbackMaxRows` Dokumenten wird
  nicht kopiert, und eine solche Anweisung wird abgelehnt und protokolliert. Der SQL-Abfrage-Cache gilt nicht, und es
  gibt keine SQL-Update-Dateien: die Upgrade-Prüfung vergleicht stattdessen Collections
  ([MongoDB limits](hilfe/datenbankadministratoren/mongodb-grenzen-und-betrieb.md)).
- **MariaDB und MySQL**: der Verbindungszeichensatz `utf-8` ist MySQLs Drei-Byte-`utf8`, sodass Zeichen außerhalb der
  Basic Multilingual Plane, etwa Emoji, die Verbindung nicht passieren, auch wenn die Tabellen `utf8mb4` sind.
- **Oracle**: die CI deckt nur sein DFS-Backend ab; Installationen von Websites werden von Hand gegen Oracle AI
  Database 26ai Free gemessen. Oracle speichert `''` als NULL und vergleicht Zeichenketten mit Groß- und
  Kleinschreibung (`OracleEmptyStringForNull`, `OracleCaseInsensitive`).
- **SQL Server**: noch keine Schema-Update-Dateien (das Schema ist `kernel/sql/sqlserver/`), und xne lehnt es ab.
- **Firebird, DuckDB, Db2, Informix, SAP HANA, MonetDB**: kein DFS-Backend und keine Lesereplikate: ein Webserver.
  DuckDB und MonetDB lassen nur einen Schreiber zugleich schreiben.
- **Sortierung**: PostgreSQL und Oracle sortieren NULL in aufsteigender Reihenfolge hinter jeden Wert, MySQL und
  SQLite davor; Gleichstände kommen in der eigenen Reihenfolge jeder Engine zurück. Listen, die nach einer oft leeren
  Spalte sortiert sind, können sich zwischen den Engines unterscheiden.
- **Groß- und Kleinschreibung**: die Standardsortierungen von MySQL vergleichen ohne, PostgreSQL, Oracle und MongoDB
  mit Groß- und Kleinschreibung. Vergleichen Sie `lower(...)` auf beiden Seiten, wo sie keine Rolle spielen darf.
- **Erweiterungscode, der für MySQL geschrieben wurde** (Backticks, `SET`-Anweisungen nur für MySQL), kann auf den
  anderen Engines fehlschlagen; nutzen Sie die Datenbank-API des Kernels statt handgeschriebenem SQL.
- **Ungetestete Produkte**: alles, was oben als experimentell markiert ist; die Graphdatenbanken, die
  NoSQL-Cloud-Importe, rqlite, SQLCipher und LiteFS wurden von Hand gemessen, nicht in der CI.
- **xne** lehnt jede Datenbank außer SQLite, PostgreSQL, MariaDB und MySQL, MongoDB und Oracle ab.
- **Nicht geplant**: Redis und Valkey als primärer Speicher (sie bleiben Cache und Importquelle). Die Datenbanken,
  die noch geprüft werden oder neue Treiberarbeit brauchen, stehen unter
  [Planned databases](hilfe/datenbankunterstuetzung.md); nichts davon
  ist die Zusage eines Releases.

## Sicherungen, Upgrades und der Wechsel zwischen Engines

### Sicherungen

Eine vollständige Sicherung ist die Datenbank **und** die Dateien: `var/storage`, `settings/override` und
`settings/siteaccess`.

| Datenbank | Sichern | Wiederherstellen |
|---|---|---|
| SQLite 3 | `sqlite3 var/storage/sqlite3/exponential.db ".backup '/backup/exponential.db'"` | `.restore`; kopieren Sie nie eine Datenbankdatei, die in Gebrauch ist |
| PostgreSQL | `pg_dump -Fc` | `pg_restore --clean` |
| MongoDB | `mongodump` | `mongorestore --drop` |
| MariaDB, MySQL | `mariadb-dump` oder `mysqldump --single-transaction` | `mariadb` oder `mysql` |
| Oracle | `php bin/php/console ext:ezoracle:datapump` oder Oracles `expdp` | `impdp` |
| SQL Server, Azure SQL | `BACKUP DATABASE` oder die automatischen Sicherungen des Dienstes | `RESTORE DATABASE` |
| Firebird | `gbak -b` | `gbak -c` |
| Andere Datenbanken | die eigene Sicherung der Datenbank oder des Dienstes | dieselbe |

Schalten Sie vor einer Wiederherstellung den Wartungsmodus ein (`php bin/php/maintenance.php on --allow-root-user`)
und leeren Sie danach jeden Cache. Das vollständige Vorgehen:
[Backups and restore](installation/10-nach-der-installation.md).

### Upgrades

- **Das Schema folgt der Engine.** `exp:upgrade` wendet die Upgrade-Schritte des Kernels an; die SQL-Update-Dateien
  liegen in `update/database/mysql/`, `postgresql/` und `sqlite/`. Die von Oracle liegen in `ezoracle`; MongoDB hat
  keine (seine Schritte stecken in `exp:upgrade`); SQL Server und die in 6.0.15 neuen Treiber haben noch keine.
- **Die Sicherheitskopie**, die `exp:upgrade` vor dem Schreiben anlegt, hat einen eingebauten Dump nur für SQLite,
  MariaDB und MySQL, PostgreSQL und MongoDB; auf jeder anderen Datenbank sichern Sie selbst und führen es mit
  `--no-backup` aus.
- **xne** sichert, aktualisiert und rollt Websites auf SQLite, PostgreSQL, MariaDB und MySQL, MongoDB und Oracle
  zurück, mit einem exakten Rollback von Dateien und Datenbank; eine Website über ODBC mit dem Dialekt PostgreSQL oder
  MySQL behandelt es als diese Engine. Jede andere Datenbank lehnt es ab, bis es für sie eine geprüfte Sicherung hat
  ([Mit xne aktualisieren](anleitungen/aktualisieren-mit-xne.md)).
- **Setup > Upgrade check**, „Check database consistency“, vergleicht Tabellen, Felder und Indizes mit dem Schema des
  Releases auf MariaDB und MySQL, PostgreSQL, SQLite und MongoDB
  ([Die Upgrade-Prüfung](anleitungen/upgrade-pruefung.md)).

### Eine Website auf eine andere Engine umziehen

Der Inhalt bleibt derselbe, wenn eine Website ihre Datenbank wechselt; nur der Ort, an dem er liegt, ändert sich.
Planen Sie ein Wartungsfenster: zwischen dem Dump und dem Umschalten darf nichts veröffentlicht werden.

- **Zwischen SQL-Engines** (SQLite, PostgreSQL, MariaDB, MySQL und Oracle mit `ezoracle`): mit
  `php bin/php/ezsqldumpschema.php --format=generic --output-array --output-types=all` in eine `.dba`-Datei sichern
  und mit `php bin/php/ezsqlinsertschema.php --insert-types=all --type=<mysql|postgresql|sqlite3|oracle>` laden.
  Dann `DatabaseImplementation` und die Verbindungsschlüssel auf die neue Engine richten, alle Caches leeren und die
  Worker neu starten.
- **Nach Oracle**: `ext:ezoracle:mysql2oracle-schema` und `ext:ezoracle:mysql2oracle-data`.
- **Nach MongoDB**: die Skripte in `bin/mongodb/` (`export_mysql.sh`, `mysql2ndjson.py`, `import_all.sh`,
  `validate_ndjson.sh`).
- **Prüfen, bevor Sie wieder öffnen**: vergleichen Sie die Zeilenzahlen von `ezcontentobject`,
  `ezcontentobject_tree` und `ezcontentobject_attribute` auf beiden Seiten; korrigieren Sie auf PostgreSQL die
  Sequenzen; melden Sie sich an und veröffentlichen Sie ein Testobjekt.
- **Spätere Upgrades** verwenden die Update-Dateien der Engine, auf der die Website jetzt läuft.

Die Schritt-für-Schritt-Fassung ist
[Switching an existing site to another engine](installation/09-datenbanken.md);
warum und wann ein Umzug sinnvoll ist: [Weg von einer alten Datenbank](hilfe/weg-von-einer-alten-datenbank.md).

## Wie diese Seite aktuell bleibt

Diese Seite ist die maßgebliche Quelle dafür, was Exponential über seine Datenbanken sagt. Der Status jeder
Datenbank leitet sich aus Code und CI des Branches main ab, in dieser Reihenfolge: eine Treiberklasse und ein Eintrag
in `ImplementationAlias[]`, ein Weg in den Installern und ein CI-Job, der sie gegen einen laufenden Server ausführt.
Die Produktseiten auf network.se7enx.com und se7enx.com zeigen dieselben Fakten als Tabelle; wo sie von dieser Seite
abweichen, gelten diese Seite und der Code. Wenn sich ein Treiber, ein Installationsweg oder ein CI-Job ändert,
ändern Sie diese Seite, [Datenbankunterstützung](hilfe/datenbankunterstuetzung.md) und die eigene Seite der
Datenbank im selben Commit.

## Verwandte Seiten

- [Datenbankunterstützung](hilfe/datenbankunterstuetzung.md): die Einzelheiten jeder Datenbank, ihre Versionen,
  Einstellungen, Zeichensätze, Leistung und die Gleichwertigkeit der Engines.
- [Eine Datenbank wählen](hilfe/datenbank-waehlen.md): jede Datenbank in einer Matrix, mit einer
  Entscheidungshilfe je Anwendungsfall.
- [Kapitel 9 der Installationsanleitung, Datenbanken](installation/09-datenbanken.md): die Referenz für den
  Betrieb jeder Engine.
- [Erste Schritte](GETTING_STARTED.md) und [Exponential 6.0 installieren](INSTALL.md).
- [Clustering in Exponential 6.0](funktionen/6.0/clustering-ueberblick.md) und
  [Datentabellen](funktionen/6.0/datentabellen.md).
- [Weg von einer alten Datenbank](hilfe/weg-von-einer-alten-datenbank.md),
  [Exponential unter Windows](hilfe/exponential-unter-windows.md) und
  [Betriebssystemunterstützung](hilfe/betriebssystemunterstuetzung.md).
