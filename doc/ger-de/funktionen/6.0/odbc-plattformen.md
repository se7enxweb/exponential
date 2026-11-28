# ODBC-Plattformen: Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres

Diese Seite ist für Administratoren, die Daten aus einem Analyse-Warehouse oder einer Geschäftsdatenbank in
Exponential lesen oder dort Datentabellen führen wollen. Ab 6.0.15 kennt der [generische ODBC-Treiber](odbc-datenbanktreiber.md)
acht weitere Plattformen als Dialekte, jeweils über den ODBC-Treiber des Herstellers.

**Wofür sie hier da sind:** Verbindungen der [Datentabellen](datentabellen.md) (testen, Tabellen auflisten, beschreiben,
abfragen, Tabellen anlegen und füllen) und `exp:odbc:import`, das ihre Tabellen in die Datenbank der Site oder in eine
andere Verbindung kopiert. **Keine Site-Datenbanken:** Warehouses sind nicht für die vielen kleinen Transaktionen
einer Site gebaut.

**Stand: geschrieben, im Test.** Das SQL jedes Dialekts prüfen Tests ohne Datenbank
(`tests/tests/lib/ezdb/odbc/expODBCPlatformsTest.php`). Tests gegen echte Server laufen noch. Solange es nicht anders
dasteht, gilt eine Plattform als nicht gegen einen Server getestet.

## Eine Verbindung

Den ODBC-Treiber des Herstellers auf dem Webserver installieren (unter Linux mit unixODBC). PHP braucht `pdo_odbc` oder
die Erweiterung `odbc`. Dann unter Setup > Datentabellen > Verbindungen eine Verbindung anlegen oder in `datatable.ini`
eintragen:

```ini
[Connection_warehouse]
Engine=snowflake
Server=acme-xy12345.snowflakecomputing.com
Database=SALES
User=EXP_READER
Secret=env:SNOWFLAKE_PASSWORD
ConnectionString=Warehouse=COMPUTE_WH;Schema=PUBLIC;Role=REPORTING
```

Die Engines heißen `snowflake`, `bigquery`, `databricks`, `teradata`, `openedge`, `filemaker`, `exasol` und `ingres`.
Jede ist die Engine `odbc` mit fest eingestelltem Dialekt. Die Optionen sind dieselben wie bei `odbc`: `ODBCDriver`,
`ODBCDataSourceName`, `ConnectionString` (ein Schlüsselwort hier ersetzt die Vorgabe der Plattform) und `Layer`.

## Je Plattform

| Plattform | Treibername (Vorgabe) | Server / Port / Database werden zu | Vorgaben | Selbst ergänzen |
|---|---|---|---|---|
| Snowflake | `SnowflakeDSIIDriver` | `Server` (Account-Host) / `Port` / `Database` | keine | `Warehouse=`, `Schema=`, `Role=` |
| Google BigQuery | `Simba ODBC Driver for Google BigQuery` | `Catalog` (Projekt) / keiner / `DefaultDataset` | `SQLDialect=1` | Dienstkonto: `OAuthMechanism=0;Email=...;KeyFilePath=...`. User und Secret leer lassen |
| Databricks | `Simba Spark ODBC Driver` | `Host` / `Port` (443) / `Schema` | `SSL=1;ThriftTransport=2;AuthMech=3;SparkServerType=3` | `HTTPPath=/sql/1.0/warehouses/<id>`, eventuell `Catalog=`. User `token`, Secret: ein Zugriffstoken |
| Teradata Vantage | `Teradata Database ODBC Driver 20.00` | `DBCName` / `TDMSTPortNumber` (1025) / `Database` | `CharacterSet=UTF8;SessionMode=ANSI` | bei Bedarf `MechanismName=` |
| Progress OpenEdge | `Progress OpenEdge 12.8 Driver` | `HostName` / `PortNumber` / `DatabaseName` | `DefaultSchema=PUB` | der SQL-Broker muss laufen |
| Claris FileMaker Server | `FileMaker ODBC` | `Server` / `Port` (2399) / `Database` (Datei ohne `.fmp12`) | keine | ODBC/JDBC in der Admin Console einschalten; Konto mit dem Recht `fmxdbc` |
| Exasol | `EXAODBC` (Linux) / `EXASolution Driver` (Windows) | `EXAHOST=host:port` (8563) / keiner / `EXASCHEMA` | keine (der Treiber spricht UTF-8; `ENCODING=UTF-8` lehnt Treiber 25.2 als Syntaxfehler ab) | TLS: `FINGERPRINT=` |
| Actian Ingres | `Ingres` | `Server` (`@host,tcp_ip,II` oder ein vnode) / keiner / `Database` | keine | Installationskennung, wenn nicht `II` |

## Was die Dialekte schreiben

Paging: `LIMIT n OFFSET m` (Snowflake, BigQuery, Databricks, Exasol). `OFFSET m ROWS FETCH NEXT n ROWS ONLY`
(OpenEdge, FileMaker). `OFFSET m FETCH FIRST n ROWS ONLY` (Ingres). `TOP offset+n` bei Teradata, wobei die ersten
Zeilen in PHP verworfen werden.

Text wird bei Snowflake, BigQuery und Databricks mit Backslash maskiert, bei den übrigen Plattformen durch ein
verdoppeltes Anführungszeichen. Snowflake und Exasol speichern unquotierte Namen in Großbuchstaben. Der Treiber
quotiert sie deshalb in dieser Form und liefert Spaltennamen klein zurück.

`sqlUpsert()` schreibt `MERGE`, außer bei OpenEdge und FileMaker. Gruppenverkettung und Unix-Zeit gibt es dort, wo die
Plattform sie hat, sonst wirft der Helfer `expDBUnsupportedException`. BigQuery, Databricks und FileMaker haben über
ODBC keine Transaktionen.

## Tabellen importieren

```bash
./console exp:odbc:import --source=warehouse --list
./console exp:odbc:import --source=warehouse --tables=orders --keys=orders:order_id --prefix=wh_ --apply
```

Der Import funktioniert wie [`exp:access:import`](ms-access-unterstuetzung.md): Ohne `--apply` zeigt er nur den Plan,
die Modi sind `create`, `append` und `replace`. Ein Primärschlüssel entsteht nur mit `--keys`. Datumswerte kommen als
Text an (`Y-m-d H:i:s`), Binärdaten als Base64.

## Die Java-Datenbanken: H2, HyperSQL, Apache Derby

H2, HyperSQL (HSQLDB) und Apache Derby sind in Java geschriebene Datenbanken. Sie haben JDBC-Treiber, aber keine
eigenen ODBC-Treiber, daher erreicht Exponential sie über eine Brücke. Sie sind drei weitere Dialekte des ODBC-Treibers,
mit den Engines `h2`, `hsqldb` und `derby`, für Datentabellen und `exp:odbc:import`. Keine Site-Datenbanken.

| | H2 | HyperSQL | Apache Derby |
|---|---|---|---|
| Server | `org.h2.tools.Server -pg` (PostgreSQL-Protokoll, Port 5435) | `org.hsqldb.server.Server` (Port 9001) | `NetworkServerControl start` (DRDA, Port 1527) |
| Standardtreiber | `PostgreSQL Unicode` (psqlODBC, Debian `odbc-postgresql`) | `PostgreSQL Unicode` | `IBM DB2 ODBC DRIVER` (IBM Data Server Driver for ODBC and CLI) |
| Schlüsselwörter | `Server` / `Port` / `Database` | `Server` / `Port` / `Database` | `Hostname` / `Port` / `Database` |
| ergänzt | `UseServerSidePrepare=0;BoolsAsChar=0` | `UseServerSidePrepare=0` | `Protocol=TCPIP` |
| Seiten | `OFFSET m ROWS FETCH NEXT n ROWS ONLY` | ebenso | ebenso |
| Zählschlüssel | `GENERATED BY DEFAULT AS IDENTITY` | ebenso, `CALL IDENTITY()` | ebenso, `IDENTITY_VAL_LOCAL()` |
| Upsert | `MERGE` | nicht unterstützt | nicht unterstützt (Derbys `MERGE` nimmt nur eine Tabelle als Quelle) |
| `sqlGroupConcat()` | `LISTAGG` | `GROUP_CONCAT` | nicht unterstützt |
| Unix-Zeit | `EXTRACT(EPOCH ...)`, `DATEADD()` | `UNIX_TIMESTAMP()`, `TIMESTAMP()` | nicht unterstützt |

Namen werden bei allen dreien in Großbuchstaben gefaltet. Eine Derby-Datenbank lässt sich über DRDA nicht anlegen;
einmal vorher über JDBC anlegen (`ij`: `connect 'jdbc:derby://host:1527/crm;create=true';`).

Jede der drei ist auch über eine kommerzielle ODBC-JDBC-Brücke (Easysoft, OpenLink) erreichbar, die ihren JDBC-Treiber
lädt: die Brücke als ODBC-Treiber der Verbindung (`odbc_driver`), ihre Schlüsselwörter in `connection_string`.

```ini
[Connection_crm]
Name=CRM (H2)
Engine=h2
Server=h2.example.com
Port=5435
Database=crm
User=sa
Secret=env:CRM_H2_PASSWORD
```

**Stand: geschrieben, noch nicht gegen einen Server getestet.** Der GitHub-Workflow `odbc-java-databases` führt die
Live-Tests der Plattformen gegen jede in einem Java-Container aus. Ob psqlODBC mit den PostgreSQL-Servern von H2 und
HyperSQL und IBMs Treiber mit Derbys DRDA zurechtkommt, entscheiden diese Läufe.

## Grenzen

- Keine Site-Datenbank und kein DFS-Cluster auf diesen Plattformen.
- BigQuery rechnet nach gelesenen Bytes ab. Lieber von dort importieren als Zeile für Zeile hineinschreiben.
- Teradata hat kein `OFFSET`.
- OpenEdge zeigt nur die Tabellen im Schema `PUB`.
- FileMaker kennt keine Vorgabewerte in `CREATE TABLE`.
