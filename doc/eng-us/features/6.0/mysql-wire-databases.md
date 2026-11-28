# Databases that speak the MySQL protocol

This page is for administrators who want to run Exponential on a database that speaks the MySQL protocol but is not
MySQL or MariaDB, and for developers who work on its drivers: **TiDB**, **Vitess** and **PlanetScale**,
**SingleStore**, **MariaDB Xpand**, **Amazon Aurora MySQL**, **Percona Server**, **Percona XtraDB Cluster**, **Dolt**
and **OceanBase**, and, for data tables, **StarRocks**, **Apache Doris** and **Manticore Search**. From Exponential
6.0.15 the kernel has a driver for each of them. Every one is the MySQL driver `eZMySQLiDB` with a profile of what its
database does differently.

**Status.** TiDB, Vitess, SingleStore, Percona Server, Percona XtraDB Cluster, Dolt and OceanBase install and run a
whole site (measured below). StarRocks, Apache Doris and Manticore Search hold data tables (measured). Xpand and Aurora
MySQL have their drivers and profiles, written from their vendors' documentation; they could not run here (Xpand has no
public container image, Aurora runs only at AWS), so they are not measured. The tables per database say what works and
what does not.

## Contents

1. [The drivers](#the-drivers)
2. [What works and what does not](#what-works-and-what-does-not)
3. [Settings](#settings)
4. [What the drivers do differently](#what-the-drivers-do-differently)
5. [Installing a site](#installing-a-site)
6. [Data table connections](#data-table-connections)
7. [Clustering](#clustering)
8. [Tests](#tests)

## The drivers

| Database | `DatabaseImplementation` | Driver class | Level reached | Measured on |
|---|---|---|---|---|
| TiDB | `tidb` | `expTiDBDB` | full site database | TiDB 8.5.1 (`pingcap/tidb:v8.5.1`) |
| Vitess, PlanetScale | `vitess`, `planetscale` | `expVitessDB` | full site database (an unsharded keyspace) | Vitess 25 `vttestserver` (MySQL 8.4 underneath) |
| SingleStore | `singlestore`, `memsql` | `expSingleStoreDB` | full site database | SingleStore 10.10 (`singlestoredb-dev`, no license key) |
| MariaDB Xpand | `xpand` | `expXpandDB` | profile, not measured | none: no public container image |
| Amazon Aurora MySQL | `aurora`, `auroramysql` | `expAuroraMySQLDB` | profile, not measured | none: a managed service only |
| Percona Server | `percona` | `expPerconaDB` | full site database | Percona Server 8.4.11-12 (`percona/percona-server:8.4`) |
| Percona XtraDB Cluster | `pxc`, `xtradb` | `expPerconaXtraDBClusterDB` | full site database | Percona XtraDB Cluster 8.4.11-12.1, one node (`percona/percona-xtradb-cluster:8.4`) |
| Dolt | `dolt` | `expDoltDB` | full site database | Dolt (server version 8.0.31, `dolthub/dolt-sql-server:latest`) |
| OceanBase (MySQL mode) | `oceanbase` | `expOceanBaseDB` | full site database | OceanBase CE 4.4.2.1 (`oceanbase/oceanbase-ce:latest`, `MODE=mini`) |
| StarRocks | `starrocks` | `expStarRocksDB` | data tables | StarRocks 4.1.8 (`starrocks/allin1-ubuntu:latest`) |
| Apache Doris | `doris` | `expDorisDB` | data tables | Doris 2.1.0 (`apache/doris:doris-all-in-one-2.1.0`) |
| Manticore Search | `manticore` | `expManticoreDB` | data tables (and a search backend) | Manticore 32.1.3 (`manticoresearch/manticore:latest`) |

"Data tables" means [data table connections](data-tables.md) and imports read, write and query the database's own
tables; the kernel's tables do not go there (no transactions over statements, no foreign keys, their own `CREATE TABLE`).

"Full site database" means what it means for the [SQL Server driver](sqlserver-database-driver.md): `exp:install`
installs the site package with its content, the site runs on it, and data table connections and imports reach it.

All drivers need PHP's `mysqli`. `databaseName()` is `mysql` for every one: the kernel's MySQL statements, the MySQL
schema handler (`eZMysqlSchema`), the MySQL DFS cluster backend and the portable SQL helpers (`sqlHelperDialect()`
`mysql`) work as they are, and the driver sends each statement the way its database takes it. The profiles are in
`expMySQLWireProfile` (`lib/ezdb/classes/expmysqlwireprofile.php`), a class of pure functions.

## What works and what does not

### TiDB

TiDB 6.5 and later, self-hosted or TiDB Cloud (with `SSL=verify`). Measured on TiDB 8.5.1.

| Works | Does not, or differently |
|---|---|
| a whole site: `exp:install --db=tidb`, the kickstarter (`Type=tidb`), the setup wizard | `BEGIN WORK` is refused: the driver sends `BEGIN` |
| foreign keys, enforced (TiDB 8.5) | `LOCK IN SHARE MODE` and `FOR SHARE` are refused: the driver sends `FOR UPDATE`, which locks more, never less |
| transactions, savepoints | isolation levels `READ UNCOMMITTED` and `SERIALIZABLE` are refused; `READ COMMITTED` and `REPEATABLE READ` (snapshot) work |
| `AUTO_INCREMENT` in MySQL's order: new tables get `AUTO_ID_CACHE=1` | without it, ids are unique but cached per TiDB server: not in insert order across servers |
| `GET_LOCK()`; table locks become named locks | `LOCK TABLES` does nothing unless the server runs with `enable-table-lock` |
| case-insensitive text: new tables get `COLLATE=utf8mb4_general_ci` | TiDB's default collation is `utf8mb4_bin` (case sensitive); clusters created with `new_collations_enabled_on_first_bootstrap=false` treat every collation as binary |
| `FULLTEXT` is accepted | no full-text index is built; the audit log console searches with `LIKE` |
| `ALTER TABLE` with several changes, `MODIFY`, `CHANGE`, `RENAME TABLE` | `OPTIMIZE TABLE` is refused: the driver sends `ANALYZE TABLE` |
| upsert, `GROUP_CONCAT`, timestamps past 2038, `utf8mb4` | `XA` transactions, `CHECKSUM TABLE`, `SQL_CALC_FOUND_ROWS` (the kernel uses none of them on a site) |
| the MySQL DFS cluster backend | dropping the primary key of a table with a clustered index |

### Vitess and PlanetScale

Vitess with one **unsharded** keyspace, and PlanetScale's MySQL databases (which are Vitess). Measured on a Vitess 25
`vttestserver` with `--foreign_key_mode=disallow`, as PlanetScale runs by default.

| Works | Does not, or differently |
|---|---|
| a whole site in an unsharded keyspace: `exp:install --db=vitess` | the keyspace is not made by `CREATE DATABASE`: create it in Vitess (`vtctldclient`) or in PlanetScale's console first; `--db-action=remove` drops its tables, never the keyspace |
| everything MySQL 8 does: MySQL runs underneath | foreign keys are refused with `foreign_key_mode=disallow`: the driver leaves them out of `CREATE TABLE` and `ALTER TABLE` (the kernel schema has none) |
| transactions, savepoints, every isolation level, `LOCK TABLES`, `GET_LOCK()` | **a transaction longer than the tablet's transaction timeout is killed** (vttablet's default 30 seconds, PlanetScale 20 seconds). The site package installs in one long transaction: raise `--queryserver-config-transaction-timeout` (600s here) for the install; on PlanetScale install elsewhere and import |
| `AUTO_INCREMENT` as MySQL in an unsharded keyspace | a **sharded** keyspace needs a vindex and a sequence table per table: not supported for a site; a data table connection can use a sharded table that is set up so |
| `FULLTEXT`, upsert, `GROUP_CONCAT`, timestamps past 2038 | `BEGIN WORK`, `XA` and `CHECKSUM TABLE` are refused: the driver sends `BEGIN` for the first |
| TLS (`SSL=verify`), which PlanetScale requires | PlanetScale's deploy requests change the schema of production branches: install on a development branch |

### SingleStore

SingleStore 8.5 and later, self-hosted or SingleStore Helios (with `SSL=verify`). Measured on SingleStore 10.10, the
free `singlestoredb-dev` container.

| Works | Does not, or differently |
|---|---|
| a whole site: `exp:install --db=singlestore` | a unique key must hold the shard key: the driver creates every table with a primary key as a **reference table** (`CREATE ROWSTORE REFERENCE TABLE`), copied to every leaf, and a table without one as a rowstore table. Right for a CMS; a very large table would rather be sharded by hand |
| `AUTO_INCREMENT` in insert order (reference tables, generated on the master aggregator) | foreign keys are refused: left out |
| transactions | isolation is `READ COMMITTED` whatever is set; `SAVEPOINT` is accepted and **does nothing** (a rollback to it rolls back nothing) |
| upsert, `GROUP_CONCAT`, `utf8mb4` | `FULLTEXT` on rowstore tables is refused: left out, the audit log console searches with `LIKE` |
| timestamps past 2038: `sqlUnixTimestamp()` and `sqlFromUnixTimestamp()` count with `TIMESTAMPDIFF` and `TIMESTAMPADD` | SingleStore's own `UNIX_TIMESTAMP()` and `FROM_UNIXTIME()` end in 2038 |
| case-insensitive text: new tables get `COLLATE=utf8mb4_general_ci` | the default collation is `utf8mb4_bin` |
| `LOCK TABLES` is accepted | `GET_LOCK()` does not exist; `RENAME TABLE` (the driver sends `ALTER TABLE ... RENAME TO`), `ALTER TABLE ... CHANGE` of a column's type (use `MODIFY`), `DELETE ... ORDER BY ... LIMIT`, `SHOW CREATE DATABASE` (the driver reads `information_schema`), `CHECKSUM TABLE`, `XA` |
| prefix indexes are accepted | the prefix length is ignored: the whole column is indexed |

### MariaDB Xpand

Not measured: MariaDB does not publish a container image of Xpand, and it is sold only as part of SkySQL and
Enterprise subscriptions. The profile follows Xpand 6's documentation.

| Expected to work | Does not, or differently (documented) |
|---|---|
| a whole site: `exp:install --db=xpand` (unverified) | `FULLTEXT` indexes are not supported: left out |
| foreign keys, transactions, savepoints, `READ COMMITTED`, `REPEATABLE READ`, `SERIALIZABLE` | `AUTO_INCREMENT` values are unique but not in insert order (allocated per node) |
| `GET_LOCK()`: table locks become named locks | `LOCK TABLES` is accepted and ignored; `XA` |

### Amazon Aurora MySQL

Not measured: Aurora runs only at AWS, and nothing was signed up for. Aurora MySQL 3 is MySQL 8.0, so the driver is the
MySQL driver with one addition.

| Expected to work | Does not, or differently (documented) |
|---|---|
| everything MySQL 8.0 does: `exp:install --db=aurora` (unverified) | **after a failover** the cluster endpoint can still lead to the old writer, now a reader, for some seconds: every write fails with 1290 or 1836. The driver checks `@@innodb_read_only` when it connects and connects again (`FailoverRetries`, `FailoverWait`) |
| the reader endpoint as the read replica (`UseSlaveServer`, `SlaveServerArray`) | the replica lag check reads MySQL's replica status, which Aurora's readers do not show: set `SlaveServerStatusCheck=disabled` |
| TLS (`SSL=verify` with Amazon's CA bundle as `SSLCA`) | IAM authentication tokens are not supported: use a database user and password |

### Percona Server

Percona Server for MySQL 8.0 and 8.4. Measured on 8.4.11-12. It is MySQL with Percona's additions, and nothing the
kernel uses differs: the profile only names the server (recognised by `@@version_comment`).

| Works | Does not, or differently |
|---|---|
| a whole site: `exp:install --db=percona`, the kickstarter, the setup wizard; the kernel's database tests | nothing found |

### Percona XtraDB Cluster

Percona XtraDB Cluster 8.0 and 8.4 (Galera). Measured on 8.4.11-12.1 with one node; more nodes replicate the same
statements.

| Works | Does not, or differently |
|---|---|
| a whole site: `exp:install --db=pxc`; the kernel's database tests | with `pxc_strict_mode=ENFORCING` (the default) `LOCK TABLES`, `GET_LOCK()`, `XA` and `SERIALIZABLE` are refused: the driver takes no table lock (`TableLocks=none`) and leaves the isolation level alone |
| transactions, savepoints, foreign keys, `FULLTEXT` | `sql_require_primary_key` is on: a table made without a primary key (a site package has some) would be refused, so each connection sets `sql_generate_invisible_primary_key` and the table gets MySQL's invisible key, hidden from `SHOW COLUMNS` |
| recognised by `@@version_comment` or `@@wsrep_on` | writes to several nodes at once can fail at commit with a certification conflict (1213): send the site's writes to one node, as with any Galera cluster |

### Dolt

Dolt, the MySQL-compatible database with Git's versioning of the data: a branch per staging database, a commit per
release of the content. Measured on the `dolt-sql-server` image (server version 8.0.31).

| Works | Does not, or differently |
|---|---|
| a whole site: `exp:install --db=dolt`; the kernel's database tests | Dolt's default collation is `utf8mb4_0900_bin` (case sensitive): new tables get `COLLATE=utf8mb4_general_ci` |
| transactions, foreign keys, `FULLTEXT`, upsert, `GROUP_CONCAT` | only `REPEATABLE READ`; `XA`, `OPTIMIZE TABLE` (the driver sends `ANALYZE TABLE`) and `CHECKSUM TABLE` are refused |
| `GET_LOCK()`: table locks become named locks | `LOCK TABLES` is accepted and does not lock |
| names: `shared` (Exponential Layouts' column) is written in backticks, as Dolt refuses it unquoted | `SUBSTRING(s FROM n)` is refused: the driver writes `SUBSTRING(s, n)` |
| the data's history: Dolt's own procedures (`CALL DOLT_COMMIT('-Am', '...')`, `CALL DOLT_BRANCH('staging')`) can be used beside the site (not part of the measurement) | the kernel does not commit for you: commit from the shell or a cronjob |

### OceanBase (MySQL mode)

OceanBase Community Edition 4.x in MySQL mode. Measured on 4.4.2.1 (`MODE=mini`, six gigabytes of memory), with the user
of a tenant (`root@test`), not the `sys` tenant.

| Works | Does not, or differently |
|---|---|
| a whole site: `exp:install --db=oceanbase --db-user=root@test` (port 2881); the kernel's database tests | the server's time zone is `+08:00` whatever the host's: each connection sets `time_zone = '+00:00'`, so `UNIX_TIMESTAMP()` of a date counts as on MySQL |
| transactions, savepoints, foreign keys, `READ COMMITTED` (the default), `REPEATABLE READ`, `SERIALIZABLE` | `AUTO_INCREMENT` is unique but cached per server: not in insert order across servers |
| `GET_LOCK()`: table locks become named locks | `LOCK TABLES`, `XA`, `OPTIMIZE TABLE` and `CHECKSUM TABLE` |

The container starts in five to ten minutes. Under podman set `OB_SERVER_IP=127.0.0.1`: with the bridge address the
deployer tries to reach its own server over SSH and stops ("username or password error").

### StarRocks and Apache Doris

Analytical (MPP, columnar) databases on the MySQL protocol, for data tables. Measured on StarRocks 4.1.8 and Doris
2.1.0.

| Works | Does not, or differently |
|---|---|
| data table connections (`Engine=starrocks`, `Engine=doris`) and imports into a table made in their dialect (`PRIMARY KEY` / `UNIQUE KEY`, `DISTRIBUTED BY HASH`) | not a site database: no transactions over statements (the driver sends none), no foreign keys, no `AUTO_INCREMENT` in MySQL's order |
| rows in order, paging, aggregates | `SELECT ... FOR UPDATE` and shared locks: the driver leaves the clause out |
| StarRocks is recognised by `@@sql_dialect` (its version comment says only `4.1.8-...`) | the backends want many memory maps: `vm.max_map_count=2000000` on the host |

### Manticore Search

A search engine on the MySQL protocol (SphinxQL); its real-time tables are data tables and a search backend. Measured
on Manticore 32.1.3.

| Works | Does not, or differently |
|---|---|
| data table connections (`Engine=manticore`) to real-time tables (`CREATE TABLE t (name string, n int)`; the `id` is the document id) | not a site database: no databases (the tables are global), no transactions, no foreign keys |
| rows in order, paging, aggregates, full-text `MATCH()` | an `ORDER BY` item without `ASC` or `DESC` is refused ("no sort order defined"): the driver adds `ASC` |
| recognised by `VERSION()`, which names its libraries (`columnar`, `knn` ...) | `FOR UPDATE` and shared locks: left out |

## Settings

`[DatabaseSettings]` as for MySQL (`Server`, `Port`, `User`, `Password`, `Database`, `Socket`), with the driver's
`DatabaseImplementation`, and `[MySQLWireSettings]` in `site.ini`:

```ini
[DatabaseSettings]
DatabaseImplementation=tidb
Server=tidb.example.com
Port=4000
User=exponential
Password=...
Database=site

[MySQLWireSettings]
# empty: the driver's own profile; tidb, vitess, singlestore, xpand, aurora, mysql or mariadb
Profile=
# warning: each connection asks the server what it is and warns when it is not the profile's database
VerifyServer=disabled
# READ COMMITTED, REPEATABLE READ ... as the database keeps it; empty: the server's default
IsolationLevel=
# auto (the profile's), native (LOCK TABLES), named (GET_LOCK), none
TableLocks=auto
NamedLockTimeout=30
# TiDB: AUTO_ID_CACHE of new tables; 1 hands out ids in MySQL's order, 0 leaves TiDB's cache
TiDBAutoIdCache=1
# disabled, enabled (TLS, the certificate is not checked) or verify (checked against SSLCA, else the system's CAs)
SSL=disabled
SSLCA=
SSLCert=
SSLKey=
# Aurora: a primary that is read-only after connecting is connected to again
FailoverCheck=auto
FailoverRetries=5
FailoverWait=1
```

The installer writes `SSL` and `SSLCA` into `settings/override/site.ini.append.php` as well as into each siteaccess,
because the cluster file handler connects before a siteaccess is matched.

## What the drivers do differently

`expMySQLWireDB::query()` passes every statement through `expMySQLWireProfile::rewriteStatement()`, which returns the
statements to send: one in most cases, none when the database has no use for it, two for a `RENAME TABLE` of two
tables on SingleStore. Data statements (`INSERT`, `UPDATE`, `DELETE`, a `SELECT` without `SHARE`) are not even looked
at past their first word. The rules, all tested without a server:

| Statement | TiDB | Vitess | SingleStore | Xpand | Aurora |
|---|---|---|---|---|---|
| `BEGIN WORK` | `BEGIN` | `BEGIN` | `BEGIN` | `BEGIN` | `BEGIN` |
| `CREATE TABLE` | `COLLATE=utf8mb4_general_ci`, `AUTO_ID_CACHE=1` | foreign keys left out | `ROWSTORE REFERENCE` (with a primary key), foreign keys and `FULLTEXT` left out, `COLLATE=utf8mb4_general_ci` | `FULLTEXT` left out | as it is |
| `ALTER TABLE ... ADD FOREIGN KEY` | as it is | not sent | not sent | as it is | as it is |
| `ALTER TABLE ... ADD FULLTEXT`, `CREATE FULLTEXT INDEX` | as it is | as it is | not sent | not sent | as it is |
| `SELECT ... LOCK IN SHARE MODE` / `FOR SHARE` | `FOR UPDATE` | as it is | `LOCK IN SHARE MODE` | as it is | as it is |
| `RENAME TABLE a TO b, c TO d` | as it is | as it is | one `ALTER TABLE ... RENAME TO` each | as it is | as it is |
| `OPTIMIZE TABLE` | `ANALYZE TABLE` | as it is | as it is | as it is | as it is |

A collation is added only when the statement names none and its character set is `utf8mb4` or `utf8` (or none: the
database's). `CREATE TABLE ... LIKE` and temporary tables are not changed. The parser respects quotes and parentheses:
a default value `'FOREIGN KEY, (x)'` stays as it is.

Besides the statements:

- **Table locks** (`lock()`, used for the language mask, order statuses, the search log, identifiers): `named` takes
  one `GET_LOCK('exp:<database>.<table>')` per table, sorted, so two sessions cannot wait for each other, and
  `unlock()` releases them in reverse order.
- **Databases**: `createDatabase()` makes a TiDB database `utf8mb4_general_ci`. On Vitess it makes nothing: it checks
  that the keyspace exists, and `removeDatabase()` drops the keyspace's tables and views. The servers' own databases
  (`cluster`, `memsql`, `METRICS_SCHEMA`, `_vt` ...) are not listed.
- **Relations**: foreign keys are offered as a relation type only where they are kept (TiDB, Xpand, Aurora).
- **TLS**: `SSL=enabled` or `verify` opens the connection with `mysqli_ssl_set()` and `MYSQLI_CLIENT_SSL`.

## Installing a site

Create the database first, as for MySQL (on Vitess and PlanetScale the keyspace or database in their own tools; on
TiDB `CREATE DATABASE site CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci`). Then, with `mysqli` in the PHP of the
command line:

```bash
EXP_INSTALL_DB_PASSWORD=secret ./console exp:install --apply --db=tidb --db-host=tidb.example.com \
  --db-port=4000 --db-name=site --db-user=exponential
EXP_INSTALL_DB_PASSWORD=secret ./console exp:install --apply --db=planetscale --db-host=aws.connect.psdb.cloud \
  --db-port=3306 --db-name=site --db-user=... --db-ssl=verify
EXP_INSTALL_DB_PASSWORD=secret ./console exp:install --apply --db=singlestore --db-host=svc.singlestore.com \
  --db-port=3306 --db-name=site --db-user=admin --db-ssl=verify
```

`--db=` takes `tidb`, `vitess` (or `planetscale`), `singlestore` (or `memsql`), `xpand` and `aurora` (or
`aurora-mysql`); `--db-ssl` takes `enabled` or `verify`, `--db-ssl-ca` a CA file. The kickstarter takes the same names
as `[database_choice] Type`, and `SSL` and `SSLCA` in `[database_init]`. The setup wizard in the browser lists TiDB,
Vitess / PlanetScale, SingleStore, MariaDB Xpand and Amazon Aurora MySQL after MySQL when PHP has `mysqli` (TiDB with
port 4000 prefilled); TLS (`SSL`, `SSLCA`) is set through the kickstarter or `exp:install`.

Measured on 2026-11-26, the site package `sevenx_multisite` with its demo content, PHP 8.5, each database in a
container with two to four cores, on a host busy with other work (the times compare poorly). After each install the
front page and the administration's login page answered 200 over PHP's built-in server, `exp:cluster:enable --apply`
made a one-node DFS cluster (312 files, the metadata in the same database) and the front page answered 200 again:

| Database | Result | Steps | Errors | Checks | Package objects | Time |
|---|---|---|---|---|---|---|
| TiDB 8.5.1 | installed | 16 | 0 | 9 passed | 291 | 764 s |
| Vitess 25 (`vttestserver`, transaction timeout 600 s) | installed | 16 | 0 | 9 passed | 291 | 526 s |
| SingleStore 10.10 | installed | 16 | 0 | 9 passed | 291 | 279 s |

With vttablet's default transaction timeout of 30 seconds the Vitess install stopped in the demo content package
("transaction ... in use: for tx killer rollback"). The migrations that run after an install take no exact database
marker on these three (they refuse `CHECKSUM TABLE`), and go on without one, as on a database without a caption.

Percona Server, Percona XtraDB Cluster, Dolt and OceanBase were measured on 2026-11-28 in the GitHub workflow "MySQL
wire engines" (`.github/workflows/mysqlwire-engines.yml`, one container per database, PHP 8.5): the live tests, the
kernel's database tests through the database's driver (`tests/runtests.php --dsn <type>://...`) and the site package
installed with `bin/php/install.php --db=<type>`, then the front page and the administration's login page over PHP's
built-in server:

| Database | Kernel database tests | Install | Package objects | Time to the last step | Front page, admin login |
|---|---|---|---|---|---|
| Percona Server 8.4.11-12 | 30,699, no failure | installed, 16 of 16 steps | 291 | 40 s | 200, 200 |
| Percona XtraDB Cluster 8.4.11-12.1 (one node) | 30,699, no failure | installed, 16 of 16 steps | 291 | 40 s | 200, 200 |
| Dolt (8.0.31) | 30,699, no failure | installed, 16 of 16 steps | 291 | 2 min 18 s | 200, 200 |
| OceanBase CE 4.4.2.1 | 30,699, no failure | installed, 16 of 16 steps | 291 | 2 min 29 s | 200, 200 |

Three things had to be fixed on the way, each found by the install and kept by a test: Dolt refuses the name `shared`
unquoted (Exponential Layouts' column `explayouts_layout.shared`), so the Dolt profile writes it in backticks; Dolt
refuses SQL's `SUBSTRING(s FROM n)`, which moving a subtree used, so the drivers of this page write
`SUBSTRING(s, n)`; and Percona XtraDB Cluster runs with `sql_require_primary_key`, so each connection sets
`sql_generate_invisible_primary_key` and a package's table made without a primary key gets MySQL's invisible one.

`--db=` also takes `percona`, `pxc` (or `xtradb`, `percona-xtradb-cluster`), `dolt` and `oceanbase` (or `ob`; port
2881 by default). On OceanBase the user is a tenant's (`--db-user=root@test`).

## Data table connections

A [data table connection](data-tables.md) names one of these databases as its engine (`tidb`, `vitess`, `planetscale`,
`singlestore`, `xpand`, `aurora`, `percona`, `pxc`, `dolt`, `oceanbase`, `starrocks`, `doris`, `manticore`), or the
engine `mysql` with the option `profile`. It is opened by the database's
driver, so the same rules apply; the options `ssl` and `ssl_ca` set TLS:

```ini
[Connection_analytics]
Engine=singlestore
Server=svc.singlestore.com
Port=3306
Database=analytics
User=reader
Secret=env:ANALYTICS_PASSWORD
Options[ssl]=verify
```

Without `mysqli` the connection falls back to PDO MySQL as a plain MySQL connection, without the profile.

## Clustering

`exp:cluster:enable` takes the MySQL DFS backend (`eZDFSFileHandlerMySQLiBackend`) for all of these: its schema goes
through the driver (`kernel/sql/mysql/cluster_dfs_schema.sql`, rewritten as above), and the backend's own statements
(`BEGIN`, `SELECT ... FOR UPDATE`) are taken by every one of them. Measured on TiDB, Vitess and SingleStore (above).
The backend opens its own `mysqli` connection, without TLS: on PlanetScale, TiDB Cloud and SingleStore Helios, which
require TLS, keep the DFS metadata in another database.

## Tests

`tests/tests/lib/ezdb/mysqlwire/` (DB-less, testsuite `mysqlwire`) and `.../mysqlwire/live/` (testsuite
`mysqlwire-live`; each database skips without `EXP_TEST_<PROFILE>_HOST`, the profile in capitals (`TIDB`, `PERCONA`,
`PXC`, `DOLT`, `OCEANBASE`, `STARROCKS`, `DORIS`, `MANTICORE` ...), and `_PORT`, `_USER`, `_PASSWORD` or
`_PASSWORD_FILE`, `_DATABASE`). The GitHub job `mysqlwire` runs the live tests against TiDB 8.5.1, Vitess
(`vttestserver`) and SingleStore (`singlestoredb-dev`) in containers; Xpand and Aurora skip. The workflow "MySQL wire
engines" runs the other seven, one leg each (above).

| File | What |
|---|---|
| `expMySQLWireProfileTest` | the facts of every profile, recognising a server, every rewrite rule, the kernel and cluster schemas rewritten for each database |
| `expMySQLWireDBTest` | the driver over a recording connection: settings, statements in order, `BEGIN`, named and native table locks, relations, timestamps, databases and keyspaces, the character set, isolation levels, Aurora's failover check, the installer, the setup wizard, the cluster setup and data table connections |
| `live/expMySQLWireDataTableLiveTest` | against StarRocks, Doris and Manticore: recognised, a table in the database's dialect, rows in order, a page, an aggregate, `FOR UPDATE` left out, no transaction sent |
| `live/expMySQLWireLiveTest` | against each site database: it is recognised, MySQL's DDL with foreign keys, `FULLTEXT` and prefix indexes, case-insensitive text and emoji, ids after an explicit id, transactions, shared locks and table locks, upsert, `GROUP_CONCAT`, timestamps past 2038, schema changes and the schema read back |

The feature probe behind the tables above ran the same statements against each container, outside the test suite.
