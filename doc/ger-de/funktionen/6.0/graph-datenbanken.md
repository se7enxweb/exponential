# Graphdatenbanken: Neo4j, Amazon Neptune, ArangoDB, SurrealDB

Diese Seite ist für Administratoren, deren Organisation Daten in einer Graph- oder Multi-Model-Datenbank hält und
diese Daten in Exponential haben will oder eine Datentabelle von Exponential dort halten will, und für Entwickler, die
an den Treibern arbeiten. Ab Exponential 6.0.15 hat der Kernel je Datenbank einen Treiber, `expNeo4jDB`,
`expNeptuneDB`, `expArangoDBDB` und `expSurrealDBDB` in `lib/ezdb/classes/`, und die Importbefehle `exp:neo4j:import`,
`exp:neptune:import`, `exp:arangodb:import` und `exp:surrealdb:import`.

| Stufe | Neo4j | Amazon Neptune | ArangoDB | SurrealDB |
|---|---|---|---|---|
| (a) Die Datenbank der Site | Nein | Nein | Nein | Nein (siehe [SurrealQL](#surrealql-und-eine-site-datenbank)) |
| (b) Eine Datentabellen-Verbindung | Ja | Ja, nicht getestet | Ja | Ja |
| (c) Eine Importquelle | Ja | Ja, nicht getestet | Ja | Ja |

Amazon Neptune gibt es nur als Dienst von AWS; einen lokalen Server zum Testen gibt es nicht. Der Neptune-Treiber ist
gegen den dokumentierten openCypher-Endpunkt von Neptune geschrieben und als *nicht getestet* markiert
(`expDataConnections::engines()` meldet ihn als untested). Sein Cypher ist dasselbe, das der Neo4j-Treiber ausführt,
und das ist getestet.

## Inhalt

1. [Voraussetzungen](#voraussetzungen)
2. [Eine Datentabellen-Verbindung](#eine-datentabellen-verbindung)
3. [Einen Graphen importieren](#einen-graphen-importieren)
4. [Einstellungen](#einstellungen)
5. [Wie das SQL beantwortet wird](#wie-das-sql-beantwortet-wird)
6. [Wie aus einem Graphen Tabellen werden](#wie-aus-einem-graphen-tabellen-werden)
7. [Was geht und was nicht](#was-geht-und-was-nicht)
8. [SurrealQL und eine Site-Datenbank](#surrealql-und-eine-site-datenbank)
9. [Wie es gebaut ist](#wie-es-gebaut-ist)
10. [Tests](#tests)

## Voraussetzungen

| Was | Woher |
|---|---|
| Neo4j 5 oder neuer (Community oder Enterprise) | Seine HTTP-API auf Port 7474 (7473 mit TLS); Bolt wird nicht gebraucht |
| Amazon Neptune (Engine 1.2 oder neuer) | Sein openCypher-HTTPS-Endpunkt auf Port 8182, ohne IAM-Datenbankauthentifizierung oder hinter einem Proxy, der die Anfragen signiert |
| ArangoDB 3.11 oder neuer | Seine HTTP-API auf Port 8529 |
| SurrealDB 2 oder neuer | Sein HTTP-Endpunkt `/sql` auf Port 8000 |
| PHP 8.0 oder neuer mit `curl` und `sqlite3` | In jedem PHP, auf dem Exponential läuft; keine Bibliothek und keine Erweiterung der Datenbanken selbst |

**Warum HTTP und nicht Bolt.** Jede der vier Datenbanken hat eine HTTP-Schnittstelle mit ihrer vollen Abfragesprache.
Bolt, das binäre Protokoll von Neo4j, bräuchte eine PHP-Bibliothek; die HTTP-API führt dasselbe Cypher in denselben
Transaktionen aus.

## Eine Datentabellen-Verbindung

In der Administration unter *Setup > Datentabellen > Verbindungen* oder in `settings/datatable.ini`:

```ini
[Connection_graph]
Engine=neo4j
Server=graph1.example.com
Port=7474
Database=neo4j
User=exponential
# der Name eines Geheimnisses des Kernel-Speichers (Setup > Geheimnisse), nie das Passwort selbst
Secret=graph_password
```

Die Engines sind `neo4j`, `neptune`, `arangodb` und `surrealdb`. Die Optionen einer Verbindung sind `ssl` und `ssl_ca`,
bei SurrealDB zusätzlich `namespace`. Was die Datenbank ist:

| Engine | Datenbank |
|---|---|
| neo4j | Eine Neo4j-Datenbank (Community hat die eine namens `neo4j`; Enterprise legt weitere mit `AutoCreateDatabase` an) |
| neptune | Ein Name, den die Zeilen tragen (`exp_db`): ein Neptune-Cluster hat einen Graphen, mehrere Verbindungen können ihn teilen |
| arangodb | Eine ArangoDB-Datenbank; jede Tabelle ist eine Collection gleichen Namens |
| surrealdb | Eine SurrealDB-Datenbank im Namespace der Option `namespace` (Vorgabe `exp`) |

Eine persistente Klasse nennt die Verbindung in ihrer Definition (`'connection' => 'graph'`) und liest und schreibt
dort; die Datentabellen-Schicht legt ihre Tabellen an wie bei jeder anderen Verbindung.

## Einen Graphen importieren

```bash
./console exp:neo4j:import --source=graph --list
./console exp:neo4j:import --server=graph1 --database=neo4j --user=reader --secret=env:NEO4J_PASSWORD
./console exp:arangodb:import --source=catalogue --tables=person,knows --prefix=g_ --apply
./console exp:surrealdb:import --server=surreal1 --namespace=shop --database=main --user=root --secret=env:SURREAL_PASSWORD --apply
./console exp:neptune:import --server=https://my-cluster.cluster-xyz.eu-west-1.neptune.amazonaws.com --database=shop --list
```

Ohne `--apply` zeigt ein Befehl die Tabellen, die er anlegen würde, und tut nichts. `--connection=<Kennung>` importiert
in eine Datentabellen-Verbindung statt in die Datenbank der Site; `--mode=create|append|replace`, `--tables`,
`--prefix`, `--sample` und `--format=json` wirken wie bei `exp:couchbase:import`. Der Exit-Code ist 0, wenn alles
erledigt (oder geplant) ist, 1, wenn eine Tabelle oder Zeile scheiterte, und 2 bei falschen Optionen oder ohne
Verbindung.

## Einstellungen

Jede Datenbank hat eine Gruppe in `site.ini`: `[Neo4jSettings]`, `[NeptuneSettings]`, `[ArangoDBSettings]`,
`[SurrealDBSettings]`. Sie haben die Namen von `[CouchDBSettings]`:

| Einstellung | Vorgabe | Wirkung |
|---|---|---|
| `TLS`, `TLSCAFile`, `TLSVerifyPeer` | disabled (Neptune: enabled), leer, enabled | HTTPS zum Server; ein Server `https://host:port` schaltet es ein |
| `ConnectTimeout`, `RequestTimeout` | 5, 60 | Sekunden |
| `AutoCreateDatabase` | disabled | Die Datenbank anlegen, wenn sie fehlt (Neo4j: nur Enterprise) |
| `ScanLimit` | 100000 | Höchstzahl der Zeilen, die eine Anweisung lesen darf; mehr wird abgelehnt, nie aus einem Teil beantwortet |
| `BatchSize` | 1000 | Zeilen je Anfrage |
| `JournalLimit` | 10000 | Schreibvorgänge einer Transaktion, die ein Rollback zurücknehmen kann |
| `Namespace` (nur SurrealDB) | exp | Der Namespace der Datenbanken |

## Wie das SQL beantwortet wird

Keine der vier versteht SQL. Die Treiber beantworten es wie der CouchDB-Treiber (siehe die Seite des CouchDB-Treibers):
Eine Anweisung liest die Zeilen, die sie braucht, in eine SQLite-Datenbank im Speicher und läuft dort, ihre Antwort ist
also die von SQLite (Joins, `GROUP BY`, Unterabfragen, Funktionen); die geänderten Zeilen werden zurückgeschrieben,
jede mit der Revision, mit der sie gelesen wurde. An die Datenbank selbst geht:

| | Neo4j, Neptune (Cypher) | ArangoDB (AQL) | SurrealDB (SurrealQL) |
|---|---|---|---|
| Eine Zeile | Ein Knoten mit den Labels `ExpDoc` und seiner Tabelle | Ein Dokument der Collection der Tabelle | Ein Datensatz `tabelle:⟨schlüssel⟩` |
| Nach Schlüssel | `UNWIND $ids ... MATCH (n:ExpDoc) WHERE n._id = i` | `FILTER d._key IN @keys` | `SELECT * FROM t:⟨1⟩, t:⟨2⟩` |
| `spalte = literal` | `MATCH (n:ExpDoc:item) WHERE n.name = $c0` | `FILTER d[@f0] == @v0` | `WHERE name = "pear"` |
| Eine Änderung | `MATCH ... WHERE n._rev = $rev SET n = $p` | `FILTER d.exp_rev == o.rev REPLACE d` | `UPDATE ... WHERE exp_rev = "..."` |
| Eine neue Zeile | `OPTIONAL MATCH ... WHERE x IS NULL CREATE` (Unique-Constraint auf `ExpDoc._id`) | `INSERT` (eindeutiger `_key`) | `CREATE` (ein vorhandener Datensatz ist ein Fehler) |

Eine Änderung, deren Revision nicht mehr die der Zeile ist, ist ein Konflikt; die Anweisung scheitert, statt die
Änderung eines anderen zu überschreiben. Die Definitionen der Tabellen sind Zeilen von `exp_couchdb_schema`, die Zähler
neuer IDs Zeilen von `exp_couchdb_sequence`, wie in CouchDB. In SurrealDB wird eine Spalte namens `id` als
`exp_col_id` gehalten (die eigene ID des Datensatzes).

## Wie aus einem Graphen Tabellen werden

Die Importe lesen einen Graphen, wie er ist, nicht nur, was die Treiber geschrieben haben:

| Quelle | Tabelle | Spalten |
|---|---|---|
| Ein Knotenlabel (Neo4j, Neptune), eine Dokument-Collection (ArangoDB), eine Tabelle (SurrealDB) | Der Name in Kleinbuchstaben | `doc_id` (die eigene ID des Knotens: `elementId()`, `id()`, `_id`, die Datensatz-ID), die Eigenschaften |
| Ein Beziehungstyp, eine Edge-Collection, eine Relationstabelle | Der Name, oder `rel_<name>`, wenn eine Knotentabelle ihn hat | `doc_id`, `from_id`, `to_id` (die IDs der beiden Enden), die Eigenschaften |

Spalten und Typen kommen aus einer Stichprobe jeder Tabelle (`--sample`, 500 Zeilen): Ganzzahlen, Zahlen, Wahrheitswerte,
Text (Memo ab 255 Zeichen), Listen und Maps als JSON-Text. Eine Tabelle, die die Treiber angelegt haben, behält ihre
Definition: Spalten, Typen und Schlüssel. Zeilen werden in Seiten zu 1000 in der Reihenfolge ihrer IDs gelesen.

## Was geht und was nicht

| Geht | Geht nicht |
|---|---|
| Tabellen der Datentabellen-Schicht; jedes `SELECT`, das SQLite beantwortet; `INSERT`, `UPDATE`, `DELETE`, `REPLACE`, das Upsert der Helfer | Eine Anweisung, die mehr Zeilen als `ScanLimit` braucht (abgelehnt) |
| Revisionen: eine gleichzeitige Änderung ist ein Konflikt, nie verloren | Transaktionen der Datenbank: Schreibvorgänge gehen sofort hinaus, ein Rollback schreibt zurück, was da war (`JournalLimit`) |
| Importe jedes Graphen, mit Knoten und Kanten als Tabellen | Seiten eines sehr großen Labels mit `SKIP` werden zum Ende hin langsamer |
| Neptune: ein Cluster für mehrere Datenbanken (`exp_db`) | Neptune: IAM-Signatur (Signature Version 4); eine eindeutige ID (Neptune hat keine Constraints); nicht getestet |
| SurrealDB 2 und neuer | SurrealDB 1.x ist nicht getestet |

## SurrealQL und eine Site-Datenbank

SurrealQL sieht aus wie SQL (`SELECT ... FROM ... WHERE ... GROUP BY ... ORDER BY ... LIMIT ... START`, Funktionen) und
ließe sich deshalb weiter treiben als die anderen drei: Ein Dialekt, der das SQL des Kernels in SurrealQL übersetzt, wie
es der Couchbase-Treiber für SQL++ tut, ließe Anweisungen über eine Tabelle in SurrealDB selbst laufen. Eine
Site-Datenbank braucht mehr: Der Kernel verbindet Tabellen in den meisten seiner Anweisungen, und SurrealQL hat kein
`JOIN` (es folgt stattdessen Datensatz-Links), keine `LEFT JOIN`-Semantik, andere Regeln für `NULL`/`NONE` und kein
`INSERT ... SELECT`. Jeder Join müsste außerhalb der Datenbank beantwortet werden, wie es diese Treiber jetzt tun. Die
ehrliche Schätzung ist die Größe des Couchbase-Dialekts (groß) für Datentabellen in SurrealDB, und mehr für eine Site.
Bis dahin steht SurrealDB wie die anderen auf den Stufen (b) und (c).

## Wie es gebaut ist

| Klasse | Datei | Aufgabe |
|---|---|---|
| `expGraphDB` | `lib/ezdb/classes/expgraphdb.php` | Basis der Treiber: der CouchDB-Treiber mit einem Store als Transport |
| `expNeo4jDB`, `expNeptuneDB`, `expArangoDBDB`, `expSurrealDBDB` | `lib/ezdb/classes/` | Je Engine: Einstellungsgruppe, Ports, Store |
| `expGraphDocumentStore` | `lib/ezdb/classes/expgraphdocumentstore.php` | Beantwortet den Teil der HTTP-API von CouchDB, den der CouchDB-Treiber nutzt |
| `expCypherStore`, `expNeo4jStore`, `expNeptuneStore` | `lib/ezdb/classes/` | Cypher über `tx/commit` von Neo4j und `/openCypher` von Neptune |
| `expArangoDBStore`, `expSurrealDBStore` | `lib/ezdb/classes/` | AQL-Cursor; SurrealQL über `/sql` |
| `expGraphHttp` | `lib/ezdb/classes/expgraphhttp.php` | JSON über HTTP mit curl, eine gehaltene Verbindung |
| `expGraphReader` | `kernel/classes/graph/expgraphreader.php` | Der Leser der Importe für einen Graphen |

Der Schema-Handler ist der des CouchDB-Treibers (`expCouchDBSchema`, `settings/dbschema.ini`).

## Tests

```bash
php vendor/bin/phpunit --testsuite graph        # ohne Server: ein Store im Speicher
php vendor/bin/phpunit --testsuite graph-live   # gegen Server aus der Umgebung
```

`graph-live` liest `EXP_TEST_NEO4J_HOST`, `_PORT`, `_USER`, `_PASSWORD`, `_DATABASE`, dasselbe für `ARANGODB` und
`SURREALDB` (und `EXP_TEST_SURREALDB_NAMESPACE`); eine Datenbank ohne ihre Variablen wird übersprungen. Die Server
können die offiziellen Images sein:

```bash
docker run -d --name neo4j -p 7474:7474 -e NEO4J_AUTH=neo4j/Graph-Test-2026 neo4j:5
docker run -d --name arangodb -p 8529:8529 -e ARANGO_ROOT_PASSWORD=Graph-Test-2026 arangodb:3.12
docker run -d --name surrealdb -p 8000:8000 surrealdb/surrealdb:v2 start --user root --pass Graph-Test-2026 memory
```

Gemessen am 28.11.2026 mit PHP 8.5 (podman): Neo4j 5.26.34 Community, ArangoDB 3.12.14 und SurrealDB 4.0.1 bestehen
`graph-live`, 15 Tests und 189 Zusicherungen: Tabellen vom Schema-Handler angelegt, IDs aus dem Zähler, Abfragen mit
Joins und Aggregaten, Änderungen, ein geänderter Schlüssel, Löschungen, ein Rollback, der Upsert, ein
Revisionskonflikt, `ALTER TABLE`, `TRUNCATE`, `DROP TABLE` und der Import-Leser der Tabellen des Treibers. Auf Neo4j
Community, dessen einzige Datenbank `neo4j` ist, leert ein Test die Zeilen des Treibers, statt die Datenbank zu löschen.
Amazon Neptune bleibt ungetestet.
