# Leitfaden für Maintainer

**Worum es geht.** Eine Karte des Kernel-Codes hinter den Headless-Funktionen und Schritt-für-Schritt-Anleitungen für
die Änderungen, die Maintainer am häufigsten vornehmen: ein Feld, eine Datentyp-Zuordnung, eine Mutation, eine
Ereignisart, eine Schema-Erweiterung; die Tests, die sie abdecken; und die Release-Checkliste.

**Wann Sie es brauchen.** Bevor Sie etwas unter `kernel/classes/graphql/`, an den API-Schlüsseln, an der CORS-Schicht
oder am Ereignisjournal ändern oder eine Erweiterung schreiben, die das Schema erweitert.

**Kurzes Beispiel**: eine Schema-Erweiterung, die die Root-Abfrage `ping` hinzufügt (legen Sie sie in eine Erweiterung
und tragen Sie sie in `SchemaExtensionList[]` ein).

```php
<?php
use GraphQL\Type\Definition\Type;

class myGraphQLPingExtension implements expGraphQLSchemaExtension
{
    public function isAvailable() { return true; }
    public function name() { return 'myping/1'; }                 // Teil des Schema-Hashes
    public function datatypes() { return array(); }
    public function fieldMapping( array $attribute, expGraphQLTypes $types ) { return null; }
    public function locationFields( expGraphQLTypes $types ) { return array(); }
    public function queryFields( expGraphQLTypes $types )
    {
        return array( 'ping' => array( 'type' => Type::nonNull( Type::string() ), 'description' => 'Answers pong.',
                                       'resolve' => function () { return 'pong'; } ) );
    }
}
```

```ini
# extension/myext/settings/graphql.ini.append.php
[GraphQLSettings]
SchemaExtensionList[]=myGraphQLPingExtension
```

```bash
php bin/php/ezpgenerateautoloads.php -e && php bin/php/ezcache.php --clear-tag=ini --allow-root-user
./console exp:graphql:query '{ ping }'      # {"data":{"ping":"pong"}, ...}
```

## Inhalt

1. [Wo der Code liegt](#wo-der-code-liegt)
2. [Entwurfsregeln](#entwurfsregeln)
3. [Wie eine Anfrage durch die Klassen fließt](#wie-eine-anfrage-durch-die-klassen-fließt)
4. [Ein Feld hinzufügen](#ein-feld-hinzufügen)
5. [Einen Datentyp hinzufügen](#einen-datentyp-hinzufügen)
6. [Eine Mutation hinzufügen](#eine-mutation-hinzufügen)
7. [Eine Ereignisart hinzufügen](#eine-ereignisart-hinzufügen)
8. [Eine Einstellung hinzufügen](#eine-einstellung-hinzufügen)
9. [Meldungen und Übersetzungen](#meldungen-und-übersetzungen)
10. [Die Tests](#die-tests)
11. [Die Gates ausführen](#die-gates-ausführen)
12. [Die Release-Checkliste](#die-release-checkliste)
13. [Das SDK im Gleichschritt halten](#das-sdk-im-gleichschritt-halten)

## Wo der Code liegt

| Pfad | Was |
|---|---|
| `kernel/classes/graphql/expgraphql.php` | `expGraphQL`: Zugriff auf Einstellungen (`setting()`, `intSetting()`, `listSetting()`), `isEnabled()`, `loadLibrary()`, der Zustand der Bibliothek |
| `expgraphqlserver.php` | `expGraphQLServer`: Parsen der Anfrage, gespeicherte Abfragen, die Antwort, Validierungsregeln, Formatierung der Fehler und Codes |
| `expgraphqlcontext.php` | `expGraphQLContext`: wer fragt, wie angemeldet, Request-ID, Cache-Tags, Batch-Loader, Audit, Writer |
| `expgraphqlschemabuilder.php` | `expGraphQLSchemaBuilder`: das Schema eines Siteaccess, sein Hash, die Root-`Query` |
| `expgraphqltypes.php` | `expGraphQLTypes`: jeder Kernel-Typ (`Content`, `Location`, Connections, Werttypen), Erweiterungs-Hooks |
| `expgraphqlclasscatalogue.php` | die Klassen und Attribute, die das Schema zeigt (`ClassList[]`, `HiddenFieldList[]` ...) |
| `expgraphqlnaming.php` | Typ- und Feldnamen (`NamingStyle`, reservierte Namen) |
| `expgraphqlfieldmapper.php` | Datentyp → GraphQL-Typ und Resolver |
| `expgraphqlrepository.php`, `expgraphqlcontent.php`, `expgraphqllocation.php`, `expgraphqlconnection.php`, `expgraphqlsearchconnection.php`, `expgraphqlbatchloader.php` | Lesen von Inhalten über die Richtlinien des Benutzers, Paginierung, Batching |
| `expgraphqlimage.php`, `expgraphqlrichtext.php` | Wertobjekte von Bildern und Rich Text |
| `expgraphqlmutations.php`, `expgraphqlwriter.php`, `expgraphqlfieldinput.php`, `expgraphqlupload.php`, `expgraphqluploadcheck.php`, `expgraphqldraftcontent.php` | Mutationen, Schreiben, Feldeingaben, Uploads |
| `expgraphqlpreviewtoken.php` | Vorschau-Token |
| `expgraphqlpersistedqueries.php` | der Speicher der gespeicherten Abfragen |
| `expgraphqlresponsecache.php` | der Antwort-Cache, die frühe Antwort, ETags, Cache-Tag-Header, Cache der Anmeldedaten |
| `expgraphqlratelimiter.php` | Ratenlimits |
| `expgraphqlevents.php`, `expgraphqleventlistener.php`, `expgraphqleventkinds.php`, `expgraphqleventextension.php` | das Journal, der Listener, Ereignisarten von Paketen |
| `expgraphqlwebhooks.php`, `expgraphqlwebhookqueuehandler.php` | Webhooks, der expqueue-Handler |
| `expgraphqlsubscriptions.php` | Subscriptions, SSE |
| `expgraphqlschemaextension.php`, `expgraphqlschemaextensions.php`, `expgraphqlmutationextension.php` | die Erweiterungs-Interfaces und ihr Laden |
| `extensions/` | die mitgelieferten Erweiterungen: Tags (`expGraphQLTagsExtension`), Layouts (`expGraphQLLayoutsExtension`) |
| `rest/` | `expGraphQLRestProvider` (Routen), `expGraphQLRestController`, die Antwortklassen |
| `expgraphqlmessage.php`, `expgraphqlerror.php` | übersetzte Meldungen; Fehlercodes |
| `expgraphqlsetup.php`, `expgraphqlstarter.php`, `expgraphqlbench.php` | Setup > GraphQL, Starter, Benchmarks |
| `kernel/graphql/module.php`, `kernel/private/classes/views/graphql/` | das Modul `graphql` (Playground, Sitzungs-Endpunkt) |
| `kernel/private/classes/commands/expgraphql*.php`, `bin/php/expgraphql*.php` | die Konsolenbefehle |
| `kernel/private/classes/cronjobs/graphqlwebhooks.php` | der Cron-Teil |
| `kernel/classes/apikey/expapikey.php`, `kernel/private/rest/classes/auth/apikey_*.php` | persönliche API-Schlüssel |
| `kernel/private/rest/classes/cors.php` | `expRestCors` |
| `index_rest.php` | der Hook der frühen Antwort ganz oben |
| `settings/graphql.ini`, `settings/rest.ini`, `settings/expqueue.ini` | Einstellungen mit ihrer Dokumentation |
| `share/graphql/starters/` | die Starter-Kits |
| `tests/tests/kernel/classes/graphql/` | die Tests |
| `doc/eng-us/features/6.0/graphql.md`, `doc/eng-us/headless/` | die Dokumentation |

Die Schema-Erweiterung der Migrationen (`expMigrationGraphQLExtension`) liegt beim Migrationscode; expwt und
cjw_newsletter bringen ihre eigenen Erweiterungen mit.

## Entwurfsregeln

Diese gelten für jede Änderung; Reviews prüfen sie.

1. **Die Richtlinien des Benutzers entscheiden.** Jeder Resolver liest über die Fetch-Funktionen des Kernels mit
   Rechteprüfungen (`canRead()`, `checkAccess()`); nie ein direkter Datenbankzugriff, der sie umgeht. Was der Benutzer
   nicht lesen darf, ist `null` oder wird weggelassen, nie ein Fehler, der bestätigt, dass es existiert.
2. **Die Operationen des Kernels schreiben.** Mutationen laufen über `eZOperationHandler` (Workflows laufen) oder
   dieselben Sammlungsfunktionen, die die Administration verwendet, in einer Transaktion, mit Audit
   (`expGraphQLMutations::run()`), Cache-Ablauf und einem Journalereignis.
3. **Keine Bibliothek, kein Schaden.** Klassen, die die frühe Antwort, das Journal oder die Fehlercodes brauchen,
   dürfen nicht von webonyx abhängen (`expGraphQLError`, `expGraphQLEvents`, `expGraphQLRateLimiter`,
   `expGraphQLResponseCache`). Dateien, die die Bibliothek verwenden, werden erst geladen, nachdem
   `expGraphQL::loadLibrary()` erfolgreich war.
4. **Persistente Worker.** Velocity bedient viele Anfragen je Prozess: kein Anfragezustand in Statics (setzen Sie ihn je
   Anfrage zurück, wie es `expApiKeyRest::reset()` und die Request-ID des Listeners tun); ein neuer `expGraphQLContext`
   je Anfrage.
5. **Stabiler Vertrag.** Fehlercodes, Kernel-Felder, Header, Ereignisfelder und Übertragungsformate wachsen nur (siehe
   [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md)).
6. **Bündeln, nicht schleifen.** Ein Feld, das für jedes Element einer Liste etwas auflöst, verwendet einen Batch-Loader
   (`$ctx->loader( kind, language, batch )`) und gibt ein `\GraphQL\Deferred` zurück.
7. **Cache-Tags.** Ein Resolver, der Inhalte zeigt, vermerkt seine Tags (`$ctx->noteContent()`, `noteCacheTags()`,
   `expGraphQLTypes::noteListTags()`); eine neue Art von Antwort ohne Tags lässt gecachte Frontends veralten.
8. **Keine personenbezogenen Daten im Journal oder in Webhooks** über das hinaus, was der Datensatz ohnehin trägt; die
   Ereignisfelder von Paketen werden darauf geprüft.
9. **Jede Meldung übersetzbar** über `expGraphQLMessage::tr()`.
10. **Jede Änderung dokumentiert** in beiden Sprachen (`doc/eng-us/`, `doc/ger-de/`).

## Wie eine Anfrage durch die Klassen fließt

```
index_rest.php ── expGraphQLResponseCache::serveEarly()  (HIT → answer, exit)
   └─ ezpKernelRest ─ CORS (expRestCors) ─ auth (expApiKeyRest / OAuth) ─ route (expGraphQLRestProvider)
        └─ expGraphQLRestController::doQuery()
             ├─ expGraphQL::isEnabled(), loadLibrary()
             ├─ expGraphQLServer::parseHttpRequest()
             ├─ expGraphQLRateLimiter::hitRequest()
             ├─ expGraphQLSchemaBuilder::fromSettings()  (catalogue, naming, types, field mapper, extensions)
             ├─ new expGraphQLContext( user, authMode, repository, baseUrl )
             └─ expGraphQLServer::respond()
                  ├─ resolvePersisted() (store, APQ, PersistedQueriesOnly)
                  ├─ response cache lookup / write, credential cache
                  └─ execute(): parse, mutation refusal, validation rules, GraphQL::executeQuery(), formatError()
```

Mutationen: `expGraphQLMutations::fields()` → Resolver → `run()` (Audit-Beginn, `expGraphQLWriter::<op>()`, Audit-Ende,
`expireCache()`, `expGraphQLEventListener::mutation()`). Ereignisse: Kernel-Hooks → `expGraphQLEventListener::note()` →
Ende der Anfrage → `expGraphQLEvents::append()`; gelesen von `expGraphQLWebhooks::dispatch()/deliver()` und
`expGraphQLSubscriptions::stream()`.

## Ein Feld hinzufügen

**Ein Feld, das jeder Inhalt hat** (`Content`): Fügen Sie es zu `expGraphQLTypes::contentFields()` hinzu, das vom
Interface und von jedem Klassentyp gemeinsam genutzt wird. Bevor Sie das tun: Ein Feldname, den auch ein
Klassenattribut haben könnte, kollidiert (das Attribut wird in `<name>_field` umbenannt, was das Schema dieser Klassen
ändert): Bevorzugen Sie Namen, die als Attributbezeichner unwahrscheinlich sind, und tragen Sie die reservierten Namen
in `expGraphQLNaming` ein.

```php
'mainNodeDepth' => array( 'type' => Type::int(), 'description' => 'The depth of the main location.',
    'resolve' => function ( expGraphQLContent $c ) {
        $main = $c->mainLocation();
        return $main instanceof expGraphQLLocation ? $main->depth() : null;
    } ),
```

**Ein Feld von `Location`** aus einer Erweiterung: `locationFields()` einer Schema-Erweiterung. **Eine Root-Abfrage** aus
einer Erweiterung: `queryFields()`. Im Kernel: `expGraphQLSchemaBuilder` (die Root-`Query`).

**Checkliste für ein neues Feld:**

1. Über die Richtlinien lesen; `null`, wenn nicht lesbar.
2. Cache-Tags für das vermerken, was es zeigt.
3. Bündeln, wenn es je Element einer Liste aufgelöst wird.
4. Beschreibung im Schema (ein Satz; Clients sehen sie in ihren Werkzeugen).
5. Tests: `expGraphQLSchemaTest` (das Feld ist da, sein Typ), ein Verhaltenstest (was es antwortet, für einen Benutzer,
   der lesen darf, und einen, der es nicht darf).
6. Dokumentation: [GraphQL-API-Referenz](graphql-referenz.md) (EN und DE), die Funktionsseite.
7. Der Schema-Hash ändert sich: Erwähnen Sie es im Changelog („erzeugen Sie Ihre Typen neu“).

## Einen Datentyp hinzufügen

Ein Datentyp ohne Zuordnung ist ein `String` mit seinem `toString()`. Um ihm einen Typ zu geben:

**In einer Erweiterung** (bevorzugt für den Datentyp einer Erweiterung): Implementieren Sie `datatypes()` und
`fieldMapping()` einer Schema-Erweiterung:

```php
public function datatypes() { return array( 'myrating' ); }

public function fieldMapping( array $attribute, expGraphQLTypes $types )
{
    if ( $attribute['datatype'] !== 'myrating' )
        return null;
    $type = $types->register( 'MyRating', function () {
        return new \GraphQL\Type\Definition\ObjectType( array( 'name' => 'MyRating', 'fields' => array(
            'stars' => array( 'type' => \GraphQL\Type\Definition\Type::int() ),
            'votes' => array( 'type' => \GraphQL\Type\Definition\Type::nonNull( \GraphQL\Type\Definition\Type::int() ) ),
        ) ) );
    } );
    return array( $type, function ( eZContentObjectAttribute $field, expGraphQLContext $ctx, array $args ) {
        $content = $field->content();
        return array( 'stars' => $field->hasContent() ? (int)$content['stars'] : null, 'votes' => (int)$content['votes'] );
    } );
}
```

- `$types->register( name, factory )` erzeugt einen Typ einmal je Schema; der Name darf weder einer sein, den eine
  Inhaltsklasse annehmen könnte, noch ein Kernel-Name (`expGraphQLNaming::RESERVED_TYPES`).
- Der Resolver bekommt das Attribut der gelesenen Übersetzung; geben Sie `null` für ein leeres Feld zurück, `[]` für
  eine leere Liste.
- Ein relationsartiger Wert verwendet einen Batch-Loader.

**Im Kernel** (für einen Datentyp des Kernels): Fügen Sie ihn zu `expGraphQLFieldMapper::MAPPED` und einen `case` in
`mapping()` hinzu, einen Werttyp in `expGraphQLTypes` (und seinen Namen in `RESERVED_TYPES`) sowie
`expGraphQLDatatypesTest`. Wenn sein Wert eine Datei ist, fügen Sie ihn zu `expGraphQLFieldInput::FILE_DATATYPES` hinzu,
damit er nur per Upload geschrieben wird.

**Schreiben.** `FieldInput.value` läuft über das `fromString()` des Datentyps; stellen Sie sicher, dass es liest, was
`toString()` schreibt. Dokumentieren Sie das Format in [Datentypen in GraphQL](datentypen.md) und in
[exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes#readme).

## Eine Mutation hinzufügen

**Im Kernel:** Fügen Sie ein Feld zu `expGraphQLMutations::fields()` und eine Methode zu `expGraphQLWriter` hinzu, und
führen Sie sie über `expGraphQLMutations::run()` aus:

```php
'renameContent' => array(
    'type' => $payload,
    'description' => 'Sets the name field of content (content/edit).',
    'args' => array( 'id' => array( 'type' => Type::nonNull( Type::int() ) ), 'name' => array( 'type' => Type::nonNull( Type::string() ) ) ),
    'resolve' => function ( $root, $args, expGraphQLContext $ctx ) {
        return expGraphQLMutations::run( 'renameContent', $ctx, $args, array( 'type' => 'object', 'id' => (int)$args['id'] ),
            function ( expGraphQLWriter $writer ) use ( $args ) {
                return $writer->update( array( 'id' => $args['id'], 'fields' => array( array( 'identifier' => 'name', 'value' => $args['name'] ) ) ) );
            } );
    },
),
```

`run()` zeichnet das Audit auf (`content.graphql.mutation` oder `.failed` mit dem Grund), lässt den Antwort-Cache
ablaufen, sofern der Status nicht `CANCELLED` ist, und schreibt das Ereignis `mutation`. Die Writer-Methode prüft die
Richtlinien (werfen Sie `expGraphQLWriter::forbidden()` / `notFound()`), verwendet die Operation des Kernels
(`eZOperationHandler::execute( 'content', '<op>', ..., null, true )`), wo es eine gibt, damit Workflows laufen, bildet
Workflow-Ergebnisse mit `workflowStatus()` ab und gibt `status`, `contentId`, `nodeId`, `version`, `content` zurück.

**In einer Erweiterung:** Implementieren Sie `expGraphQLMutationExtension::mutationFields()`; der Resolver muss zuerst
`expGraphQLMutations::refusal( $ctx )` aufrufen und werfen, was es zurückgibt. Eine Mutation, die anonymen Aufrufern
offensteht (eine Newsletter-Anmeldung), deklariert außerdem `anonymousMutationFields()` und schützt sich selbst (eigene
Rechteprüfung und eigenes Ratenlimit), da `refusal()` den anonymen Benutzer ablehnen würde.

**Checkliste:** Richtlinien; die Operation und ihre Workflows; Hinweise zur Idempotenz (kann eine Wiederholung
duplizieren?); Audit; Cache; Ereignis; Status von `ContentPayload`; `expGraphQLMutationsTest` (erlaubt, abgelehnt je
Regel, die Audit-Zeilen, das Ereignis); Dokumentation (Referenz EN/DE, das SDK-Paket
[exponentialcms-write](https://github.com/se7enxweb/exponentialcms-write#readme)).

## Eine Ereignisart hinzufügen

**Für ein Paket:** Implementieren Sie `expGraphQLEventExtension::eventKinds()` an der Schema-Erweiterung der
Erweiterung und rufen Sie `expGraphQLEventListener::packageEvent( $kind, $fields, $objectId, $nodeIds )` dort auf, wo es
geschieht. Der Kernel validiert die Deklaration (Segmente, Länge, `object`/`policy`, höchstens 20 typisierte Felder),
behält nur deklarierte Felder und führt die Art in `exp:graphql:status` auf. Empfänger bekommen sie nur, wenn sie sie
nennen. Halten Sie personenbezogene Daten aus den Feldern heraus.

**Für den Kernel:** Eine neue Kernart ist eine Vertragsänderung. Fügen Sie die Konstante zu `expGraphQLEvents` hinzu,
nehmen Sie sie in `EXPLICIT` auf (nur gesendet, wenn sie genannt wird, damit bestehende Empfänger nicht überrascht
werden), rufen Sie den Listener im Kernel dort auf, wo es geschieht (immer über `note()`, geschrieben am Ende der
Anfrage), fügen Sie sie zu `ContentEventKind`, dem `JournalEventKind` des SDK und `tagsForEvent()` hinzu und
dokumentieren Sie sie in [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md).
Tests: `expGraphQLRealTimeTest`, `expGraphQLEventKindsTest`.

## Eine Einstellung hinzufügen

1. Fügen Sie sie zu `settings/graphql.ini` (oder `rest.ini`) hinzu, mit einem Kommentar, der sagt, was sie tut, welche
   Werte sie hat und was ihr Standardwert ist (der Kommentar ist die erste Dokumentation).
2. Lesen Sie sie über `expGraphQL::setting( 'Name', <default> )` / `intSetting()` / `listSetting()`, mit demselben
   Standardwert im Code, damit sich eine Installation mit einer alten Einstellungsdatei korrekt verhält.
3. Wenn die frühe Antwort sie braucht, merken Sie sie sich mit dem Cache-Eintrag (die frühe Antwort liest keine
   Einstellungen).
4. Zeigen Sie sie in `exp:graphql:status` und unter Setup > GraphQL, wenn Betreiber sie brauchen.
5. Dokumentieren Sie sie: die Beispielseiten (`doc/eng-us/examples/ini-settings/graphql/`), die Funktionsseite, die
   Einstellungstabellen dieser Seiten; auch auf Deutsch.
6. Wenn sie das Schema ändert, nehmen Sie sie in den Schema-Hash auf.

## Meldungen und Übersetzungen

Jeder Text, den ein Client oder ein Betreiber sieht, läuft über `expGraphQLMessage::tr( 'English text with %placeholders.',
array( '%placeholder' => $value ) )`. Der Kontext ist `kernel/graphql`; Übersetzungen liegen in
`share/translations/<language>/translation.ts` jedes Administrationskatalogs. Die Sprache folgt `Accept-Language`
(`expGraphQLMessage::useLanguage()`, je Anfrage gesetzt), sonst der Locale des Siteaccess. Übersetzen Sie keine
Spezifikationsmeldungen der Bibliothek und nicht `PersistedQueryNotFound`/`PersistedQueryNotSupported` (Apollo liest
sie). Fügen Sie neue Texte zu den Katalogen hinzu (die Übersetzungstests führen fehlende auf).

## Die Tests

`tests/tests/kernel/classes/graphql/`:

| Test | Deckt ab |
|---|---|
| `expGraphQLSchemaTest` | das Schema, die Benennung, verborgene Klassen und Felder, den Hash |
| `expGraphQLDatatypesTest` | jede Datentyp-Zuordnung |
| `expGraphQLRestTest` | den HTTP-Endpunkt: Parsen, Status, Header |
| `expGraphQLQueryBudgetTest` | Tiefe, Komplexität, Listenlimits |
| `expGraphQLSearchTest` | die Suche |
| `expGraphQLMutationsTest`, `expGraphQLWriterSectionsStatesSqliteTest`, `expGraphQLMutationExtensionTest` | Mutationen, Sektionen und Zustände (SQLite), Mutationen von Erweiterungen |
| `expGraphQLPersistedQueriesTest`, `expGraphQLResponseCacheTest` | gespeicherte Abfragen, den Cache, frühe Antworten |
| `expGraphQLRateLimiterTest` | Ratenlimits |
| `expGraphQLRealTimeTest`, `expGraphQLEventKindsTest`, `expGraphQLWebhookQueueLiveTest` | das Journal, Webhooks, Subscriptions, Ereignisarten von Paketen, Zustellung über die Warteschlange |
| `expGraphQLTagsExtensionTest`, `expGraphQLLayoutsExtensionTest`, `expMigrationGraphQLExtensionTest` | die mitgelieferten Erweiterungen |
| `expGraphQLLayoutsEditorTest`, `expGraphQLLayoutsEditorSqliteTest` | der Layout-Editor: Entwürfe, Blöcke nach uuid, Veröffentlichen, Vorschauen, `lay<id>` (der SQLite-Test braucht explayouts 1.4.58 über `EXP_TEST_EXPLAYOUTS_PATH`) |
| `expGraphQLWriterDraftsSqliteTest` | `updateDraft`, `discardDraft`, `publishDraft(expectedVersion:)` auf SQLite |
| `expGraphQLMessageTest` | übersetzte Meldungen |
| `expGraphQLSetupTest`, `expGraphQLStarterTest`, `expGraphQLBenchTest` | Administration, Starter, Bench |
| `expGraphQLLibraryMissingTest` | die API ohne die Bibliothek |

Die API-Schlüssel und CORS haben eigene Tests unter `tests/tests/kernel/private/restapi/` (`expRestCorsTest`,
Schlüsseltests). `tests/test-map.json` ordnet Quelldateien den Tests zu, die das schnelle Gate für sie ausführt.

Führen Sie eine einzelne Testdatei aus (nie ein ganzes Verzeichnis per Pfad):

```bash
php vendor/bin/phpunit --no-coverage tests/tests/kernel/classes/graphql/expGraphQLMutationsTest.php
```

Die Vertragstests des SDK laufen gegen eine Testinstallation: `EXPONENTIAL_CONTRACT_URL=https://test.example.com npm run
test:contract` in [exponentialcms-client](https://github.com/se7enxweb/exponentialcms-client#readme). Richten Sie sie nie auf
die Produktion.

## Die Gates ausführen

Vor einem Push auf `main` des Kernels dieselben Prüfungen, die die Continuous Integration ausführt: PHP-Lint (8.3 und
8.0), das Manifest (`share/filelist.md5`-Zeilen jeder geänderten Datei), phpcs auf dem Diff, PHPStan und die
PHPUnit-Tests, die den geänderten Dateien zugeordnet sind. Der schnelle Modus führt sie nur für die geänderten Dateien
aus. Die vollständigen Suiten laufen in der CI und vor einem Release. Die Manifestzeile einer geänderten Datei ist ihr
md5 im committeten Zustand; auch eine Dokumentationsseite steht im Manifest.

## Die Release-Checkliste

Für ein Release, das die Headless-Funktionen ändert:

1. **Vertrag.** Kein Fehlercode, kein Kernel-Feld, kein Header, kein Ereignisfeld und kein Übertragungsformat
   umbenannt, entfernt oder in seiner Bedeutung geändert ([Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md)).
   Neue Ereignisarten des Kernels sind explizit.
2. **Schema.** `exp:graphql:schema` vorher und nachher auf einer Referenzinstallation; jeder Unterschied beabsichtigt
   und im Changelog.
3. **Einstellungen.** Neue Einstellungen in der INI-Datei, den Beispielseiten und diesen Seiten dokumentiert;
   Standardwerte sicher.
4. **Sicherheit.** Richtlinien an jedem neuen Resolver; nichts lesbar, was es vorher nicht war; Mutationen auditiert;
   keine personenbezogenen Daten in Ereignissen; CSRF für Sitzungen; Schlüssel nur aus dem Header.
5. **Persistente Worker.** Kein Anfragezustand in Statics; unter Velocity getestet.
6. **Tests.** Die zugeordneten Tests und die vollständigen Suiten bestehen; neues Verhalten hat Tests (erlaubt und
   abgelehnt).
7. **Performance.** `exp:graphql:bench` auf einer Referenzinstallation: gecachte Zeilen innerhalb von 33 ms.
8. **Dokumentation.** Diese Seiten und die Funktionsseite auf Englisch und Deutsch aktualisiert, der Changelog
   (`doc/changelogs/6.0/<version>.md`) führt jede Änderung mit `Added:`/`Updated:`/`Removed:`/`Renamed:` auf, die
   [Tabelle zur Geschichte](kompatibilitaet-und-upgrades.md#die-geschichte-der-headless-funktionen) erweitert.
9. **Manifest.** `share/filelist.md5` für jede geänderte Datei aktuell.
10. **SDK.** Die Vertragstests des Clients bestehen gegen den Release-Kandidaten; SDK-Pakete, die die neue Funktion
    brauchen, geben die Kernel-Version an.
11. **Versionsnummern.** Aus den vorhandenen Tags gewählt (`git tag -l 'v*' --sort=version:refname`, `gh release
    list`), nie aus dem Gedächtnis; ein veröffentlichter Tag wird nie verschoben: Ein Fehler wird durch die nächste
    Version behoben.

## Das SDK im Gleichschritt halten

| Kernel-Änderung | Zu aktualisierendes SDK-Paket |
|---|---|
| neuer Fehlercode | `exponentialcms-client` (`errors.ts`, die Codeliste) |
| neues Feld oder neuer Typ | `exponentialcms-codegen` (falls es besondere Behandlung braucht), `exponentialcms-query` |
| neue Datentyp-Zuordnung oder neues String-Format | `exponentialcms-datatypes` |
| Änderungen am Rich Text | `exponentialcms-richtext` |
| neue Mutation | `exponentialcms-write` |
| neue Ereignisart oder neues Ereignisfeld | `exponentialcms-client` (`events.ts`, `cache-tags.ts`) |
| neuer Header | `exponentialcms-client` (`ClientResult`), die CORS-Hinweise (`ExposedHeaders[]`) |
| neue Tag-Art | `expGraphQLEvents::purgeTags()` des Kernels, `exponentialcms-client` (`tagsForEvent()`), die Framework-Pakete |

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md) ·
  [GraphQL-API-Referenz](graphql-referenz.md) · [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md)
- Die Funktionsseite: [Die GraphQL-API, „Schema-Erweiterungen“](../funktionen/6.0/graphql.md#schema-erweiterungen)
