# Import aus Cloud-Dokumentdatenbanken: DynamoDB, Firestore, Datastore, Cosmos DB

Diese Seite ist für Administratoren, deren Organisation Daten in einer der großen Cloud-Dokumentdatenbanken hält und
diese Daten als Tabellen in Exponential haben möchte, und für Entwickler, die an den Lesern arbeiten. Ab Exponential
6.0.15 liest der Kernel vier Dienste über ihre HTTP-APIs, mit PHPs curl-Erweiterung und ohne SDK des Anbieters:

| Dienst | Befehl | Liest | Schlüssel einer Zeile |
|---|---|---|---|
| Amazon DynamoDB | `exp:dynamodb:import` | jede Tabelle einer Region | Partitions- und Sortierschlüssel der Tabelle |
| Google Cloud Firestore (Native Mode) | `exp:firestore:import` | jede Sammlung der obersten Ebene einer Datenbank | `doc_id`, die ID des Dokuments |
| Google Cloud Datastore (auch Firestore im Datastore Mode) | `exp:datastore:import` | jede Art (Kind) eines Namensraums | `doc_id`, Name oder ID des Schlüssels |
| Azure Cosmos DB for NoSQL | `exp:cosmosdb:import` | jeden Container einer Datenbank | `doc_id` (die ID des Dokuments), mit dem Partitionsschlüssel, wenn er ein Feld der obersten Ebene ist |

**Wofür.** Diese Dienste erreichen die Stufe Import: ein Befehl kopiert ihre Dokumente in Tabellen der Datenbank der
Site oder einer beliebigen Datentabellen-Verbindung (MySQL, PostgreSQL, SQLite ...), wo die Datentabellen-Schicht,
die Templates und die Berichte sie wie jede andere Tabelle lesen. Eine Verbindung einer dieser Engines ist eine
*Importquelle*: sie hält Server, Datenbank und den Namen des Geheimnisses an einer Stelle, öffnet aber keine
Datenbank (keine persistente Klasse liest oder schreibt dort), und **keine Site läuft darauf**. Eine Site-Datenbank
auf einem Dokumentspeicher bräuchte einen Dokument-Adapter wie den von MongoDB; das gehört nicht zu dieser Arbeit.

## Inhalt

1. [Voraussetzungen](#voraussetzungen)
2. [Zugangsdaten und Geheimnisse](#zugangsdaten-und-geheimnisse)
3. [Eine Quell-Verbindung](#eine-quell-verbindung)
4. [Importieren](#importieren)
5. [Wie Dokumente zu Tabellen werden](#wie-dokumente-zu-tabellen-werden)
6. [Die einzelnen Dienste](#die-einzelnen-dienste)
7. [Emulatoren](#emulatoren)
8. [Aufbau](#aufbau)
9. [Tests](#tests)

## Voraussetzungen

- PHPs **curl**-Erweiterung (jede Anfrage geht über HTTPS).
- PHPs **openssl**-Erweiterung für den Schlüssel eines Google-Dienstkontos (die Token-Anfrage wird mit RS256 signiert).
- Ein Benutzer des Dienstes mit Leserechten: DynamoDB `ListTables`, `DescribeTable`, `Scan`; Firestore und Datastore
  die Rolle *Cloud Datastore Viewer*; Cosmos DB der Nur-Lese-Schlüssel des Kontos (oder der Primärschlüssel).
- Der Host des Servers in `datatable.ini [ConnectionSettings] AllowedHosts[]`, wenn diese Liste nicht leer ist.

## Zugangsdaten und Geheimnisse

Ein Passwort, Schlüssel oder Token steht nie in einer INI-Datei, auf einer Befehlszeile oder in einem Log. Verbindung
und Befehl nennen ein **Geheimnis** des Geheimnisspeichers des Kernels (Setup > Geheimnisse,
[der Geheimnisspeicher](geheimnisspeicher.md)) oder `env:VARIABLE` für die Umgebung des
PHP-Prozesses. Was das Geheimnis enthält:

| Dienst | Benutzer | Geheimnis |
|---|---|---|
| DynamoDB | die Access Key ID (`AKIA...`) | der Secret Access Key |
| Firestore, Datastore | - | der JSON-Schlüssel eines Dienstkontos (die ganze Datei) oder ein Access Token; nichts für einen Emulator |
| Cosmos DB | - | der Kontoschlüssel (Base64), Nur-Lese- oder Primärschlüssel |

Den Wert in Setup > Geheimnisse setzen (Werkzeug `datatable`), oder dem PHP-Prozess eine Umgebungsvariable geben und
sie `env:AWS_SECRET_ACCESS_KEY` nennen. Der JSON-Schlüssel eines Dienstkontos wird ganz in das Wertfeld eingefügt.

Die Leser halten den Wert nur im Speicher; Signaturen (AWS Signature Version 4, die Master-Key-Signatur von Cosmos DB)
und Tokens entstehen pro Anfrage und werden nie geloggt. Ein Fehler nennt die Meldung des Dienstes und den HTTP-Status,
nie einen Header.

## Eine Quell-Verbindung

In der Administration (Setup > Datentabellen-Verbindungen) oder in `datatable.ini`:

```ini
[Connection_shop_dynamo]
Name=Shop (DynamoDB)
Engine=dynamodb
Database=eu-central-1
User=AKIAEXAMPLE
Secret=dynamo_reader

[Connection_app_firestore]
Engine=firestore
Database=my-project
Secret=firestore_reader

[Connection_legacy_datastore]
Engine=datastore
Database=my-project/shop
Secret=datastore_reader

[Connection_orders_cosmos]
Engine=cosmosdb
Server=myaccount.documents.azure.com
Database=shop
Secret=cosmos_shop_key
```

| Engine | Server (wenn leer) | Database |
|---|---|---|
| `dynamodb` | `dynamodb.<region>.amazonaws.com` | die Region |
| `firestore` | `firestore.googleapis.com` | `projekt` oder `projekt/datenbank` (`(default)` ohne Angabe) |
| `datastore` | `datastore.googleapis.com` | `projekt` oder `projekt/namensraum` |
| `cosmosdb` | Pflicht: `<konto>.documents.azure.com` | die ID der Datenbank |

Optionen (`datatable.ini`: `TLS`, `SSLCA`, `VerifyTLS`): `tls=disabled` für reines HTTP (ein Emulator), `ssl_ca` die
CA-Datei des Serverzertifikats, `verify_tls=disabled` für das selbstsignierte Zertifikat eines Emulators. Der Test der
Verbindung (Setup > Datentabellen-Verbindungen, Testen) listet und zählt die Sammlungen. Als Datenbank geöffnet nennt
die Verbindung den Befehl, der sie liest.

## Importieren

Jeder Befehl arbeitet wie `exp:couchdb:import`: ohne `--apply` zeigt er den Plan und schreibt nichts.

```bash
./console exp:dynamodb:import --source=shop_dynamo --list                 # die Tabellen und ihre Spalten
./console exp:dynamodb:import --source=shop_dynamo --prefix=ddb_          # der Plan
./console exp:dynamodb:import --source=shop_dynamo --prefix=ddb_ --apply  # Tabellen anlegen, Einträge kopieren
./console exp:firestore:import --source=app_firestore --tables=users --connection=archive --mode=replace --apply --format=json
./console exp:cosmosdb:import --server=myaccount.documents.azure.com --database=shop --secret=cosmos_shop_key --list
```

| Option | Bedeutung |
|---|---|
| `--source` | die Quell-Verbindung; oder ohne sie `--server`, `--port`, `--database`, `--user` (DynamoDB), `--secret`, `--tls`, `--ssl-ca`, `--verify-tls` |
| `--connection` | wohin die Tabellen kommen: `site` (Vorgabe) oder eine Datentabellen-Verbindung |
| `--tables` | nur diese Tabellen (Kommaliste, wie `--list` sie nennt) |
| `--prefix` | vor jeden Tabellennamen |
| `--mode` | `create` (nur neue Tabellen, Vorgabe), `append`, `replace` (erst die Zeilen löschen) |
| `--sample` | die Dokumente, aus denen die Spalten einer Tabelle abgeleitet werden (500) |
| `--format` | `text` oder `json` (`exp-dynamodb-import/1` ...) |

Exit-Code: 0 erledigt (oder geplant); 1 eine Tabelle oder Zeile ist gescheitert; 2 falsche Optionen oder keine Verbindung.

## Wie Dokumente zu Tabellen werden

Der Name einer Tabelle ist der Name der Sammlung in Kleinbuchstaben, andere Zeichen `_`. Ihre Spalten sind die Felder
der obersten Ebene der ersten `--sample` Dokumente, typisiert wie bei den Importen aus Couchbase und CouchDB:

| Gesehene Werte | Spalte |
|---|---|
| nur ganze Zahlen | integer (bigint über 32 Bit) |
| Zahlen | double |
| true / false | boolean (1 / 0) |
| Text bis 255 Zeichen | text (255), länger: memo |
| Maps, Arrays, Sets, eingebettete Entitäten | memo, als JSON |
| Zeitstempel (Firestore, Datastore) | Text `Y-m-d H:i:s`, UTC |

Ein Feld, das erst ein späteres Dokument hat, fehlt: `--sample` erhöhen. Untersammlungen (Firestore) werden nicht
gelesen. DynamoDB-Zahlen mit mehr als 18 Stellen bleiben Text.

## Die einzelnen Dienste

**DynamoDB.** `ListTables` (100 pro Seite), `DescribeTable` für das Schlüsselschema, `Scan` mit `Limit` 1000 und
`ExclusiveStartKey`. Ein Scan liest jeden Eintrag und verbraucht Lesekapazität: bei bereitgestellten Tabellen zu einer
ruhigen Stunde importieren oder die Kapazität für den Lauf erhöhen. Temporäre Zugangsdaten (Session Token) werden noch
nicht unterstützt.

**Firestore.** `listCollectionIds`, dann die Dokumente jeder Sammlung in der Reihenfolge ihrer Namen, 1000 pro Seite.
Die Datenbank `(default)` des Projekts, wenn Database keine andere nennt.

**Datastore.** Eine Abfrage ohne Art auf `__kind__` listet die Arten (die eigenen von Datastore, `__*__`, fehlen); die
Entitäten werden mit einer Abfrage ihrer Art gelesen, 1000 pro Seite, per Cursor. Ein Schlüsselwert wird zu seinem
Pfad (`Customer:c1`).

**Cosmos DB.** Die Container der Datenbank, dann der Read Feed jedes Containers, 1000 pro Seite, per
`x-ms-continuation`. `_rid`, `_self`, `_etag`, `_attachments` und `_ts` fehlen. Ein Lesen verbraucht Request Units:
bei einem bereitgestellten Konto auf den Durchsatz achten.

## Emulatoren

Die Leser arbeiten gegen die lokalen Emulatoren der Dienste, so werden sie getestet; nie einen Emulator auf einem
Produktionshost betreiben.

| Dienst | Emulator | Befehl |
|---|---|---|
| DynamoDB | DynamoDB Local (`amazon/dynamodb-local`, Port 8000) | `--server=http://localhost:8000 --database=us-east-1 --user=local --secret=env:DDB_LOCAL_KEY` (beliebige Schlüssel) |
| Firestore | der Firestore-Emulator (`gcloud emulators firestore start`, Port 8080) | `--server=http://localhost:8080 --database=demo-project` (kein Geheimnis) |
| Datastore | der Datastore-Emulator (`gcloud beta emulators datastore start`, Port 8081) | `--server=http://localhost:8081 --database=demo-project` |
| Cosmos DB | der Linux-Emulator (`mcr.microsoft.com/cosmosdb/linux/azure-cosmos-emulator`, Port 8081) | `--server=localhost:8081 --verify-tls=disabled --database=shop --secret=env:COSMOS_EMULATOR_KEY` (sein veröffentlichter Schlüssel) |

## Aufbau

| Datei | Was |
|---|---|
| `kernel/classes/cloudnosql/expcloudnosqlhttp.php` | der HTTP-Client (curl, gehaltene Verbindung, Antwort-Header) |
| `kernel/classes/cloudnosql/expcloudnosqlreader.php` | der gemeinsame Leser: Tabellen, Stichprobe, Zeilen, im Vokabular von `expAccessReader` |
| `kernel/classes/cloudnosql/expdynamodbreader.php` | DynamoDB, mit AWS Signature Version 4 (`sign()`) |
| `kernel/classes/cloudnosql/expgoogleauth.php` | das Google-Token (JWT des Dienstkontos) und die Werte von Firestore / Datastore |
| `kernel/classes/cloudnosql/expfirestorereader.php`, `expdatastorereader.php` | Firestore, Datastore |
| `kernel/classes/cloudnosql/expcosmosdbreader.php` | Cosmos DB, mit der Master-Key-Signatur (`authorization()`) |
| `kernel/classes/cloudnosql/expcloudnosqlsources.php` | eine Verbindung oder die Optionen des Befehls als Leser |
| `kernel/private/classes/commands/exp{dynamodb,firestore,datastore,cosmosdb}import.php` | die Befehle (auf `exp:couchbase:import` aufgebaut) |

Die Tabellen legt die Import-Engine des Access-Imports an und füllt sie, `expAccessImport`, wie bei jedem anderen Import.

## Tests

`tests/tests/kernel/classes/cloudnosql/expCloudNoSQLReadersTest.php` (Suite `kernel`, ohne Server): der Testvektor
der AWS-Testsuite für Signature Version 4, Microsofts Beispiel der Cosmos-DB-Signatur, ein JWT eines Dienstkontos,
geprüft mit seinem öffentlichen Schlüssel, und jeder Leser über mehr als eine Seite eines nachgebildeten Dienstes.

```bash
php vendor/bin/phpunit tests/tests/kernel/classes/cloudnosql/expCloudNoSQLReadersTest.php
```

Die Live-Tests (`tests/tests/kernel/classes/cloudnosql/live/expCloudNoSQLImportLiveTest.php`) laufen gegen die
Emulatoren; jeder wird ohne seine URL übersprungen:

```bash
EXP_TEST_DYNAMODB_URL=http://127.0.0.1:8000 EXP_TEST_COSMOSDB_URL=http://127.0.0.1:8081 \
EXP_TEST_FIRESTORE_URL=http://127.0.0.1:8080 EXP_TEST_DATASTORE_URL=http://127.0.0.1:8081 EXP_TEST_DATASTORE_PROJECT=exp-live \
php vendor/bin/phpunit tests/tests/kernel/classes/cloudnosql/live/
```

Gemessen am 28.11.2026 mit PHP 8.5 (podman): DynamoDB Local 3.3.2 (1.200 Einträge über mehrere `Scan`-Seiten), der
Cosmos-DB-Emulator `vnext-preview` mit der API für NoSQL über HTTP (250 Dokumente über den Feed gelesen) und die
Emulatoren von Firestore (130 Dokumente) und Datastore (120 Entitäten per Cursor) aus google-cloud-cli: jeder Datensatz
importiert, 4 Tests, 402 Zusicherungen. Der Firestore-Emulator listet Sammlungen nur seinem Administrator auf: ohne
Zugangsdaten sendet der Leser dessen Token (`Bearer owner`). Eine Datastore-Art wird eine Tabelle mit kleingeschriebenem
Namen (`Order` wird `order`). Die Dienste selbst (AWS, Google Cloud, Azure) wurden nicht erreicht; sie beantworten
dieselbe API mit Zugangsdaten.
