# Funktionsbereiche: Operationen auf dem Vertrag

**Was das ist.** Die Content-REST-API und die GraphQL-API beschreiben die Inhaltsklassen einer Website
([Die Content-REST-API und der Vertrag](rest-und-openapi.md)). Funktionsbereiche (Feature-Sets) fügen alles Weitere
hinzu, was ein Headless-Client braucht, etwa Suchvorschläge, Bildvarianten, Versionsvergleiche, Benachrichtigungen
oder den Zustand der Website, und zwar als **Operationen** auf demselben Vertrag. Jede Operation wird genau einmal in
PHP beschrieben, mit einem JSON Schema für ihre Eingabe und ihre Antwort. Aus dieser einen Beschreibung erzeugt der
Kernel:

- eine REST-Route unterhalb von `/api/content/v1`,
- ein Wurzelfeld der GraphQL-API (`Query.<name>` oder `Mutation.<name>`),
- einen Pfad im OpenAPI-Dokument und die passenden Typen in der SDL,
- einen Teil des Schema-Hashes (`X-Exponential-Schema`), den `exp:api:contract:check` vergleicht,
- die Liste der Operationen, die eine Anfrage aufrufen darf (`/api/content/v1/operations`).

Für beide Transportwege gelten dieselbe Eingabe und dieselben Prüfungen, daher liefern REST und GraphQL dieselbe
Antwort.

**Optional, immer.** In einer neuen Installation ist kein Bereich eingeschaltet. Ein Bereich antwortet nur, wo die
Content-API eingeschaltet ist (`rest.ini [ContentApiSettings] Enabled`) **und** der Bereich in `rest.ini
[ApiOperationSettings] EnabledSetList[]` steht. Solange kein Bereich eingeschaltet ist, sind das OpenAPI-Dokument, die
SDL und ihre Hashes genau so wie vor den Funktionsbereichen. Nichts davon braucht Node.js.

## Die Bereiche

| Bereich (`EnabledSetList[]`) | Seite |
|---|---|
| `operations` | diese Seite (kommt mit dem ersten Bereich) |
| `services` | [Die Dienste-Brücke](dienste-bruecke.md) |
| `health` | [Zustand und Status](zustand-und-status.md) |
| `tron` | [Der Werkzeugkatalog von tron](tron-werkzeuge.md) |
| `search` | [Suche](suche.md) |
| `media` | [Medien](medien.md) |
| `i18n` | [Sprachen (i18n)](sprachen-i18n.md) |
| `seo` | [SEO und Routing](seo-und-routing.md) |
| `webhooks` | [Die Webhooks-API](webhooks-api.md) |
| `account` | [Konten (Selbstbedienung)](konten.md) |
| `sites` | [Mehrere Sites](mehrere-sites.md) |
| `audit`, `analytics` | [Analyse und Audit](analyse-und-audit.md) |
| `bulk`, `migration` | [Massenoperationen und Content-Jobs](massenoperationen-und-jobs.md) |
| `events` | [Der Ereignis-Feed](ereignis-feed.md) |
| `forms` | [Formulare](formulare.md) |
| `commerce` | [Handel](handel.md) |
| `access` | [Zugriff: was darf ich?](zugriff.md) |
| `navigation` | [Navigation](navigation.md) |
| `objects` | [Beziehungen, Zustände, Sektionen und Papierkorb](objekte.md) |
| `cache` | [Cache: Zustand und Leeren](cache.md) |
| `mailpreferences` | [E-Mail-Einstellungen und Einwilligung](mail-einstellungen.md) |
| `bookmarks` | [Lesezeichen](lesezeichen.md) |
| `community` | [Community: Kommentare, Bewertungen, Umfragen](community.md) |
| `feeds` | [Feeds als JSON Feed](feeds.md) |
| `export` | [Inhalte als PDF](pdf-export.md) |
| `editorial` | [Versionen und redaktionelle Arbeit](versionen-und-redaktion.md) |
| `notifications` | [Benachrichtigungen](benachrichtigungen.md) |
| `links` | [Links](links.md) |
| `roles` | [Rollen](rollen.md) |
| `urlaliases` | [URL-Aliase und Platzhalter](url-aliase.md) |
| `contentclasses` | [Inhaltsklassen](inhaltsklassen.md) |
| `users` | [Benutzerverzeichnis](benutzer.md) |
| `workflows` | [Workflows](workflows.md) |
| `collaboration` | [Kollaboration](kollaboration.md) |

Erweiterungen bringen eigene Bereiche mit (eZ Tags, der Newsletter, der Helpdesk ...); ihre Dokumentation führt sie auf.

## Inhalt

- [Einen Bereich einschalten](#einen-bereich-einschalten)
- [Was eine Anfrage sieht](#was-eine-anfrage-sieht)
- [Eine Operation aufrufen](#eine-operation-aufrufen)
- [Fehler](#fehler)
- [Einen Funktionsbereich schreiben (für Autoren von Erweiterungen)](#einen-funktionsbereich-schreiben-für-autoren-von-erweiterungen)
- [Wie aus der Beschreibung OpenAPI und GraphQL werden](#wie-aus-der-beschreibung-openapi-und-graphql-werden)
- [Veraltung und die Vertragsprüfung](#veraltung-und-die-vertragsprüfung)
- [Generierte Clients](#generierte-clients)
- [Einstellungen](#einstellungen)
- [Tests](#tests)
- [Verwandte Seiten](#verwandte-seiten)

## Einen Bereich einschalten

In `settings/override/rest.ini.append.php` (oder in der `rest.ini.append.php` eines Siteaccess):

```ini
[ApiOperationSettings]
EnabledSetList[]=health
```

Danach den INI-Cache und die GraphQL-Caches leeren:

```bash
php bin/php/ezcache.php --clear-tag=ini --allow-root-user
php bin/php/ezcache.php --clear-id=graphql --allow-root-user
```

Der Bereich `operations` kommt mit dem ersten eingeschalteten Bereich, der verfügbar ist: Ein Bereich, den eine
Erweiterung für sich selbst einschaltet (`newsletter` von `cjw_newsletter`), fügt nichts hinzu, auch nicht
`operations`, solange sein eigener Schalter noch aus ist. Welche Bereiche es gibt, hängt von der
Kernel-Version und den aktiven Erweiterungen ab; `./console exp:api:openapi:export` zeigt ihre Pfade, und jeder
Bereich hat in diesem Abschnitt eine eigene Seite.

## Was eine Anfrage sieht

Das OpenAPI-Dokument (`/api/openapi.json`), die SDL (`/api/graphql/schema.graphql`), das GraphQL-Schema und
`/api/content/v1/operations` zeigen nur die Operationen, die die Anfrage aufrufen darf:

| `policy` der Operation | Sichtbar für |
|---|---|
| `public` | alle |
| `user` | angemeldete Benutzer |
| `array( module, function )` | Benutzer, deren Rollen diese Richtlinie gewähren (für die Liste zählt jede Einschränkung als gewährt; der Aufruf prüft das Objekt) |
| `internal => true` | nie für eine öffentliche Anfrage (anonym oder ein öffentlicher Leseschlüssel), unabhängig von der Richtlinie |

Im Dokument stehen nur die Komponenten-Schemas, die die gezeigten Operationen verwenden. Der Schema-Hash deckt ab,
was gezeigt wird; zwei Benutzer mit unterschiedlichen Rechten können also zwei Hashes sehen. Ein generierter Client
vergleicht den Hash, aus dem er erzeugt wurde, mit dem seiner eigenen Anfragen.

Die Konsole (`exp:api:openapi:export`, `exp:graphql:schema:export`) zeigt jede eingeschaltete Operation.

```bash
curl -s https://www.example.com/api/content/v1/operations
```

```json
{"hash":"3f1c0e9a2b7d",
 "sets":[{"set":"health","description":"Health and status of the installation.","version":"1","operations":3},
         {"set":"operations","description":"The operations of the contract: what this request may call.","version":"1","operations":2}],
 "operations":[{"id":"health.live","set":"health","kind":"query","method":"GET","path":"/health/live",
                "graphqlField":"Query.healthLive","summary":"...","scope":"read","deprecated":null,"events":[]}, "..."]}
```

`/api/content/v1/operations/{id}` (Operation `operations.get`, GraphQL `operationsGet`) liefert eine Operation mit dem JSON Schema ihrer Eingabe und ihrer Antwort.

## Eine Operation aufrufen

Eine Abfrage-Operation (`query`) ist ein `GET`. Ihre Argumente sind die Pfadparameter und der Query-String; eine
Liste wird durch Kommas getrennt (`states=draft,published`), ein Wahrheitswert ist `true` oder `false`.

```bash
curl -s 'https://www.example.com/api/content/v1/operations?set=health'
```

Dasselbe in GraphQL; der Feldname ist die ID in Camel Case (`operations.list`: `operationsList`):

```graphql
{ operationsList(set: "health") { hash operations { id graphqlField summary } } }
```

Eine ändernde Operation (`mutation`) ist ein `POST`, `PUT`, `PATCH` oder `DELETE` mit einem JSON-Body, in GraphQL
`Mutation.<name>`:

```bash
curl -s -X POST https://www.example.com/api/content/v1/search/saved \
  -H 'Authorization: Bearer expk_...' -H 'Content-Type: application/json' \
  -d '{"name":"Weekly news","query":"news"}'
```

Eine Anfrage läuft als ihr Benutzer: anonym, mit einem persönlichen API-Schlüssel, einem öffentlichen Leseschlüssel
oder einem OAuth-Token ([Authentifizierung](authentifizierung.md)). Mit einem API-Schlüssel braucht der Schlüssel
zusätzlich den Scope der Operation: `read` für eine Abfrage, sofern sie keinen anderen nennt, `edit` für eine
Änderung, sofern sie keinen anderen nennt. `graphql:read` zählt als `read`, `graphql:write` als `edit`. Die Route selbst
nimmt die Scopes aus `rest.ini [ApiKeySettings] RouteScopes[expApiOperationRestController_operation]` an.

Antworten von Abfragen haben ein `ETag` (`If-None-Match` liefert 304), `X-Exponential-Schema` und die Cache-Tags, die
die Operation nennt (`X-Exponential-Cache-Tags`); anonyme Antworten darf ein gemeinsamer Cache
`[ContentApiSettings] AnonymousMaxAge` Sekunden halten. Antworten auf Änderungen sind `private, no-store`. Es gelten
die Ratenlimits der Content-API.

## Fehler

REST antwortet mit `application/problem+json` (RFC 9457); GraphQL liefert den Fehler mit `extensions.code`:

| HTTP | `code` (REST) | `extensions.code` (GraphQL) | Wann |
|---|---|---|---|
| 400 | `bad_request` | `BAD_USER_INPUT` | der Body ist kein JSON-Objekt |
| 401 | `unauthorized` | `FORBIDDEN` | eine anonyme Anfrage ruft eine Operation auf, die einen Benutzer braucht |
| 403 | `forbidden` | `FORBIDDEN` | dem Benutzer fehlt die Richtlinie |
| 403 | `insufficient_scope` | `FORBIDDEN` | dem API-Schlüssel fehlt der Scope |
| 404 | `not_found` | `NOT_FOUND` | keine solche Operation hier (oder der Bereich ist aus), oder das Erfragte gibt es nicht |
| 422 | `invalid` | `VALIDATION` | die Eingabe passt nicht zum Eingabe-Schema; `errors[]` nennt jede fehlgeschlagene Prüfung (`/limit: greater than 50`) |
| 409 | `conflict` (oder ein eigener Code des Bereichs) | `BAD_USER_INPUT` | der Zustand erlaubt es gerade nicht (ein Job, der schon beendet ist, ein Download, der noch nicht bereit ist) |
| 412 | `precondition_failed` | `CONFLICT` | das `If-Match` einer REST-Anfrage nennt keines der aktuellen ETags (ein Entwurf hat sich seit dem Lesen geändert); GraphQL sendet kein `If-Match` |
| 429 | `rate_limited` | `RATE_LIMITED` | über dem Ratenlimit |
| 500 | `internal`, `contract_violation` | `INTERNAL` | die Operation ist fehlgeschlagen (der Grund steht im Fehlerprotokoll der Website), oder sie hat bei `ValidateAnswers=enabled` außerhalb ihres Ausgabe-Schemas geantwortet |
| 503 | `unavailable` | `INTERNAL` | ein Dienst, den die Operation braucht, ist nicht da (der Geheimnisspeicher, das Gateway des Shops) |

Ein Bereich kann eigene Codes hinzufügen; seine Seite nennt sie. Ein einmal veröffentlichter Code bleibt. Ein
Bereich, der GraphQL-Felder einer Erweiterung übernommen hat, behält deren `extensions.code` (etwa `DISABLED`) mit dem
fünften Argument von `expApiProblem( status, detail, code, extra, graphqlCode )`.

## Einen Funktionsbereich schreiben (für Autoren von Erweiterungen)

Ein Bereich ist eine Klasse, die `expApiOperationProvider` implementiert, plus eine Zeile Einstellungen. Die Klasse
nennt ihren Bereich, eine Version, die Komponenten-Schemas und die Operationen:

```php
class myShopApiOperations implements expApiOperationProvider
{
    public function set() { return 'myshop'; }
    public function description() { return 'Opening hours and stores.'; }
    public function version() { return '1'; }       // eine neue Version ändert den Schema-Hash
    public function isAvailable() { return true; }   // z. B. false, solange eine Tabelle fehlt

    public function schemas()
    {
        // Namen sind PascalCase und beginnen mit dem Bereich in PascalCase (Myshop...)
        return array(
            'MyshopStore' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'open' ),
                                    'properties' => array( 'id' => array( 'type' => 'integer' ),
                                                           'name' => array( 'type' => 'string' ),
                                                           'open' => array( 'type' => 'boolean' ),
                                                           'note' => array( 'type' => array( 'string', 'null' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'myshop.stores.get', 'kind' => 'query', 'http' => array( 'GET', '/stores/{id}' ),
                   'summary' => 'One store with its opening state.',
                   'input' => array( 'type' => 'object', 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/MyshopStore' ),
                   'policy' => 'public',
                   'handler' => array( __CLASS__, 'store' ) ),
        );
    }

    public static function store( array $input, expApiOperationCall $call )
    {
        $store = myShopStore::fetch( $input['id'] );
        if ( !$store )
            throw new expApiProblem( 404, 'There is no store ' . $input['id'] . '.' );
        $call->addTags( array( 'myshop-store-' . $input['id'] ) );
        return array( 'id' => $store->id, 'name' => $store->name, 'open' => $store->isOpen(), 'note' => null );
    }
}
```

`extension/myshop/settings/rest.ini.append.php`:

```ini
[ApiOperationSettings]
ProviderList[]=myShopApiOperations
```

Die Website schaltet den Bereich mit `EnabledSetList[]=myshop` ein. Die Operation ist dann `GET
/api/content/v1/myshop/stores/{id}` und `Query.myshopStoresGet(id: Int!): MyshopStore!`.

### Die Beschreibung

| Schlüssel | Pflicht | Was |
|---|---|---|
| `id` | ja | `<bereich>.<name>[.<name>]`, Teile in Lower Camel Case. Das GraphQL-Feld und die OpenAPI-`operationId` sind die ID in Camel Case. |
| `kind` | nein | `query` (Standard) oder `mutation` |
| `http` | ja | `array( Methode, Pfad )`: eine Abfrage ist `GET`, eine Änderung `POST`, `PUT`, `PATCH` oder `DELETE`. Der Pfad liegt unterhalb des Bereichs; `{name}` übernimmt eine Pflicht-Eigenschaft der Eingabe. |
| `summary` | ja | ein Satz; `description` ergänzt mehr |
| `input` | nein | ein JSON Schema mit `type: object`. Eigenschaften in Camel Case. Ein `GET` nimmt nur Skalare und Listen von Skalaren (sie sind Query-Parameter). |
| `output` | ja | ein JSON Schema, meist `array( '$ref' => '#/components/schemas/<Name>' )` |
| `policy` | ja | `'public'`, `'user'` oder `array( module, function )` |
| `scope` | nein | der Scope des API-Schlüssels; Standard `read` für eine Abfrage, `edit` für eine Änderung |
| `handler` | ja | `function( array $input, expApiOperationCall $call )`, liefert die Antwort |
| `deprecated` | nein | der Grund; markiert die Operation in beiden Formaten als veraltet |
| `internal` | nein | `true`: nie für eine öffentliche Anfrage sichtbar |
| `events` | nein | die Ereignisarten, die die Operation auslösen kann (in `/operations` aufgeführt) |
| `name` | nein | das GraphQL-Feld und die `operationId`, wenn sie nicht die ID in Camel Case sein können: ein Bereich, der Felder übernommen hat, behält ihre Namen (`migration.list`: `migrations`). Beginnt mit dem Bereich und wird wie eine ID geprüft (Lower Camel Case, nicht vergeben). |
| `problems` | nein | Status => Problem-Codes, mit denen die Operation neben den gemeinsamen antwortet (`409 => array( 'already_submitted' )`): jeder Status wird eine Antwort der OpenAPI-Operation, und `Problem.code` führt jeden genannten Code |

Der Handler bekommt die Eingabe bereits gegen das Eingabe-Schema geprüft (mit dem `expJsonSchemaValidator` des
Kernels: Typen, `enum`, `required`, `additionalProperties`, Längen, `pattern`, `minimum`/`maximum`, `items`, `oneOf`
...). Er liest mit den Rechten von `$call->user`, wie jeder Lesezugriff des Kernels. `$call->public` ist für anonyme
Anfragen und öffentliche Leseschlüssel wahr; dann nie interne Daten liefern. Zum Ablehnen `expApiProblem( status,
detail, code )` werfen. Jede andere Ausnahme wird zu einer 500, deren Grund nur im Fehlerprotokoll steht. Über
GraphQL ist `$call->context` der `expGraphQLContext` der Anfrage (wie sie angemeldet ist, ihre HTTP-Methode, die
Prüfung des Formular-Tokens, die Anfrage-ID, das Audit), für einen Bereich, der die Regeln der GraphQL-API selbst
anwendet; über REST und in der Konsole ist er `null`.

Ein Anbieter mit einem Fehler (ein Schema ohne Bereichspräfix, ein Verweis auf ein fehlendes Schema, eine ID eines
anderen Bereichs, ein Pfad, den die Content-API schon hat, ein `GET`-Argument, das ein Objekt ist ...) wird als Ganzes
weggelassen, mit dem Grund im Fehlerprotokoll. So wird ein fehlerhafter Bereich nie zu einem halben Vertrag.

### Inhaltsfelder und Datenschutz

Eine Operation, die Werte von Inhaltsfeldern liefert, wendet die Regel der GraphQL-API (graphql.ini
`[GraphQLSettings]`) über einen Helfer an: `expApiOperationCall::fieldShown( Klasse, Attribut, Datentyp, angemeldet )`
oder `$call->showsField( $attribute )` für die Anfrage. `HiddenFieldList[]` und `HiddenDatatypeList[]` werden nie
geliefert (standardmäßig Benutzerkonten, Passwörter und die Empfänger- und Absenderadressen der Standardformulare); ein
Feld aus `AnonymousHiddenDatatypeList[]` (standardmäßig `ezemail`) nur angemeldeten Anfragen, außer
`AnonymousAllowedFieldList[]` nennt es. Der zweite Faktor einer Anmeldung (`sevenxauthentication2fa`) wird nie
geliefert, gleich was `HiddenDatatypeList[]` einer Site sagt (`expApiOperationCall::NEVER_DATATYPES`): er gehört nur
ins Webformular. Ein öffentlicher Leseschlüssel zählt als anonym. Die Content-REST-API liefert ein
solches Feld einer anonymen Anfrage als `null`, und das OpenAPI-Dokument markiert es wie die SDL als nullable.
`expApiFieldPrivacyTest` geht alle Bereiche aus `ProviderList[]` durch und schlägt fehl, wenn einer Inhaltsfelder ohne
den Helfer liest.

## Wie aus der Beschreibung OpenAPI und GraphQL werden

| Beschreibung | OpenAPI 3.1 | GraphQL |
|---|---|---|
| `id` `search.saved.list` | `operationId: searchSavedList`, Tag `search` | Feld `searchSavedList` |
| `kind: query` | `get` | `Query` |
| `kind: mutation` | `post` / `put` / `patch` / `delete`, JSON-`requestBody` | `Mutation` |
| Pflicht-Eigenschaft der Eingabe | Parameter oder Body-Eigenschaft, Pflicht | Argument, non-null |
| `string`, `integer`, `number`, `boolean` | gleich | `String`, `Int`, `Float`, `Boolean` |
| `enum` aus Namen (`draft`, `published`) | gleich | ein Enum-Typ `<Operation><Eigenschaft>` oder der Name der Komponente |
| `array` | gleich (`style: form, explode: false` für einen Query-Parameter) | eine Liste |
| Objekt mit Eigenschaften | gleich, oder die Komponente | ein Objekttyp, in Argumenten `<Name>Input` |
| `type: [x, "null"]` | gleich | nullable |
| Objekt freier Form, `oneOf`, `anyOf` | gleich | der Skalar `JSONValue` |
| Komponente `<Name>` | `#/components/schemas/<Name>` | Typ `<Name>` |
| `deprecated` | `deprecated: true` | `@deprecated(reason:)` |

### Felder übernehmen, die eine Erweiterung vorher definiert hat

Eine Erweiterung mit handgeschriebenen GraphQL-Feldern verlegt sie unter denselben Namen in den Katalog. So gibt es
einen Vertrag, und bestehende Clients arbeiten weiter:

- die IDs der Operationen ergeben die alten Namen (`newsletter.subscribe`: `newsletterSubscribe`);
- die Komponenten-Schemas tragen die alten Typnamen; eine Komponente, die nur als Argument dient, behält mit
  `'x-graphql-name' => '<Name>'` einen Namen ohne die Endung `Input` (geprüft wie ein Komponentenname: Präfix des
  Bereichs, nicht vergeben);
- ein optionales Argument, das Clients als `null` senden dürfen, hat den Typ `array( '<typ>', 'null' )`;
- eine Antwort, die `null` sein durfte, ist `'output' => array( 'oneOf' => array( array( '$ref' => ... ), array( 'type' => 'null' ) ) )`;
- Ablehnungen behalten ihre GraphQL-Codes (fünftes Argument von `expApiProblem`), und `$call->context` liefert die
  GraphQL-Anfrage, wo die alten Regeln sie brauchen;
- ein Feld, dessen Name nicht `<bereich><Name>` ist, behält ihn mit dem Schlüssel `name` (`migrations` von
  `migration.list`);
- die handgeschriebenen Felder treten auf einem Kernel mit dem Katalog zurück (ihre Schema-Erweiterung meldet
  `isAvailable()` falsch), so dass kein Feld doppelt definiert ist. Ein Bereich des Kernels lässt sie nur zurücktreten,
  solange er eingeschaltet ist (`migration`: `expMigrationGraphQLExtension::servedByTheContract()`); eine Site mit
  ausgeschaltetem Bereich behält die Felder.

Ein Paritätstest der Erweiterung vergleicht die SDL beider. `cjw_newsletter` 5.2.1 ist der erste solche Bereich, die
Migrationen des Kernels (`expApiMigrationOperationsTest`) der zweite.

### Ereignisse eines Bereichs

Ein Anbieter, dessen Bereich Ereignisse eigener Arten auslöst, implementiert `expApiOperationEventProvider` (eine
Methode mehr, `eventKinds()`, mit den Deklarationen von `expGraphQLEventExtension`: Beschreibung, Objekt, Policy,
Felder). Die Arten sind registriert, solange der Bereich eingeschaltet ist; Webhooks, Subscriptions und der Feed des
Bereichs `events` bieten sie an. Der Bereich vermerkt ein Ereignis mit `expGraphQLEventListener::packageEvent()`. Der
Bereich `bulk` deklariert so die Job-Ereignisse.

Erweiterungen neben dem Standard: Jede OpenAPI-Operation eines Bereichs hat `x-exponential-operation` (die ID),
`x-graphql-field` (`Query.<name>` oder `Mutation.<name>`) und `x-exponential-scope`; das Dokument hat
`x-exponential-operations-hash`.

## Veraltung und die Vertragsprüfung

Innerhalb von Version 1 der API kommen Operationen nur hinzu. Um eine zu entfernen, wird sie zuerst als veraltet
markiert (`'deprecated' => 'Use search.query.'`), veröffentlicht und erst in einer späteren Version entfernt.
`./console exp:api:contract:check --against=<ein exportiertes openapi.json>` schlägt fehl (Exit-Code 1) bei:

- einer entfernten Operation, die im exportierten Dokument nicht veraltet war (`POST /search/saved removed`),
- einer Operation, deren `operationId` sich geändert hat,
- einer Eigenschaft eines Komponenten-Schemas, die ohne Veraltung entfernt wurde oder deren Typ oder Nullbarkeit sich
  geändert hat.

Das Entfernen einer veralteten Operation wird als additiv gemeldet (`GET /fixture/old removed after it was
deprecated`).

## Generierte Clients

Clients werden aus dem Dokument erzeugt; nichts wird von Hand geschrieben:

```bash
npx exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
```

Die Abfrage-Operationen der Bereiche werden zu typisierten Methoden von `createContentApi()` neben den Inhaltstypen
(`api.operationsList({ set: 'health' })`), ihre Antworten typisiert durch die Komponenten-Schemas. Änderungen (mit
JSON-Body) stehen im Dokument und in der SDL; der TypeScript-Generator schreibt Methoden für sie, sobald er
Request-Bodies unterstützt. Die GraphQL-Felder stehen in der SDL, für Clients, die aus GraphQL generieren.

## Einstellungen

`rest.ini`:

```ini
[ApiOperationSettings]
# die Anbieter (eine Erweiterung hängt ihren eigenen an)
ProviderList[]
# die eingeschalteten Bereiche (standardmäßig keiner)
EnabledSetList[]
# enabled: jede Antwort gegen ihr Ausgabe-Schema prüfen (Entwicklung und Tests)
ValidateAnswers=disabled

[ApiKeySettings]
RouteScopes[expApiOperationRestController_operation]=read|graphql:read|edit|graphql:write|publish|remove
# die signierten Datei-Routen der Bereiche (Downloads von Exporten, Uploads von Medien)
RouteScopes[expApiOperationRestController_exportFile]=read|graphql:read
RouteScopes[expApiOperationRestController_uploadFile]=edit|graphql:write
```

`graphql.ini [GraphQLSettings] SchemaExtensionList[]=expApiOperationGraphQLExtension` bringt die Operationen in das
GraphQL-Schema; sie ist nur verfügbar, solange ein Bereich eingeschaltet ist, sonst ändern sich Schema und Hash nicht.

## Tests

`tests/tests/kernel/classes/api/expApiOperationTest.php` (ohne Datenbank) belegt mit einem Test-Bereich: die Prüfung
der Beschreibungen, die Pfade und Schemas des Dokuments, den Hash, was jeder Benutzer sieht, einen Aufruf über beide
Transportwege mit derselben Antwort und denselben Ablehnungen, die Übereinstimmung der GraphQL-Argumente und -Typen
mit den OpenAPI-Operationen, die REST-Routen, die Vertragsprüfung und dass die Standardinstallation keine Operation
hat. Die eigenen Tests eines Bereichs ergänzen seine Handler und Berechtigungen.

## Verwandte Seiten

- [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
- [Authentifizierung](authentifizierung.md): Schlüssel, Scopes und Tokens
- [Kompatibilität und Upgrades](kompatibilitaet-und-upgrades.md): was stabil bleibt
- [Leitfaden für Maintainer](leitfaden-fuer-maintainer.md)
