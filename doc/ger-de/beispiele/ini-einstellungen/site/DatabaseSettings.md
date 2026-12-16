---
title: site.ini [DatabaseSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseSettings] in site.ini: SQLitePragmas, SQLiteTransactionWait, SQLiteCLITransactionWait, SQLiteBusyTimeout, SQLiteCLIBusyTimeout, SQLiteEncryptionKey, SQLiteLockDirectory, DatabaseImplementation ..."
keywords: Einstellung, site.ini, DatabaseSettings, INI, setting, SQLitePragmas, SQLiteTransactionWait, SQLiteCLITransactionWait, SQLiteBusyTimeout, SQLiteCLIBusyTimeout, SQLiteEncryptionKey, SQLiteLockDirectory, DatabaseImplementation, Server, Port, User, Password, Database, UseSlaveServer, SlaveServerStatusCheck, SlaveServerConnectionName, SlaveServerMaxLag, SignedInReadsReplica, SignedInPrimaryStickySeconds, SlaveServerCatchUp, SlaveServerCatchUpWait, ConnectRetries, Charset, UseBuiltinEncoding, Socket, QueryAnalysisOutput, SQLOutput, SlowQueriesOutput, DebugTransactions, InListChunkSize
type: generated
generated: exp:help:examples
---
# site.ini [DatabaseSettings]

Der Block `[DatabaseSettings]` von `settings/site.ini`, mit 37 Einstellung(en).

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

## SQLiteEncryptionKey

> SQLCipher (eine verschlüsselte SQLite-Datei): wo der Schlüssel liegt, nie der Schlüssel selbst.  
> env:NAME (eine Umgebungsvariable von PHP), file:/path (ihre erste Zeile),  
> secret:NAME (secrets.ini \[SecretSettings\] Secrets\[NAME\]) oder x'<64 hex>'.  
> Braucht das sqlite3 von PHP gegen SQLCipher gelinkt (PRAGMA cipher\_version antwortet);  
> mit einem einfachen SQLite öffnet die Website die Datei nicht. Leer: nicht verschlüsselt.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLiteEncryptionKey=
*/ ?>
```

## SQLiteLockDirectory

> Das Verzeichnis der Sperrdateien des Schreib-Gates (<database>.writer-lock und  
> .writer-queue). Leer: neben der Datenbank. Für eine Datenbank in einem LiteFS-  
> Mount setzen (der Mount enthält nur Datenbanken), z. B. var/sqlite-locks.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SQLiteLockDirectory=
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
> Seit 6.0.15 läuft eine Anweisung nur dann auf dem Replikat, wenn sie ein einfaches SELECT ist, keine Transaktion offen ist,  
> früher in der Anfrage nichts geschrieben wurde (der erste Schreibvorgang bindet den Rest an den Primärserver), die  
> Anfrage eine anonyme GET- oder HEAD-Webanfrage ist (Cronjobs, Skripte, POST und angemeldete Benutzer verwenden den  
> Primärserver, siehe SignedInReadsReplica) und das Replikat aktuell ist; jeder Fehler dort führt die Anweisung auf  
> dem Primärserver aus.  
> PostgreSQL, MySQL/MariaDB und Oracle (ezoracle); SQLite ignoriert die Einstellung (eine Datei, kein Replikat).  
> MySQL/MariaDB und Oracle: ob der Status des Replikats geprüft wird (enabled) oder ihm vertraut wird (disabled)  
> MariaDB mit benannten Replikationsverbindungen (Multi-Source, CHANGE MASTER 'name' TO ...): Hat SHOW  
> REPLICA STATUS keine Zeile, wird SHOW ALL REPLICAS STATUS gelesen. Ohne das Privileg REPLICA MONITOR (MariaDB) oder  
> REPLICATION CLIENT kann der Status nicht gelesen werden: Die Anfrage liest den Primärserver, und die Debug-  
> Ausgabe sagt, warum.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerStatusCheck=enabled
*/ ?>
```

## SlaveServerConnectionName

> MySQL/MariaDB: die Replikationsverbindung (MariaDB Connection\_name, MySQL Channel\_Name), deren Status  
> entscheidet. Leer: die Standardverbindung, andernfalls muss jede benannte Verbindung lesbar sein.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerConnectionName=
*/ ?>
```

## SlaveServerMaxLag

> MySQL/MariaDB und Oracle: die meisten Sekunden, die das Replikat hinter seinem Primärserver liegen darf, um gelesen zu werden  

Standard: `0`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerMaxLag=0
*/ ?>
```

## SignedInReadsReplica

> MySQL/MariaDB und PostgreSQL: ob GET- und HEAD-Anfragen angemeldeter Benutzer ebenfalls das Replikat lesen.  
> Nur zusammen mit SlaveServerCatchUp (jede Anfrage wartet, bis das Replikat angewendet hat, was der  
> Primärserver bei ihrem Beginn committet hatte, sonst liest sie den Primärserver) und einer GTID-/WAL-Position, auf die gewartet  
> werden kann. Nie POST, Transaktionen, Schreibvorgänge oder Code, der nach dem Primärserver fragt. Eine Sitzung, die geschrieben hat, liest  
> den Primärserver für SignedInPrimaryStickySeconds (in der Sitzung festgehalten, kein Cookie); ihre Anweisungen, bevor  
> die Sitzung geladen ist, laufen auf dem Primärserver.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SignedInReadsReplica=disabled
*/ ?>
```

## SignedInPrimaryStickySeconds

> Sekunden, die eine angemeldete Sitzung den Primärserver liest, nachdem sie geschrieben hat (Buchführung über Sitzung und Besuch zählt  
> nicht); 0: nur das Aufholen hält sie konsistent  

Standard: `10`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SignedInPrimaryStickySeconds=10
*/ ?>
```

## SlaveServerCatchUp

> MySQL/MariaDB: Das Replikat muss die GTID-Position des Primärservers vom Beginn der  
> Anfrage angewendet haben (eine Bearbeitung ist sofort sichtbar, auf jedem Knoten); PostgreSQL: Der Standby muss die  
> WAL-Position des Primärservers (pg\_current\_wal\_lsn()) vom Beginn der Anfrage wiedergegeben haben; Oracle:  
> STANDBY\_MAX\_DATA\_DELAY auf dem Standby  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerCatchUp=enabled
*/ ?>
```

## SlaveServerCatchUpWait

> MariaDB und PostgreSQL: wie lange (ms) die erste Anweisung wartet, bis das Replikat diese Position erreicht  

Standard: `100`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
SlaveServerCatchUpWait=100
*/ ?>
```

## ConnectRetries

> Wie oft neu verbunden wird, wenn die erste Verbindung scheitert  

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

> Alias für Implementierungen  
> Datenbanken des MongoDB-Wire-Protokolls (expMongoDB mit dem Profil der Datenbank, expMongoWireProfile; Einstellungen  
> in \[MongoWireSettings\]): FerretDB, Amazon DocumentDB, Azure Cosmos DB for MongoDB (Request Units und vCore)  
> Spaltenorientierte Datenbanken: MonetDB (eine ganze Website; \[MonetDBSettings\]) und ClickHouse (nur Datentabellen und Importe;  
> \[ClickHouseSettings\])  
> Datenbanken des PostgreSQL-Wire-Protokolls (expPostgreSQLWireDB; Einstellungen in \[PostgreSQLWireSettings\])  
> PostgreSQL mit einer eigenen Erweiterung (Website-Datenbanken): AlloyDB (Omni), TimescaleDB, Citus (Azure Cosmos DB for  
> PostgreSQL ist Citus)  
> Analyse- und Streaming-Datenbanken des Protokolls (Datentabellen-Verbindungen, keine Website-Datenbank)  
> Apache Cassandra und ScyllaDB (expCassandraDB, expScyllaDB; Einstellungen in \[CassandraSettings\]): eine Datentabellen-Verbindung und  
> eine Importquelle, keine Website-Datenbank  
> libSQL und Turso über HTTP (expLibSQLDB, der SQLite-Treiber mit einem entfernten Transport; Einstellungen in \[LibSQLSettings\])  
> rqlite (verteiltes SQLite über Raft, seine HTTP-API) und Cloudflare D1 (seine REST-API): der SQLite-Treiber mit ihren  
> eigenen Transporten; keiner hat interaktive Transaktionen (Einstellungen in \[RqliteSettings\] und \[LibSQLSettings\])  
> Dokumentdatenbanken: Couchbase über SQL++ (expCouchbaseDB, \[CouchbaseSettings\]), Apache CouchDB über seine HTTP-  
> API (expCouchDBDB, \[CouchDBSettings\]): Datentabellen-Verbindungen und Importquellen, siehe ihre Treiberseiten  
> Graph- und Multi-Model-Datenbanken über HTTP (expGraphDB: das SQL wird so beantwortet, wie der CouchDB-Treiber es beantwortet): Neo4j  
> (\[Neo4jSettings\]), Amazon Neptune (\[NeptuneSettings\]), ArangoDB (\[ArangoDBSettings\]), SurrealDB (\[SurrealDBSettings\]);  
> Datentabellen-Verbindungen und Importquellen, siehe doc/eng-us/features/6.0/graph-databases.md  

Standard: ein Hash mit 96: `mysql=eZMySQLiDB`, `mysqli=eZMySQLiDB`, `postgresql=eZPostgreSQLDB`, `ezmysql=eZMySQLiDB`, `ezmysqli=eZMySQLiDB`, `ezpostgresql=eZPostgreSQLDB`, `pgsql=eZPostgreSQLDB`, `sqlite3=eZSQLite3DB`, `mongodb=expMongoDB`, `ferretdb=expFerretDB`, `ferret=expFerretDB`, `documentdb=expDocumentDB` ....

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
ImplementationAlias[ferretdb]=expFerretDB
ImplementationAlias[ferret]=expFerretDB
ImplementationAlias[documentdb]=expDocumentDB
ImplementationAlias[docdb]=expDocumentDB
ImplementationAlias[cosmosdb]=expCosmosMongoDB
ImplementationAlias[cosmos]=expCosmosMongoDB
ImplementationAlias[cosmosdbvcore]=expCosmosVCoreDB
ImplementationAlias[cosmosvcore]=expCosmosVCoreDB
ImplementationAlias[sqlserver]=expSQLServerDB
ImplementationAlias[mssql]=expSQLServerDB
ImplementationAlias[sqlsrv]=expSQLServerDB
# ... 76 weitere in der ausgelieferten Datei
*/ ?>
```

## MongoSQLFallback

> Nur MongoDB (expMongoDB): Ein SELECT, das der Adapter nicht in MongoDB-Operationen umwandeln kann  
> (Joins, GROUP BY mit HAVING, UNION, abgeleitete Tabellen), läuft auf einer SQLite-Kopie im Speicher  
> der Sammlungen, die es nennt, sodass es die Antwort liefert, die MySQL, PostgreSQL und SQLite liefern,  
> statt eines leeren Ergebnisses. Braucht die sqlite3-Erweiterung von PHP; disabled = das leere Ergebnis  
> und eine Warnung "MONGO TODO", wie vor 6.0.15.  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
MongoSQLFallback=enabled
*/ ?>
```

## MongoSQLFallbackMaxRows

> Eine Sammlung mit mehr Dokumenten als diesen wird nicht kopiert: Die Anweisung wird abgelehnt.  

Standard: `200000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/site.ini.append.php
[DatabaseSettings]
MongoSQLFallbackMaxRows=200000
*/ ?>
```

## MongoSQLFallbackLifetime

> Sekunden, die eine Kopie weiter antwortet, wenn dazwischen kein Schreibvorgang über den Adapter lief.  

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
