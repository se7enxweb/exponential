---
title: site.ini [DatabaseSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseSettings] in site.ini: SQLitePragmas, SQLiteTransactionWait, SQLiteCLITransactionWait, SQLiteBusyTimeout, SQLiteCLIBusyTimeout, DatabaseImplementation, Server, Port ..."
keywords: Einstellung, site.ini, DatabaseSettings, INI, setting, SQLitePragmas, SQLiteTransactionWait, SQLiteCLITransactionWait, SQLiteBusyTimeout, SQLiteCLIBusyTimeout, DatabaseImplementation, Server, Port, User, Password, Database, UseSlaveServer, SlaveServerStatusCheck, SlaveServerMaxLag, SlaveServerCatchUp, SlaveServerCatchUpWait, ConnectRetries, Charset, UseBuiltinEncoding, Socket, QueryAnalysisOutput, SQLOutput, SlowQueriesOutput, DebugTransactions, InListChunkSize, InListChunkSizes, ImplementationAlias, MongoSQLFallback, MongoSQLFallbackMaxRows, MongoSQLFallbackLifetime
type: generated
generated: exp:help:examples
---
# site.ini [DatabaseSettings]

Der Block `[DatabaseSettings]` von `settings/site.ini`, mit 32 Einstellung(en).

Bearbeiten Sie `settings/site.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/site.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/site.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/site.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## SQLitePragmas

> Nur SQLite (DatabaseImplementation=sqlite3): die PRAGMAs der Verbindung, eines  
> pro Zeile als name=value, über den Standards des Treibers:  
>   synchronous=NORMAL     mit WAL weiterhin absturzsicher; FULL synchronisierte jeden Commit  
>   cache\_size=-65536      64 MB Seiten-Cache (Standard von SQLite ist 2 MB)  
>   mmap\_size=268435456    die Datei über 256 MB eingeblendeten Speicher lesen  
>   temp\_store=MEMORY      Sortierungen und temporäre Tabellen im Speicher  
>   busy\_timeout           SQLiteBusyTimeout / SQLiteCLIBusyTimeout unten; eine  
>                          Zeile busy\_timeout=<ms> hier gewinnt weiterhin gegen beide  
> Führen Sie nach einer Installation php bin/php/ezexec.php mit einem ANALYZE-Skript (oder sqlite3 <file> ANALYZE) aus,  
> damit der Abfrageplaner Statistiken hat.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
# ein leeres "SQLitePragmas[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
SQLitePragmas[]
*/ ?>
```

## SQLiteTransactionWait

> Nur SQLite: wie viele Sekunden eine Transaktion (ein Veröffentlichen, ein Speichern) zu ihrem  
> Beginn auf die anderen Schreiber vor ihr wartet, eingereiht in <database>.writer-lock  
> neben der Datenbankdatei, bevor sie aufgibt. Dort zu warten ist sicher: Die  
> Transaktion hat noch nichts geschrieben, und sobald sie begonnen hat, kann sie nicht mehr  
> an einer Sperre scheitern. Halten Sie den Wert unter dem Anfrage-Timeout des Webservers, sonst wird die Anfrage  
> beendet, bevor der Treiber "database is busy" melden kann: Velocity beendet eine  
> Anfrage nach seiner Engine-Einstellung Q.webserver.requestTimeout, 30 s, sofern nicht  
> geändert (der Client erhält 504), daher hier 25; unter PHP-FPM ist die Grenze  
> request\_terminate\_timeout des Pools. Erhöhen Sie beide gemeinsam.  

Standard: `25`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLiteTransactionWait=25
*/ ?>
```

## SQLiteCLITransactionWait

> Nur SQLite: dasselbe Warten auf der Kommandozeile (Cronjobs, Importe, Skripte),  
> in Sekunden. Dort wartet niemand auf eine Seite, also wartet ein Cronjob auf die Schreibvorgänge eines langen  
> Imports, statt mit „A database transaction in  
> Exponential failed“ abzubrechen.  

Standard: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLiteCLITransactionWait=300
*/ ?>
```

## SQLiteBusyTimeout

> Nur SQLite: wie viele Millisekunden eine einzelne Anweisung außerhalb einer Transaktion  
> (ein INSERT eines Links, ein UPDATE eines Cronjobs) auf das Ende eines anderen Schreibvorgangs wartet,  
> bevor sie mit „database is busy: the statement waited N s“ scheitert. Sie  
> reiht sich an derselben <database>.writer-lock ein wie eine Transaktion, und eine Sperre, die SQLite  
> sofort meldet, wird innerhalb dieser Zeit erneut versucht. SQLiteBusyTimeout gilt für  
> Webanfragen (PHP-FPM, Velocity), SQLiteCLIBusyTimeout für die Kommandozeile.  

Standard: `5000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLiteBusyTimeout=5000
*/ ?>
```

## SQLiteCLIBusyTimeout

Standard: `30000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLiteCLIBusyTimeout=30000
*/ ?>
```

## DatabaseImplementation

Standard: `ezmysqli`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
DatabaseImplementation=ezmysqli
*/ ?>
```

## Server

Standard: `localhost`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Server=localhost
*/ ?>
```

## Port

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Port=
*/ ?>
```

## User

Standard: `root`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
User=root
*/ ?>
```

## Password

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Password=
*/ ?>
```

## Database

Standard: `nextgen`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Database=nextgen
*/ ?>
```

## UseSlaveServer

> Slave-Server aktivieren  
> Die Slave-Server werden nur für lesende Abfragen verwendet  
> Nützlich in lastverteilten Umgebungen  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
UseSlaveServer=disabled
*/ ?>
```

## SlaveServerStatusCheck

> SlaveServerArray\[\]=localhost  
> SlaveServerPort\[\]=  
> SlaverServerUser\[\]=nextgen  
> SlaverServerPassword\[\]=nextgen  
> SlaverServerDatabase\[\]=nextgen  
> Since 6.0.15 a statement runs on the replica only when it is a plain SELECT, no transaction is open,  
> nothing was written earlier in the request (the first write pins the rest of it to the primary), the  
> request is an anonymous GET or HEAD web request (cronjobs, scripts, POST and signed-in users always use  
> the primary) and the replica is current; any error there runs the statement on the primary.  
> PostgreSQL, MySQL/MariaDB and Oracle (ezoracle); SQLite ignores the setting (one file, no replica).  
> MySQL/MariaDB and Oracle: whether the replica's status is checked (enabled), or trusted (disabled)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerStatusCheck=enabled
*/ ?>
```

## SlaveServerMaxLag

> MySQL/MariaDB and Oracle: the most seconds the replica may be behind its primary to be read  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerMaxLag=0
*/ ?>
```

## SlaveServerCatchUp

> MySQL/MariaDB: the replica must have applied the primary's GTID position of the start of the  
> request (an edit is seen at once, on every node); Oracle: STANDBY\_MAX\_DATA\_DELAY on the standby  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerCatchUp=enabled
*/ ?>
```

## SlaveServerCatchUpWait

> MariaDB: how long (ms) the first statement waits for the replica to reach that position  

Standard: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerCatchUpWait=100
*/ ?>
```

## ConnectRetries

> The number of times to reconnect if the first fails  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
ConnectRetries=0
*/ ?>
```

## Charset

> Der Zeichensatz für die Datenbankverbindung  
> Wenn leer, wird der in i18n.ini gesetzte Zeichensatz verwendet,  
> was oft die vernünftigste Einstellung ist.  

Standard: `utf-8`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Charset=utf-8
*/ ?>
```

## UseBuiltinEncoding

> Wenn möglich die Routinen der Datenbank für die Zeichensatzumwandlung verwenden  

Standard: `true`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
UseBuiltinEncoding=true
*/ ?>
```

## Socket

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Socket=disabled
*/ ?>
```

## QueryAnalysisOutput

> Steuert, ob die Abfragen für die Debug-Ausgabe  
> analysiert werden (erfordert SQLOutput=enabled)  
> HINWEIS: Funktioniert derzeit nur mit MySQL.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
QueryAnalysisOutput=disabled
*/ ?>
```

## SQLOutput

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLOutput=disabled
*/ ?>
```

## SlowQueriesOutput

> Ist diese Einstellung größer als 0, werden Abfragen nur dann in der  
> SQLOutput angezeigt, wenn ihre Ausführung länger als <setting> Millisekunden dauerte.  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlowQueriesOutput=0
*/ ?>
```

## DebugTransactions

> Wenn aktiviert, speichert das System Stacktraces für alle begin/commit im  
> System. Werden unausgeglichene verschachtelte Transaktionen erkannt, gibt es  
> alle begin/commit mit der Stelle, an der sie auftraten, als tiefen Baum aus.  
> Mit diesem Baum lässt sich der Code debuggen und das fehlende commit finden.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
DebugTransactions=disabled
*/ ?>
```

## InListChunkSize

> Wie viele Werte höchstens in eine IN-Liste kommen, wenn Code über expDBInList  
> nach einer Menge von IDs beliebiger Größe fragt (Rollenzuweisungen,  
> Benutzergruppen, Knoten eines Teilbaums, Objekte einer Löschung ...): Eine  
> größere Menge wird in mehreren Anweisungen abgefragt, eine je Liste, und die  
> Zeilen werden zusammengeführt. Eine Anweisung mit Zehntausenden IDs schlägt  
> fehl oder wird langsam: Oracle nimmt höchstens 1000 Werte je IN-Liste  
> (ORA-01795, ORA-00913), MySQL und MariaDB lehnen eine Anweisung über  
> max\_allowed\_packet ab, SQLite eine über SQLITE\_MAX\_SQL\_LENGTH (1 MB in der  
> Voreinstellung), und PostgreSQL plant eine lange Liste langsam. 1000 IDs sind  
> etwa 10 KB SQL, weit innerhalb jeder Grenze.  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
InListChunkSize=1000
*/ ?>
```

## InListChunkSizes

> Dasselbe je Datenbank, unter dem Namen, den der Treiber nennt (mysql,  
> postgresql, sqlite, oracle, mongo, pdo\_<treiber>); eine nicht genannte  
> Datenbank verwendet InListChunkSize. Oracle nimmt nie mehr als 1000, was  
> immer hier steht. Zum Beispiel InListChunkSizes\[postgresql\]=5000 in einem  
> Override.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
# ein leeres "InListChunkSizes[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
InListChunkSizes[]
*/ ?>
```

## ImplementationAlias

> Alias for implementations  
> Columnar databases: MonetDB (a whole site; \[MonetDBSettings\]) and ClickHouse (data tables and imports only;  
> \[ClickHouseSettings\])  
> Databases of the PostgreSQL wire protocol (expPostgreSQLWireDB; settings in \[PostgreSQLWireSettings\])  
> PostgreSQL with an extension of its own (site databases): AlloyDB (Omni), TimescaleDB, Citus (Azure Cosmos DB for  
> PostgreSQL is Citus)  
> Analytical and streaming databases of the protocol (data table connections, not a site database)  
> Apache Cassandra and ScyllaDB (expCassandraDB, expScyllaDB; settings in \[CassandraSettings\]): a data table connection and  
> an import source, not a site database  
> libSQL and Turso over HTTP (expLibSQLDB, the SQLite driver with a remote transport; settings in \[LibSQLSettings\])  
> Document databases: Couchbase through SQL++ (expCouchbaseDB, \[CouchbaseSettings\]), Apache CouchDB through its HTTP  
> API (expCouchDBDB, \[CouchDBSettings\]): data table connections and import sources, see their driver pages  

Standard: ein Hash mit 74: `mysql=eZMySQLiDB`, `mysqli=eZMySQLiDB`, `postgresql=eZPostgreSQLDB`, `ezmysql=eZMySQLiDB`, `ezmysqli=eZMySQLiDB`, `ezpostgresql=eZPostgreSQLDB`, `pgsql=eZPostgreSQLDB`, `sqlite3=eZSQLite3DB`, `mongodb=expMongoDB`, `sqlserver=expSQLServerDB`, `mssql=expSQLServerDB`, `sqlsrv=expSQLServerDB` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
# ein leeres "ImplementationAlias[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
ImplementationAlias[]
ImplementationAlias[mysql]=eZMySQLiDB
ImplementationAlias[mysqli]=eZMySQLiDB
ImplementationAlias[postgresql]=eZPostgreSQLDB
ImplementationAlias[ezmysql]=eZMySQLiDB
ImplementationAlias[ezmysqli]=eZMySQLiDB
ImplementationAlias[ezpostgresql]=eZPostgreSQLDB
ImplementationAlias[pgsql]=eZPostgreSQLDB
ImplementationAlias[sqlite3]=eZSQLite3DB
ImplementationAlias[mongodb]=expMongoDB
ImplementationAlias[sqlserver]=expSQLServerDB
ImplementationAlias[mssql]=expSQLServerDB
ImplementationAlias[sqlsrv]=expSQLServerDB
ImplementationAlias[firebird]=expFirebirdDB
ImplementationAlias[fb]=expFirebirdDB
ImplementationAlias[db2]=expDb2DB
ImplementationAlias[ibm_db2]=expDb2DB
ImplementationAlias[informix]=expInformixDB
ImplementationAlias[ifx]=expInformixDB
ImplementationAlias[hana]=expHANADB
ImplementationAlias[saphana]=expHANADB
# ... 54 weitere in der ausgelieferten Datei
*/ ?>
```

## MongoSQLFallback

> MongoDB only (expMongoDB): a SELECT the adapter cannot turn into MongoDB operations  
> (joins, GROUP BY with HAVING, UNION, derived tables) runs on an in-memory SQLite copy  
> of the collections it names, so it gives the answer MySQL, PostgreSQL and SQLite give  
> instead of an empty result. Needs PHP's sqlite3 extension; disabled = the empty result  
> and a "MONGO TODO" warning, as before 6.0.15.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
MongoSQLFallback=enabled
*/ ?>
```

## MongoSQLFallbackMaxRows

> A collection with more documents than this is not copied: the statement is refused.  

Standard: `200000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
MongoSQLFallbackMaxRows=200000
*/ ?>
```

## MongoSQLFallbackLifetime

> Seconds a copy keeps answering when no write went through the adapter in between.  

Standard: `2`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
MongoSQLFallbackLifetime=2
*/ ?>
```

## UsePersistentConnection

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
UsePersistentConnection=disabled
*/ ?>
```

## Transactions

> Transaktionen verwenden, um die Integrität der Datenbank zu wahren.  
> MySQL braucht transaktionssichere Tabellen wie den Tabellen-Handler InnoDB.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
Transactions=enabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von site.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/site.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
