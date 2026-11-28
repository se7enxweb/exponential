# ODBC-Plattformen: Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres

Diese Seite ist für Administratoren, die Daten aus einem Analyse-Warehouse oder einer Geschäftsdatenbank in
Exponential lesen oder dort Datentabellen führen wollen. Ab 6.0.15 kennt der [generische ODBC-Treiber](odbc-datenbanktreiber.md)
acht weitere Plattformen als Dialekte, jeweils über den ODBC-Treiber des Herstellers.

**Wofür sie hier da sind:** Verbindungen der [Datentabellen](datentabellen.md) (testen, Tabellen auflisten, beschreiben,
abfragen, Tabellen anlegen und füllen) und `exp:odbc:import`, das ihre Tabellen in die Datenbank der Site oder in eine
andere Verbindung kopiert. **Keine Site-Datenbanken:** Warehouses sind nicht für die vielen kleinen Transaktionen
einer Site gebaut.

**Stand.** Das SQL jedes Dialekts prüfen Tests ohne Datenbank (`tests/tests/lib/ezdb/odbc/expODBCPlatformsTest.php`).
Gegen Server gemessen am 28.11.2026 im GitHub-Workflow „ODBC platforms“ (`.github/workflows/odbc-platforms.yml`, die
Live-Tests `tests/tests/lib/ezdb/odbc/live/expODBCPlatformsLiveTest.php`: verbinden, eine Datentabellen-Verbindung,
Zeilen und Seiten, Text, Upsert, ein Import):

| Plattform | Server | ODBC-Treiber | Ergebnis |
|---|---|---|---|
| Exasol | Exasol 2026.1.2 (`exasol/docker-db`) | Exasol ODBC 25.2.3 | Datentabellen und Import: 6 Tests, 39 Zusicherungen, über PDO_ODBC und PHPs odbc-Erweiterung |
| Databricks (der Dialekt) | Apache-Spark-3.5.3-Thrift-Server | Simba Spark ODBC 2.9.1 (der Treiber von Databricks) | Datentabellen und Import über PHPs odbc-Erweiterung: 6 Tests, 36 Zusicherungen; `MERGE` braucht Delta-Tabellen, die ein einfacher Spark-Server nicht hat, daher wird der Upsert-Test dort übersprungen. Unter PDO_ODBC bringt der Treiber PHP zum Absturz (Speicherzugriffsfehler): die odbc-Erweiterung nehmen |
| Snowflake, BigQuery, Databricks SQL Warehouse | keiner: jede braucht ein Konto | | nicht gegen einen Server getestet |
| Teradata, OpenEdge, FileMaker, Ingres | keiner: Lizenzen oder registrierte Downloads | | nicht gegen einen Server getestet |

Zwei Dinge fanden sich dabei: Exasols Treiber 25.2 lehnt `ENCODING=UTF-8` in der Verbindungszeichenfolge als
Syntaxfehler ab (der Dialekt setzt es nicht mehr; der Treiber spricht UTF-8), und der Simba-Spark-Treiber braucht die
odbc-Erweiterung.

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

## Grenzen

- Keine Site-Datenbank und kein DFS-Cluster auf diesen Plattformen.
- BigQuery rechnet nach gelesenen Bytes ab. Lieber von dort importieren als Zeile für Zeile hineinschreiben.
- Teradata hat kein `OFFSET`.
- OpenEdge zeigt nur die Tabellen im Schema `PUB`.
- FileMaker kennt keine Vorgabewerte in `CREATE TABLE`.
