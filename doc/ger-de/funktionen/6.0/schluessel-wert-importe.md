# Schlüssel-Wert-Importe: Redis, Valkey, Riak KV, RethinkDB und RavenDB

Diese Seite ist für Administratoren, die Daten in einem Schlüssel-Wert- oder Dokumentenspeicher halten und sie in
Exponential als Tabellen haben wollen, und für Entwickler, die an den Lesern arbeiten. Ab Exponential 6.0.15 liest der
Kernel fünf solche Speicher und kopiert ihre Datensätze in die Datenbank der Site oder in eine beliebige
Datentabellen-Verbindung:

| Speicher | Befehl | Erreicht über | Stufe |
|---|---|---|---|
| Redis 6.2 bis 7.4 | `exp:redis:import` | das Redis-Protokoll (RESP2) in reinem PHP, TCP, TLS oder ein Unix-Socket | Importquelle |
| Valkey 7.2 bis 8.1 | `exp:valkey:import` | dasselbe | Importquelle; Cache über die Erweiterung sevenx_valkey_cache |
| Riak KV 2.2 und 3.0 | `exp:riak:import` | die HTTP-API von Riak (PHPs curl-Erweiterung) | Importquelle |
| RethinkDB 2.4 | `exp:rethinkdb:import` | das Treiberprotokoll von RethinkDB (V1_0, JSON, SCRAM-SHA-256) in reinem PHP | Importquelle |
| RavenDB 6.0 bis 6.2 | `exp:ravendb:import` | die HTTP-API von RavenDB (curl), ein Client-Zertifikat für einen gesicherten Server | Importquelle |

**Was keiner von ihnen ist.** Keiner ist eine Site-Datenbank und keiner eine Datenbank für Datentabellen: Sie haben
kein SQL, keine Joins und kein Schema, in dem der Kernel seine Tabellen halten könnte. Sie sind Importquellen. Eine
Datentabellen-Verbindung mit einer dieser Engines (`Engine=redis` ...) öffnet keine Datenbank; sie benennt den
Speicher, damit ein Import `--source=<Kennung>` sagen kann, statt Server, Passwort und TLS-Dateien zu wiederholen
(Setup > Datentabellen führt sie mit "an import source, read by exp:redis:import").

**Caches.** Redis und Valkey dienen Exponential bereits als Caches über die Erweiterung sevenx_valkey_cache; das ist
ihre Cache-Rolle, und sie bleibt unverändert. Riak KV, RethinkDB und RavenDB bekommen keine Cache-Rolle: Ein
Cache-Backend braucht einen Ablauf je Schlüssel und Lesezugriffe in Mikrosekunden mit einem Roundtrip, was Riak (kein
Ablauf je Schlüssel im Standard-Backend), RethinkDB (Dokumentschreibvorgänge mit Dauerhaftigkeit) und RavenDB
(Dokumente mit Indizes) nicht sauber bieten.

## Inhalt

1. [Voraussetzungen](#voraussetzungen)
2. [Wie Datensätze zu Tabellen werden](#wie-datensätze-zu-tabellen-werden)
3. [Einen Import ausführen](#einen-import-ausführen)
4. [Eine Verbindung als Quelle](#eine-verbindung-als-quelle)
5. [Die einzelnen Speicher](#die-einzelnen-speicher)
6. [Wie es gebaut ist](#wie-es-gebaut-ist)
7. [Tests](#tests)

## Voraussetzungen

| Was | Wofür |
|---|---|
| PHP 8.0 oder neuer | jeder Leser |
| PHPs Erweiterung `curl` | Riak KV und RavenDB |
| PHPs Erweiterung `openssl` | TLS zu Redis, Valkey oder RethinkDB; Client-Zertifikate von RavenDB |
| Ein Ziel | die Datenbank der Site oder eine Datentabellen-Verbindung mit Schreibrecht |

Weder eine Bibliothek noch eine Erweiterung eines Speichers ist nötig: Das Redis-Protokoll und das Treiberprotokoll von
RethinkDB werden in reinem PHP gesprochen (`expRedisClient`, `expRethinkDBClient`), Riak und RavenDB über HTTP
(`expKeyValueHttp`).

## Wie Datensätze zu Tabellen werden

Ein Speicher benennt Gruppen von Datensätzen; jede Gruppe wird eine Tabelle:

| Speicher | Eine Gruppe | Ein Datensatz | Die Schlüsselspalte |
|---|---|---|---|
| Redis, Valkey | das erste Segment eines Schlüssels (`user:1001` -> `user`); `--depth=2` nimmt zwei (`shop:order:17` -> `shop_order`); ein Schlüssel ohne Trenner landet in der Tabelle `keys` | ein Schlüssel | `doc_id`, der Schlüssel |
| Riak KV | ein Bucket des Bucket-Typs | ein Objekt | `doc_id`, der Schlüssel des Objekts |
| RethinkDB | eine Tabelle | ein Dokument | der Primärschlüssel der Tabelle (`id` oder der, mit dem sie angelegt wurde) |
| RavenDB | eine Collection (`@hilo` ausgelassen; `@empty` wird `empty`) | ein Dokument | `doc_id`, die Dokument-ID (`orders/1-A`) |

Die Spalten sind die Felder einer Stichprobe der Datensätze der Gruppe (standardmäßig 500, `--sample`), in der
Reihenfolge ihres Auftretens: Ganzzahlen werden `integer` oder `bigint`, Zahlen `double`, Wahrheitswerte `boolean`
(geschrieben als 1 und 0), kurzer Text `text(255)`, langer Text und verschachtelte Objekte oder Listen `memo`
(verschachtelte Werte als JSON). Ein Datensatz, der kein Dokument ist, ist eine Spalte, `value`.

Was jede Art von Redis-Schlüssel ergibt:

| Typ | Datensatz |
|---|---|
| Hash | seine Felder; ein Feld mit einer Ganzzahl oder Zahl wird als solche typisiert (Redis kennt nur Text) |
| String | ein JSON-Objekt ergibt seine Felder; alles andere ist `value` |
| JSON (RedisJSON, valkey-json) | die Felder des Dokuments |
| List, Set, Sorted Set, Stream | `value`, als JSON (ein Set sortiert, ein Sorted Set als Mitglied => Score) |

Binärdaten, die kein UTF-8 sind, werden als base64 geschrieben. Ein Tabellenname ist die Gruppe in Kleinbuchstaben,
Ziffern und `_`; zwei Gruppen mit demselben Namen bekommen `_2`, `_3`.

## Einen Import ausführen

Jeder Befehl arbeitet wie `exp:couchdb:import` und `exp:access:import`, mit derselben Engine dahinter:

```bash
# was da ist: die Tabellen und ihre Spalten
./console exp:redis:import --server=10.0.0.7 --database=2 --list

# der Plan: die Tabellen, die er anlegen würde; nichts wird geschrieben
./console exp:redis:import --server=10.0.0.7 --pattern='user:*' --secret=env:REDIS_PASSWORD

# der Import
./console exp:redis:import --server=10.0.0.7 --secret=env:REDIS_PASSWORD --prefix=kv_ --apply

# in eine Datentabellen-Verbindung, ihre Zeilen ersetzend, maschinenlesbare Ausgabe
./console exp:rethinkdb:import --source=realtime --connection=archive --mode=replace --apply --format=json
```

| Option | Bedeutung |
|---|---|
| `--list` | die Tabellen und ihre Spalten, dann Ende |
| `--apply` | Tabellen anlegen und Zeilen kopieren; ohne sie zeigt der Befehl nur den Plan |
| `--connection` | das Ziel: `site` (Standard) oder eine Datentabellen-Verbindung |
| `--tables` | nur diese Tabellen (kommagetrennt) |
| `--prefix` | vor jeden Tabellennamen (`kv_`) |
| `--mode` | `create` (nur neue Tabellen), `append`, `replace` (Zeilen zuerst löschen) |
| `--sample` | die Datensätze, aus denen die Spalten abgeleitet werden |
| `--format` | `text` oder `json` |
| `--source` | eine Verbindung, die den Speicher benennt, oder `--server`, `--port`, `--database`, `--user`, `--secret` |

Das Passwort steht nie auf der Befehlszeile: `--secret` nennt ein Geheimnis aus Setup > Geheimnisse oder
`env:VARIABLE`. Exit-Code 0 heißt erledigt (oder geplant), 1 eine Tabelle oder Zeile ist gescheitert, 2 falsche
Optionen oder keine Verbindung. Ein Befehl schreibt nie in den Speicher, den er liest.

## Eine Verbindung als Quelle

Eine Verbindung in `settings/override/datatable.ini.append.php` (oder angelegt in Setup > Datentabellen):

```ini
[Connection_sessions]
Name=Session store
Engine=valkey
Server=10.0.0.7
Port=6379
Database=0
Secret=env:VALKEY_PASSWORD
TLS=enabled
SSLCA=/etc/ssl/valkey-ca.pem
```

`Database` ist die Nummer der logischen Datenbank (Redis, Valkey), der Bucket-Typ (Riak, `default`) oder die Datenbank
(RethinkDB, RavenDB). `TLS`, `SSLCA`, `VerifyTLS=disabled` und für RavenDB `SSLCert` und `SSLKey` (PEM-Dateien) sind
die TLS-Einstellungen. Dann:

```bash
./console exp:valkey:import --source=sessions --list
```

Die Engines stehen auf der Liste `[ConnectionSettings] Engines[]`; wer eine davon streicht, verweigert ihre
Verbindungen.

## Die einzelnen Speicher

**Redis und Valkey.** Die Schlüssel werden mit `SCAN` durchlaufen (nie `KEYS`, das den Server blockiert), 500 auf
einmal; Typen und dann Werte jedes Stapels werden in je einer Pipeline gelesen, ein Schlüssel kostet also zwei Befehle
bei zwei Roundtrips für 500 Schlüssel. Die Zeilen einer Tabelle werden mit ihrem Präfix als Muster gescannt
(`user:*`), ein großer Schlüsselraum wird also einmal je Tabelle durchlaufen. `--pattern` grenzt die Schlüssel ein
(`--pattern='shop:*'`), `--separator` ändert `:` (leer: jeder Schlüssel in einer Tabelle), `--depth` legt fest, wie
viele Segmente die Tabelle benennen. `--user` ist ein ACL-Benutzer; mit einem Passwort allein sendet der Befehl
`AUTH password`. Serverformen: `host`, `host:port`, `redis://`, `rediss://` (TLS), `valkey://`,
`unix:///run/redis.sock`. Schlüssel mit Ablauf werden so gelesen, wie sie im Moment des Lesens sind, und ein Schlüssel,
der zwischen Scan und Lesen verschwindet, wird ausgelassen.

**Riak KV.** Jeder Bucket des Bucket-Typs ist eine Tabelle, seine Schlüssel werden gelistet und sortiert und jedes
Objekt gelesen. Ein JSON-Objekt ergibt seine Felder, Text ist `value`, Binärdaten `value` in base64. Ein Objekt mit
Geschwistern (`allow_mult`) wird als sein erstes Geschwister gelesen. Das Listen von Buckets und Schlüsseln durchläuft
jeden Schlüssel des Clusters, wovon Riak auf einem ausgelasteten Cluster abrät: Buckets benennen
(`--buckets=users,orders`) und den Import gegen einen ruhigen Knoten laufen lassen. Riaks eigene Datentypen (Zähler,
Sets, Maps der `datatypes`-Endpunkte) werden nicht gelesen.

**RethinkDB.** Der Handshake ist V1_0 mit SCRAM-SHA-256 (standardmäßig Benutzer `admin` mit leerem Passwort). Jede
Tabelle ist eine Tabelle mit ihrem Primärschlüssel; die Dokumente werden als ein Cursor gelesen, Stapel für Stapel.
Eine Zeit wird `Y-m-d H:i:s` in UTC, Binärdaten base64, eine Geometrie ihr GeoJSON. TLS: `--tls=enabled`, `--ca`.

**RavenDB.** Jede Collection ist eine Tabelle, seitenweise gelesen (1.024 Dokumente je Anfrage) in der Reihenfolge
der Collection; die Dokument-ID ist `doc_id`, `@metadata` wird ausgelassen. Ein ungesicherter Server antwortet über
http; ein gesicherter verlangt ein Client-Zertifikat mit Leserecht auf die Datenbank: `--cert=/etc/exp/raven.pem` (und
`--cert-key`, wenn der Schlüssel in einer eigenen Datei liegt).

## Wie es gebaut ist

| Klasse | Datei | Aufgabe |
|---|---|---|
| `expKeyValueReader` | `kernel/classes/keyvalue/expkeyvaluereader.php` | der gemeinsame Leser: Gruppen als Tabellen, die Stichprobe, die Zeilen, die Verbindung aus den Optionen |
| `expRedisClient`, `expRedisReader` | `kernel/classes/keyvalue/expredisclient.php`, `expredisreader.php` | RESP2, Pipelines, SCAN; Redis und Valkey |
| `expKeyValueHttp` | `kernel/classes/keyvalue/expkeyvaluehttp.php` | der curl-Client von Riak und RavenDB |
| `expRiakReader` | `kernel/classes/keyvalue/expriakreader.php` | Buckets, Schlüssel, Objekte, Geschwister |
| `expRethinkDBClient`, `expRethinkDBReader` | `kernel/classes/keyvalue/exprethinkdbclient.php`, `exprethinkdbreader.php` | das Treiberprotokoll, SCRAM-SHA-256, ReQL-Terme, Cursor |
| `expRavenDBReader` | `kernel/classes/keyvalue/expravendbreader.php` | Collections und ihre Dokumente |
| die Befehle | `kernel/private/classes/commands/exp{redis,valkey,riak,rethinkdb,ravendb}import.php` | Optionen; der Ablauf ist der von `exp:couchbase:import` |

Die Leser sprechen das Vokabular von `expAccessReader`, daher legt die Import-Engine `expAccessImport` (die von
`exp:access:import`, `exp:couchdb:import` und `exp:cassandra:import`) die Tabellen im Dialekt des Ziels an und kopiert
die Zeilen.

## Tests

| Suite | Was |
|---|---|
| `keyvalue` | ohne Datenbank: Attrappen jedes Speichers; Namen, Dokumente, das Redis-Protokoll und Adressen, SCRAM-SHA-256 gegen das Beispiel aus RFC 7677, jeder Leser, ein Import nach SQLite |
| `keyvalue-live` | gegen echte Server: Redis, Valkey, Riak KV, RethinkDB und RavenDB in Containern; jeder Test schreibt seine Daten, importiert sie nach SQLite und liest die Zeilen zurück |

```bash
php vendor/bin/phpunit --testsuite keyvalue
EXP_TEST_REDIS_HOST=127.0.0.1 EXP_TEST_REDIS_PASSWORD=... EXP_TEST_VALKEY_HOST=127.0.0.1 EXP_TEST_VALKEY_PORT=6380 \
EXP_TEST_RIAK_HOST=127.0.0.1 EXP_TEST_RETHINKDB_HOST=127.0.0.1 EXP_TEST_RAVENDB_URL=http://127.0.0.1:8080 \
php vendor/bin/phpunit --testsuite keyvalue-live
```

Die Live-Tests leeren die logische Datenbank 3 der Redis- und Valkey-Server, die sie bekommen (`FLUSHDB`), und legen in
RethinkDB und RavenDB eigene Datenbanken an und wieder ab: Sie gehören gegen eigene Server, nie gegen einen
Produktivspeicher. Der GitHub-Job `keyvalue` führt beide Suiten unter PHP 8.5 und 8.1 aus.

Gemessen am 28.11.2026 gegen Container (podman) mit PHP 8.5: Redis 7.4.12, Valkey 8.1.12, RethinkDB 2.4.4 und RavenDB
6.2.22 bestehen die Live-Tests (jeder Import las und schrieb jeden Datensatz, 2.000 Redis-Schlüssel über mehrere
`SCAN`-Schritte, 1.500 RethinkDB-Dokumente als Cursor, 1.100 RavenDB-Dokumente seitenweise). Riak KV wurde dort nicht
gemessen: das Image `basho/riak-kv` startet unter podman nicht („su: System error“); der GitHub-Job führt es unter
Docker aus. Der Import schreibt die Spaltennamen klein und hängt einem reservierten Wort einen Unterstrich an (`value`
wird `value_`).
