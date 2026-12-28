# Datenbanken, die das MongoDB-Protokoll sprechen

Diese Seite richtet sich an Administratoren, die Exponential auf einer Datenbank betreiben wollen, die das
MongoDB-Wire-Protokoll spricht, aber nicht MongoDB ist, und an Entwickler, die an ihrem Treiber arbeiten: **FerretDB**,
**Amazon DocumentDB** und **Azure Cosmos DB for MongoDB** (Request Units und vCore). Ab Exponential 6.0.15 hat der
Kernel für jede von ihnen einen Treiber. Jeder ist der MongoDB-Adapter `expMongoDB` mit einem Profil dessen, was seine
Datenbank anders macht (`expMongoWireProfile`); der Kernel behandelt die Datenbank also als MongoDB.

**Stand.** FerretDB 2 betreibt eine ganze Site (gemessen auf FerretDB 2.7.0 über PostgreSQL 17 mit der
DocumentDB-Erweiterung, im GitHub-Workflow „MongoDB wire databases“, neben MongoDB 5.0 als Vergleich). Amazon
DocumentDB und Azure Cosmos DB for MongoDB (Request Units und vCore) haben ihre Treiber und Profile, geschrieben nach
der Dokumentation und den Unterstützungstabellen der Hersteller, und sind nicht gemessen: für DocumentDB gibt es keinen
Emulator, und der Linux-Emulator von Cosmos DB mit der MongoDB-API bricht beim Start ab („The evaluation period has
expired“, 28. November 2026), während sein Nachfolger (`vnext-preview`) nur die API für NoSQL hat.

## Inhalt

- [Die Datenbanken](#die-datenbanken)
- [Einstellungen](#einstellungen)
- [Was die Profile ändern](#was-die-profile-ändern)
- [Eine Site installieren](#eine-site-installieren)
- [Tests](#tests)

## Die Datenbanken

| Datenbank | DatabaseImplementation | Port | Stufe | Getestet |
|---|---|---|---|---|
| MongoDB 4.0 und neuer | `mongodb` (`expMongoDB`) | 27017 | ganze Site | ja; 5.0.33 im Workflow, mit den bitweisen Operatoren als Arithmetik |
| FerretDB 2 (PostgreSQL mit der DocumentDB-Erweiterung) | `ferretdb` (`expFerretDB`) | 27017 | ganze Site (gemessen) | FerretDB 2.7.0: die Probe der 18 Operatoren, die der Adapter nutzt, alle beantwortet; `install.php --db=ferretdb` mit dem Site-Paket, Startseite und Anmeldung der Verwaltung 200 |
| Amazon DocumentDB 5.0 | `documentdb` (`expDocumentDB`) | 27017, TLS | Datentabellen erwartet | nein: kein Emulator |
| Azure Cosmos DB for MongoDB, Request Units (4.2) | `cosmosdb` (`expCosmosMongoDB`) | 10255, TLS | Datentabellen erwartet | nein: der Testzeitraum des Emulators ist abgelaufen |
| Azure Cosmos DB for MongoDB vCore | `cosmosdbvcore` (`expCosmosVCoreDB`) | 10260, TLS | ganze Site erwartet | nein: kein Emulator; seine Engine ist DocumentDB, auf der auch FerretDB 2 läuft, FerretDBs Ergebnis ist also das nächste Maß |

FerretDB 1 (über reines PostgreSQL oder SQLite) hat kein `$lookup` und kann keine Site tragen.

## Einstellungen

`site.ini [DatabaseSettings]` gibt Server, Port, User, Password und Database wie für MongoDB; ein leerer Port ist der
des Profils. `[MongoWireSettings]`:

| Einstellung | Bedeutung |
|---|---|
| `Profile` | leer: das Profil des Treibers; `mongodb`, `ferretdb`, `documentdb`, `cosmosdb` oder `cosmosdbvcore` |
| `TLS` | `enabled`, `disabled`; leer: wie das Profil (an für DocumentDB und Cosmos DB) |
| `TLSCAFile` | das CA-Bündel, z. B. Amazons `global-bundle.pem` für DocumentDB |
| `ReplicaSet` | leer: wie das Profil (`rs0` für DocumentDB); `none`: kein Replica Set |
| `RetryWrites` | `enabled`, `disabled`; leer: wie das Profil (aus für FerretDB, DocumentDB und Cosmos DB) |
| `Transactions` | `enabled`, `disabled`; leer: wo der Server sie hat, nicht mit FerretDB, DocumentDB und Cosmos DB |
| `AuthSource`, `ReadPreference` | werden in die Verbindungs-URI geschrieben, wenn gesetzt |
| `URIOptions[]` | weitere Optionen, je `name=wert`, z. B. `URIOptions[]=tlsAllowInvalidCertificates=true` für den Cosmos-DB-Emulator |

## Was die Profile ändern

- **Bitweise Aggregationsoperatoren.** Der Kernel filtert Sprachmasken mit `$bitAnd` (und die SQL-Übersetzung schreibt
  `$bitAnd`, `$bitOr`, `$bitXor`, `$bitNot`). MongoDB hat sie erst ab 6.3, FerretDB, DocumentDB und Cosmos DB gar
  nicht. Wo der Server sie nicht hat, schreibt der Treiber sie als Arithmetik (`$mod`, `$floor`, `$divide`), sobald
  eine Seite eine Konstante ist, was jede Maske des Kernels ist. Damit laufen auch MongoDB 4.0 bis 6.2, wie der
  Assistent verspricht.
- **Retryable Writes.** DocumentDB und Cosmos DB lehnen sie ab; der Treiber schreibt `retryWrites=false` in die URI.
- **TLS und das Replica Set** kommen aus Profil und Einstellungen in die URI.
- **Sortieren auf Cosmos DB.** Cosmos DB (Request Units) sortiert nur nach einem indizierten Feld: der Treiber
  indiziert jede Spalte jeder Tabelle, die er anlegt (`exp_sort_<spalte>`), solange die Collection leer ist, wie Cosmos
  DB es auch für eindeutige Indizes verlangt.
- **`$lookup` mit `let` und `pipeline`.** Der Kernel nutzt es an 19 Stellen. DocumentDB und Cosmos DB (Request Units)
  lehnen es ab; der Treiber schreibt eine Warnung mit der Tabelle. Deshalb sind beide auf der Stufe Datentabellen
  erwartet.
- **Transaktionen** nutzt der Adapter mit MongoDB auf einem Replica Set oder Sharded Cluster, nicht mit den anderen
  Profilen ([Transaktionen](../../hilfe/datenbankadministratoren/mongodb-grenzen-und-betrieb.md#transaktionen)).
- **`$bitsAnySet` auf Cosmos DB.** Cosmos DB (Request Units) hat keine bitweisen Abfrageoperatoren; der Treiber
  schreibt `{ feld: { $bitsAnySet: maske } }` als `$expr` mit derselben Arithmetik.
- **DocumentDB 8.0.** Engine 8.0 bringt die bitweisen Aggregationsoperatoren (8.0.1), korrelierte Unterabfragen und
  Retryable Writes (8.0.2). Auf einem solchen Cluster nutzt `[MongoWireSettings] Profile=mongodb` mit `TLS=enabled` sie
  direkt.
- **FerretDB und Anmeldungen.** PHPs Erweiterung `mongodb` (libmongoc) lehnt das 16-Byte-SCRAM-Salt der
  PostgreSQL-Benutzer ab, mit denen FerretDB 2 anmeldet ("invalid salt length of 16"). FerretDB ohne Anmeldung
  (`FERRETDB_AUTH=false`) in einem privaten Netz oder über einen Unix-Socket betreiben, die PostgreSQL-Anmeldung
  dahinter.

## Eine Site installieren

Der Setup-Assistent listet die Datenbanken direkt nach MongoDB, wenn PHP die Erweiterung `mongodb` hat; der
Kickstarter nimmt `ferretdb`, `documentdb`, `cosmosdb` und `cosmosdbvcore` als `Type` von `[database_choice]`.

## Tests

- `php vendor/bin/phpunit --testsuite mongowire`: die Profile, die Arithmetik der bitweisen Operatoren gegen die von
  PHP, die Verbindungs-URI und die Sortier-Indizes, ohne Server.
- `mongowire-live`: gegen einen Server aus `EXP_MONGOWIRE_URI` mit `EXP_MONGOWIRE_PROFILE`.
- Der GitHub-Workflow „MongoDB wire databases“ (`.github/workflows/mongowire.yml`) führt beide Suiten gegen FerretDB 2
  und MongoDB 5.0 in Containern aus, installiert dann das Site-Paket mit `install.php` und ruft die Startseite und die
  Anmeldung der Verwaltung ab. Die Fehler, die die Installation protokolliert, sind auf beiden dieselben; keiner kommt
  also von FerretDB.
