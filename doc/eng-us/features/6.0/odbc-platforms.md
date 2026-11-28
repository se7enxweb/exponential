# ODBC platforms: Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres

This page is for administrators who want to read data from an analytics warehouse or a business database into
Exponential, or keep data tables there. From 6.0.15 the [generic ODBC driver](odbc-database-driver.md) knows eight
more platforms as dialects. Each one is reached through the vendor's own ODBC driver.

**What these platforms are for here:** [data table](data-tables.md) connections (test, list tables, describe, query,
make and fill tables) and `exp:odbc:import`, which copies their tables into the site's database or into another
connection. **They are not site databases.** Warehouses do not handle the many small transactions a site makes.

**Status.** The SQL each dialect writes is covered by DB-less tests (`tests/tests/lib/ezdb/odbc/expODBCPlatformsTest.php`).
Measured against servers on 2026-11-28 in the GitHub workflow "ODBC platforms" (`.github/workflows/odbc-platforms.yml`,
the live tests `tests/tests/lib/ezdb/odbc/live/expODBCPlatformsLiveTest.php`: connect, a data table connection, rows and
paging, text, upsert, an import):

| Platform | Server | ODBC driver | Result |
|---|---|---|---|
| Exasol | Exasol 2026.1.2 (`exasol/docker-db`) | Exasol ODBC 25.2.3 | data tables and import: 6 tests, 39 assertions, on PDO_ODBC and PHP's odbc extension |
| Databricks (the dialect) | Apache Spark 3.5.3 Thrift server | Simba Spark ODBC 2.9.1 (Databricks' driver) | data tables and import on PHP's odbc extension: 6 tests, 36 assertions; `MERGE` needs Delta tables, which a plain Spark server has not, so the upsert test is skipped there. Under PDO_ODBC the driver crashes PHP (segmentation fault): use the odbc extension |
| Snowflake, BigQuery, Databricks SQL Warehouse | none: each needs an account | | not tested against a server |
| Teradata, OpenEdge, FileMaker, Ingres | none: licences or registered downloads | | not tested against a server |

Two things were found on the way: Exasol's driver 25.2 refuses `ENCODING=UTF-8` in the connection string as a syntax
error (the dialect no longer adds it; the driver speaks UTF-8), and the Simba Spark driver needs the odbc extension.

## Contents

1. [A connection](#a-connection)
2. [Per platform](#per-platform)
3. [What the dialects write](#what-the-dialects-write)
4. [Importing tables](#importing-tables)
5. [Limits](#limits)

## A connection

Install the vendor's ODBC driver on the web server (unixODBC on Linux). PHP needs `pdo_odbc` or the `odbc` extension.
Then make a connection under Setup > Data tables > Connections, or declare one in `datatable.ini`:

```ini
[Connection_warehouse]
Engine=snowflake
Server=acme-xy12345.snowflakecomputing.com
Database=SALES
User=EXP_READER
Secret=env:SNOWFLAKE_PASSWORD
ConnectionString=Warehouse=COMPUTE_WH;Schema=PUBLIC;Role=REPORTING
```

The engines are `snowflake`, `bigquery`, `databricks`, `teradata`, `openedge`, `filemaker`, `exasol` and `ingres`.
An engine is the `odbc` engine with its dialect already set, so `Engine=odbc` with `Dialect=snowflake` does the same.
The options are the same as for the `odbc` engine:

- `ODBCDriver`: the driver's name, if it is not the default listed below.
- `ODBCDataSourceName`: a DSN from `odbc.ini`, used in place of the driver, server, port and database.
- `ConnectionString`: more keywords. A keyword given here wins over the platform's default for it.
- `Layer`: `auto`, `pdo_odbc` or `odbc`. Choose `odbc` when the catalogue cannot be read and the driver's `SQLTables`
  and `SQLColumns` must answer instead.

## Per platform

| Platform | Default driver name | Server / Port / Database become | Defaults added | What to add yourself |
|---|---|---|---|---|
| Snowflake | `SnowflakeDSIIDriver` (Snowflake's ODBC driver, rpm/deb/msi) | `Server` (the account host) / `Port` / `Database` | none | `Warehouse=`, `Schema=`, `Role=`; key-pair sign-in: `AUTHENTICATOR=SNOWFLAKE_JWT;PRIV_KEY_FILE=` |
| Google BigQuery | `Simba ODBC Driver for Google BigQuery` | `Catalog` (the project) / none / `DefaultDataset` (the dataset) | `SQLDialect=1` | a service account: `OAuthMechanism=0;Email=...;KeyFilePath=/path/key.json`. Leave User and Secret empty |
| Databricks | `Simba Spark ODBC Driver` (Databricks ODBC driver) | `Host` (the workspace) / `Port` (443) / `Schema` | `SSL=1;ThriftTransport=2;AuthMech=3;SparkServerType=3` | `HTTPPath=/sql/1.0/warehouses/<id>`; with Unity Catalog `Catalog=`. User `token`, Secret: a personal access token |
| Teradata Vantage | `Teradata Database ODBC Driver 20.00` (Teradata Tools and Utilities) | `DBCName` / `TDMSTPortNumber` (1025) / `Database` | `CharacterSet=UTF8;SessionMode=ANSI` | `MechanismName=TD2` or `LDAP` if needed |
| Progress OpenEdge | `Progress OpenEdge 12.8 Driver` (DataDirect, with OpenEdge or the client networking) | `HostName` / `PortNumber` (the SQL broker's port) / `DatabaseName` | `DefaultSchema=PUB` | nothing; the SQL broker (`-ServerType SQL` or `Both`) must run |
| Claris FileMaker Server | `FileMaker ODBC` (Claris's xDBC client driver) | `Server` / `Port` (2399) / `Database` (the file, without `.fmp12`) | none | turn on ODBC/JDBC in the Admin Console; the account needs the extended privilege `fmxdbc` |
| Exasol | `EXAODBC` (Linux) / `EXASolution Driver` (Windows) | `EXAHOST=host:port` (8563) / none / `EXASCHEMA` | none (the driver speaks UTF-8; `ENCODING=UTF-8` is refused by driver 25.2 as a syntax error) | TLS: `FINGERPRINT=` or `SSLCertificate=SSL_VERIFY_NONE` for a test server |
| Actian Ingres | `Ingres` (Actian client runtime; source `$II_SYSTEM/ingres/.ingIIsh`) | `Server` (`@host,tcp_ip,II` or a vnode) / none (the installation code sets it) / `Database` | none | the installation code if not `II` |

`Database` means a different thing on each platform: a database (Snowflake, Teradata, OpenEdge, Ingres), a dataset
(BigQuery: the project goes in `Server`), a schema (Databricks, Exasol) or a FileMaker file.

## What the dialects write

| | Snowflake | BigQuery | Databricks | Teradata | OpenEdge | FileMaker | Exasol | Ingres |
|---|---|---|---|---|---|---|---|---|
| quotes | `"`, folded upper | `` ` `` | `` ` `` | `"` | `"` | `"` | `"`, folded upper | `"` |
| paging | `LIMIT n OFFSET m` | `LIMIT n OFFSET m` | `LIMIT n OFFSET m` | `TOP offset+n`, the first rows dropped in PHP | `OFFSET m ROWS FETCH NEXT n ROWS ONLY` | same | `LIMIT n OFFSET m` | `OFFSET m FETCH FIRST n ROWS ONLY` |
| text escaping | backslash | backslash | backslash | doubled quote | doubled quote | doubled quote | doubled quote | doubled quote |
| tables | `information_schema` | `<dataset>.INFORMATION_SCHEMA` | `information_schema`, else `SHOW TABLES` | `DBC.TablesV` | `SYSPROGRESS.SYSTABLES` (PUB) | `FileMaker_BaseTables`, else `FileMaker_Tables` | `EXA_ALL_TABLES` | `iitables` |
| counted key | `AUTOINCREMENT` | none | `GENERATED BY DEFAULT AS IDENTITY` | identity column | none | none | `IDENTITY` | identity column, `LAST_IDENTITY()` |
| primary key | yes (not enforced) | `NOT ENFORCED` | none | yes | yes | yes | yes | yes |
| secondary indexes | none | none | none | yes | yes | `CREATE INDEX ON t.c` | none | yes |
| transactions | yes | none (each statement alone) | none | yes (ANSI mode) | yes | none | yes | yes |
| upsert (`sqlUpsert()`) | `MERGE` | `MERGE` | `MERGE` | `MERGE` | not supported | not supported | `MERGE` | `MERGE` |
| `sqlGroupConcat()` | `LISTAGG` | `STRING_AGG` | `collect_list` (sorted by value if an order is asked for) | not supported | not supported | not supported | `GROUP_CONCAT` | not supported |
| unix time | `DATE_PART(EPOCH_SECOND, ...)` | `UNIX_SECONDS()` | `unix_timestamp()` | not supported | not supported | not supported | `POSIX_TIME()` | not supported |

"Not supported" means the helper throws `expDBUnsupportedException`, so the caller does the work in PHP. Snowflake and
Exasol store unquoted names in upper case. The driver quotes lower-case names in their upper-case form and gives
column names back in lower case, so code written for the other engines works on them unchanged.

## Importing tables

```bash
./console exp:odbc:import --source=warehouse --list
./console exp:odbc:import --source=warehouse --tables=orders,customers --prefix=wh_
./console exp:odbc:import --source=warehouse --tables=orders --keys=orders:order_id --prefix=wh_ --apply
./console exp:odbc:import --source=warehouse --connection=archive --mode=replace --apply --format=json
```

The import reads the source's catalogue (or the driver's `SQLColumns`), makes the tables on the target with the
target's types, and copies the rows in batches of 500. It runs the same way as [`exp:access:import`](ms-access-support.md):
without `--apply` it only shows the plan, and the modes are `create`, `append` and `replace`. The warehouses enforce no
keys, so the new tables have no primary key unless `--keys` names one. Date and time values arrive as text
(`Y-m-d H:i:s`), and binary values arrive as base64 text.

## Limits

- No site database on these platforms, and no DFS cluster backend.
- BigQuery, Databricks and FileMaker have no transactions over ODBC: `begin()` and `commit()` do nothing, and every
  statement counts on its own.
- BigQuery charges per byte scanned, and its DML has quotas. Import from it rather than writing to it row by row.
- Teradata has no `OFFSET`. Deep pages read `TOP offset+limit` rows and drop the first ones.
- OpenEdge SQL only sees the tables that the SQL broker exposes, in the schema `PUB`.
- FileMaker's SQL has no defaults in `CREATE TABLE`, and its table occurrences are not base tables.
