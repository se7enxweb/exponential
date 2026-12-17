# Die Content-REST-API und der Vertrag (OpenAPI 3.1 und GraphQL-SDL)

**Was das ist.** Exponential beschreibt sein Inhaltsmodell selbst. Jede Installation liefert ein OpenAPI-3.1-Dokument
und ein GraphQL-Schema (SDL), beide aus den Inhaltsklassen erzeugt, beide mit einem Hash. Aus ihnen werden Clients
generiert: TypeScript mit `@exponentialcms/codegen`, PHP, Dart, Swift und weitere mit openapi-generator. Niemand
schreibt Inhaltsformen von Hand, daher können Server und Clients nicht auseinanderlaufen. Neben der GraphQL-API gibt es
eine schlichte JSON-REST-API, `/api/content/v1`, für jedes Frontend, das HTTP und JSON bevorzugt.

**Optional, immer.** Die REST-API ist ausgeschaltet, solange Headless nicht eingeschaltet ist, genau wie die
GraphQL-API (standardmäßig folgt sie graphql.ini `Enabled`, das auf `disabled` steht). Alles gehört zum Kernel und
braucht weder zur Installation noch zum Betrieb Node.js oder npm; Node wird, wenn überhaupt, nur von einem Frontend zur
Build-Zeit verwendet. Ein Kernel-Test (`NoNodeInDefaultInstallTest`) stellt das sicher.

**Eine erste Anfrage:**

```bash
curl -s https://www.example.com/api/content/v1/version
```

```json
{"api":1,"apiVersions":[1],"openapi":{"version":"3.1.0","url":"https://www.example.com/api/openapi.json","hash":"cd7750bd72ef"},
 "schemaHash":"cd7750bd72ef","graphql":{"enabled":true,"url":"https://www.example.com/api/graphql",
 "sdlUrl":"https://www.example.com/api/graphql/schema.graphql","schemaHash":"19deb36636de"},
 "kernel":"6.0.15","siteaccess":"site","classes":92}
```

## Eine einzige Quelle der Wahrheit

| | REST (`/api/content/v1`) | GraphQL (`/api/graphql`) |
|---|---|---|
| Klassen | der Klassenkatalog (graphql.ini `ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`, `HiddenDatatypeList[]`) | derselbe Katalog |
| Schema | OpenAPI 3.1: `/api/openapi.json` | SDL: `/api/graphql/schema.graphql` |
| Pro Klasse | Komponenten `<Name>`, `<Name>Fields`, `<Name>Page`, Operation `list<Name>Items` | Objekttyp `<type name>`, der `Content` implementiert |
| Werttypen | `Image`, `RichText`, `Price`, `Link` ... | dieselben Namen und Felder (ein Test sichert das ab) |
| Hash | `X-Exponential-Schema`, `info.version` = `1.0.0+<hash>` | `X-GraphQL-Schema`, `siteaccess { schemaHash }` |
| Angezeigte Klassen | die, die der Anfragende lesen darf (`readableBy()`) | dieselbe Regel für `contentClasses` und die SDL |
| Veraltung | `deprecated: true` | `@deprecated(reason:)` |
| Berechtigungen | die Richtlinien des Benutzers | dieselben |
| Voraussetzung | nichts über den Kernel hinaus | webonyx/graphql-php |

Beide Formate stammen aus einem Klassenkatalog, und ein Kernel-Test (`expContentApiOpenApiTest`) beweist, dass sie
übereinstimmen: dieselben Klassen, dieselben Felder, dieselbe Nullbarkeit und dieselben Listen, dieselben
Veraltungen, für jeden Datentyp.

Der Komponentenname einer Klasse ist ihr GraphQL-Typname in PascalCase (`x-graphql-type` behält den GraphQL-Namen).
Eine Klasse, deren Name ohne Beachtung der Groß- und Kleinschreibung einem Kernschema entspricht (eine Klasse `image`
und der Werttyp `Image`), bekommt `Content` angehängt: `ImageContent`. Felder sind über den Attributbezeichner
benannt.

## Adressen

Alle Adressen gelten pro Siteaccess, wie jede REST-Route (Host, Pfad oder der Header `X-Siteaccess`).

| Methode und Pfad | Operation | Antwort |
|---|---|---|
| `GET /api/content/v1/version` | `getVersion` | API-Version, Kernel-Version, beide Schema-Hashes, die Vertrags-URLs |
| `GET /api/openapi.json`, `GET /api/content/v1/openapi.json` | `getOpenApiDocument` | das OpenAPI-Dokument |
| `GET /api/graphql/schema.graphql` | | die SDL, `ETag` und `X-GraphQL-Schema` = ihr Hash |
| `GET /api/content/v1/classes` | `listClasses` | die Klassen und ihre Felder |
| `GET /api/content/v1/classes/{identifier}` | `getClass` | eine Klasse |
| `GET /api/content/v1/classes/{identifier}/items` | `list<Name>Items` | eine Seite dieser Klasse (pro Klasse typisiert) |
| `GET /api/content/v1/content/{contentId}` | `getContent` | ein Inhalt (`Content`: eines der Klassenschemas) |
| `GET /api/content/v1/content/remote/{remoteId}` | `getContentByRemoteId` | ein Inhalt über seine Remote-ID |
| `GET /api/content/v1/locations/{locationId}` | `getLocation` | der Inhalt an einer Location (Knoten) |
| `GET /api/content/v1/locations/{locationId}/children` | `listChildren` | eine Seite der darunterliegenden Inhalte |
| `GET /api/content/v1/resolve?urlAlias=/about/company` | `resolvePath` | der Inhalt an einem URL-Alias (`/` ist die Wurzel); `path` ist der alte Name von `urlAlias`, seit 6.0.15 veraltet |
| `GET /api/content/v1/search?q=...` | `search` | eine Seite von Suchergebnissen (die Suchmaschine der Site) |

### Parameter

| Parameter | Wo | Bedeutung |
|---|---|---|
| `lang` | jede Inhaltsroute | die Übersetzung (`eng-GB`); Standard: die Sprachen des Siteaccess in ihrer Reihenfolge |
| `imageAliases` | jede Inhaltsroute | kommagetrennte Aliase, die jedes Bildfeld auflistet (Standard rest.ini `ImageAliases[]`); höchstens 10; ein unbekannter Alias ergibt 400 |
| `limit`, `offset` | Listen | die Seite; `limit` hat den Standard `DefaultLimit` (25), höchstens `MaxLimit` (100) |
| `cursor` | Listen | der `nextCursor` der vorherigen Seite, anstelle von `offset` (derselbe undurchsichtige Cursor wie bei GraphQL) |
| `sort`, `order` | children, Klassen-Items | `PATH`, `PUBLISHED`, `MODIFIED`, `SECTION`, `DEPTH`, `CLASS_IDENTIFIER`, `CLASS_NAME`, `PRIORITY`, `NAME`, `NODE_ID`; `ASC` oder `DESC` |
| `class` | children, search | kommagetrennte Klassenbezeichner |
| `depth` | children | 1 (der Standard: die Kinder) bis 10 |
| `parentLocationId` | Klassen-Items, search | unterhalb dieser Location (Standard für Klassen-Items: die Wurzel des Siteaccess) |

### Eine Inhaltsantwort

```json
{"id":57,"remoteId":"9b47...","classIdentifier":"article","className":"Article","name":"Hello",
 "language":"eng-GB","languages":["eng-GB"],"mainLanguage":"eng-GB",
 "published":"2026-12-04T10:00:00+00:00","modified":"2026-12-04T10:00:00+00:00",
 "ownerId":14,"sectionId":1,"mainLocationId":59,"url":"https://www.example.com/news/hello",
 "location":{"id":59,"parentId":2,"contentId":57,"depth":2,"pathString":"/1/2/59/","urlAlias":"news/hello", "...":"..."},
 "href":"https://www.example.com/api/content/v1/content/57",
 "fields":{"title":"Hello","intro":{"html":"<p>...</p>","text":"...","xml":"<?xml ..."},
           "image":{"alt":null,"url":"https://...","width":800,"height":600,"mimeType":"image/jpeg","variations":[...]},
           "related":[{"id":60,"classIdentifier":"article","name":"Other","href":"https://.../content/60","...":"..."}]}}
```

Ein Relationsfeld liefert `ContentReference`-Werte (nur Inhalte, die der Benutzer lesen darf); folgen Sie `href` für
den vollständigen Inhalt.

**Tags (eztags).** Ein eztags-Feld behält seine eigene Eigenschaft, die serialisierte Zeichenkette von eztags, für ein
Release als veraltetes Feld (seit 6.0.15). Daneben listet `<identifier>_tags` seine Tags als `Tag`-Objekte (`id`,
`keyword` in der Übersetzung des Feldes, `remoteId`, `parentId`, `mainTagId` bei einem Synonym, `depth`, `pathString`,
`languages`), eine leere Liste ohne Tags. Lesen Sie die Liste; die Zeichenkette verlässt den Vertrag im nächsten Release.

### Eine Seite

```json
{"items":[...],"total":42,"limit":10,"offset":0,"nextCursor":"ZXhwOjk=",
 "links":{"self":"...?limit=10&offset=0","next":"...?limit=10&offset=10","prev":null}}
```

## Header, Caching und Fehler

- **ETag** bei jeder 200-Antwort (ein Hash des Bodys). Senden Sie ihn als `If-None-Match` zurück und erhalten Sie
  `304 Not Modified`.
- **Cache-Control**: `public, max-age=<AnonymousMaxAge>` für anonyme Antworten, `private, no-cache` für Antworten an
  angemeldete Benutzer; `Vary: Accept-Language, Authorization, X-Siteaccess`.
- **X-Exponential-Schema**: der Hash des OpenAPI-Dokuments. Ein Client vergleicht ihn mit dem Hash, aus dem er
  generiert wurde (generierter TypeScript-Code exportiert `SCHEMA_HASH`).
- **X-Exponential-Cache-Tags** (und httpcache.ini `TagHeader`): dieselben Cache-Tags wie bei der GraphQL-API
  (`c<object>`, `l<node>`, `pl<parent>`, `p<node>`, `dq` für die Suche); das Ereignisjournal nennt die Tags, die zu
  leeren sind ([Cache-Tags und Invalidierung](caching-und-invalidierung.md)). Vertragsantworten tragen `exp-schema`.
- **Ratenlimits**: ein gemeinsames Budget mit der GraphQL-API (graphql.ini `RateLimitPerMinute`,
  `RateLimitPublicKey`); Schlüssel zählen außerdem gegen rest.ini `RateLimitPerMinute`.
- **CORS**: rest.ini `[CorsSettings]`, wie bei jeder REST-Route ([CORS, Ratenlimits und das Request
  Shield](cors-ratenlimits-und-request-shield.md)).

Fehler sind `application/problem+json` (RFC 9457):

```json
{"type":"urn:exponential:problem:not_found","title":"Not found","status":404,
 "detail":"There is no such content, or it may not be read.","code":"not_found"}
```

| Status | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Parameter ist ungültig (Cursor, Sortierung, Tiefe, Bildalias, Sprache) |
| 401 | | ein ungültiger Schlüssel oder Token (beantwortet von der REST-Schicht) |
| 403 | `forbidden` | der Vertrag ist für diese Anfrage nicht lesbar (`SchemaAccess`) |
| 404 | `not_found` | nicht vorhanden, für diesen Benutzer nicht lesbar oder die Klasse gehört nicht zur API |
| 404 | `disabled` | die API ist in diesem Siteaccess ausgeschaltet |
| 429 | `rate_limited` | Ratenlimit überschritten; siehe `Retry-After` |
| 503 | `internal` | `/api/graphql/schema.graphql` ohne die GraphQL-Bibliothek |

## Welche Klassen ein Schema zeigt

Das OpenAPI-Dokument, `/classes` und `/api/graphql/schema.graphql` (und die GraphQL-Wurzelabfrage `contentClasses`)
zeigen nur die Klassen, die der Anfragende lesen darf, nach einer einzigen Regel
(`expGraphQLClassCatalogue::readableBy()`):

- die Klassen der API (graphql.ini `ClassList[]`, `ExcludedClassList[]`, `HiddenFieldList[]`,
  `HiddenDatatypeList[]`);
- eingeschränkt auf die Klassen der `content/read`-Richtlinien des Anfragenden (eine Richtlinie ohne
  Klassenbeschränkung erlaubt jede Klasse);
- bei einer öffentlichen Anfrage (anonym oder mit einem öffentlichen Leseschlüssel) nie die internen Klassen: `user`,
  `user_group`, `common_ini_settings`, `template_look`, alles in `ExcludedClassList[]` (auch wenn `ClassList[]` es
  nennt) und jede Klasse mit einem Konto- oder Passwortattribut.

Zwei Anfragende können also zwei Dokumente mit zwei Hashes erhalten; jedes ist der Vertrag dessen, was dieser
Anfragende lesen kann. Die Konsole (`exp:api:openapi:export`) exportiert die gesamte API.

## Klassenänderungen sind Vertragsänderungen

- **Der Hash steckt in jeder Antwort**: `X-Exponential-Schema` (REST) und `X-GraphQL-Schema` (GraphQL).
- **Erst als veraltet markieren, dann entfernen.** Tragen Sie das Feld in graphql.ini ein und lassen Sie es ein Release
  lang bestehen:

  ```ini
  [GraphQLSettings]
  DeprecatedFieldList[]
  DeprecatedFieldList[article/short_title]=Use title.
  # or for every class: DeprecatedFieldList[*/legacy_code]=Not used any more.
  ```

  Das Feld ist dann im OpenAPI-Dokument `deprecated: true` und in der SDL `@deprecated(reason: "Use title.")`;
  generierter TypeScript-Code kennzeichnet es in seinem Doc-Kommentar. Entfernen Sie das Attribut in einem späteren
  Release.
- **Ein entferntes Feld bleibt eine Version lang.** Entfernt ein Administrator ein Attribut aus einer Klasse des
  Vertrags, warnt die Klassenbearbeitung, bevor OK gedrückt wird ("Das Entfernen von Feldern ändert den API-Vertrag").
  Nach dem Speichern ist das Feld in beiden Formaten noch vorhanden, mit seinem Typ und als veraltet markiert ("Removed
  from the class in 6.0.15; reads null and leaves the contract with the next release."); es liefert `null` oder den
  leeren Wert eines Typs ohne null (eine leere Liste, `false`, `""`). Mit dem nächsten Release der Installation verlässt
  es den Vertrag, und die Vertragsprüfung akzeptiert das, weil das Feld in der Baseline als veraltet markiert war. Der
  Eintrag ist eine Zeile von `ezsite_data` (`exp_api_retired_fields`).
- **Prüfen, bevor eine Klassenänderung live geht**, gegen das zuletzt exportierte Dokument:

  ```bash
  ./console exp:api:openapi:export --siteaccess=site --output=contract/openapi.json     # the baseline, kept in your repository
  # ... change classes ...
  ./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json
  ```

  Brechend (Exit 1): eine entfernte Klasse, ein entfernter Pfad oder ein entferntes Feld (ein Feld darf entfallen,
  wenn es in der Baseline als veraltet markiert war), ein Feld, dessen Typ oder Nullbarkeit sich geändert hat. Neue
  Klassen, Felder und Pfade sind additiv (Exit 0); neue Veraltungen werden aufgelistet.
  Zwei Dokumente ohne Website: `--against=<baseline> --current=<dokument>`; die CI des Kernels prüft so ihr Kerndokument
  gegen den Basis-Branch jedes Pull Requests.

## Authentifizierung

Dieselben Zugangsdaten wie bei der GraphQL-API ([Authentifizierung](authentifizierung.md)), immer als
`Authorization: Bearer ...`:

- keine: der anonyme Benutzer und seine Richtlinien;
- ein persönlicher API-Schlüssel mit dem Scope `read` **oder** `graphql:read` (ein öffentlicher Leseschlüssel
  funktioniert also auch hier; rest.ini `RouteScopes[]` kann mehrere Scopes nennen, getrennt durch `|`);
- ein OAuth2-Zugriffstoken.

## Einstellungen: rest.ini `[ContentApiSettings]`

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `Enabled` | `graphql` | `graphql`: an, wo die GraphQL-API an ist (ein Schalter für Headless); `enabled` (mit `SiteAccessList[]`) oder `disabled` |
| `SiteAccessList[]` | leer | mit `Enabled=enabled`: die Siteaccesses; leer: alle |
| `SchemaAccess` | `graphql` | wer das OpenAPI-Dokument, die Klassen und die SDL liest: `graphql` folgt graphql.ini `Introspection` (standardmäßig jeder: anonyme Anfragen lesen den öffentlichen Vertrag); `signed-in`, `enabled` oder `disabled`. `/version` ist immer offen |
| `DefaultLimit`, `MaxLimit` | 25, 100 | Seitengrößen |
| `AnonymousMaxAge` | 60 | Sekunden, die ein gemeinsamer Cache eine anonyme Antwort behalten darf |
| `ImageAliases[]` | `original` | die Aliase, die ein Bildfeld standardmäßig auflistet |

Headless ist standardmäßig in jedem Siteaccess an (graphql.ini `Enabled=enabled`); die REST-API folgt. Aus schaltet es
`./console exp:graphql:disable --siteaccess=site --apply`; CORS und einen Schlüssel richtet
`./console exp:graphql:enable --siteaccess=site --origin=... --key-for=... --apply` in einem Befehl ein (siehe
[Betrieb](betrieb.md#die-api-einschalten)).

## Wenn sich eine Klasse ändert

Auf dem Server muss nichts neu generiert werden. Der Klassenkatalog wird pro Klassenänderung zwischengespeichert (der
Ablauf `class-identifier-cache`, gesetzt bei jedem Speichern einer Klasse und, seit 6.0.15, beim Entfernen einer
Klasse), und das OpenAPI-Dokument und die SDL werden über den Katalog und ihren Hash zwischengespeichert. Die nächste
Anfrage nach einer Klassenbearbeitung erhält das neue Dokument und den neuen Hash, auf jedem Knoten. Das
Ereignisjournal verzeichnet ein `clear`-Ereignis (Scope `graphql`), sodass Frontends, deren Webhook oder Subscription
`clear` anfordert, ihren Zwischenspeicher verwerfen. `ezcache --clear-id=graphql` entfernt die Kataloge, Dokumente und
SDLs.

## Befehle

```bash
./console exp:api:openapi:export --siteaccess=site --output=openapi.json
./console exp:api:openapi:export --siteaccess=site --server-url=https://www.example.com/api/content/v1
./console exp:api:openapi:export --core --output=share/api/exponential-core.openapi.json
./console exp:graphql:schema:export --siteaccess=site --output=schema.graphql      # writes schema.graphql.sha too
./console exp:api:contract --siteaccess=site                                       # versions and hashes
./console exp:api:contract --siteaccess=site --check=cd7750bd72ef                  # exit 1 on drift
./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json # exit 1 on a breaking change
```

Das Kerndokument (`share/api/exponential-core.openapi.json`, eingecheckt) ist das Dokument ohne Klassen: die
Werttypen, `ContentBase`, `Location`, Seiten und Fehler. `@exponentialcms/datatypes` generiert seine Werttypen daraus.

## Clients generieren

Clients werden aus dem Dokument des Servers generiert; kein Client-Code wird von Hand geschrieben.

**TypeScript** (Typen und ein typisierter Client, keine Laufzeitabhängigkeit):

```bash
npx -p @exponentialcms/codegen exponential-codegen --openapi https://www.example.com/api/openapi.json --out src/exponential.ts
# or from the GraphQL SDL
npx -p @exponentialcms/codegen exponential-codegen --sdl https://www.example.com/api/graphql/schema.graphql --out src/exponential-graphql.ts
```

`EXPONENTIAL_API_KEY` wird als Bearer-Token gesendet, wenn es gesetzt ist (der Vertrag ist standardmäßig für
angemeldete Anfragen lesbar). Fügen Sie `--check` in der CI hinzu: Es beendet sich mit 1, wenn die Datei veraltet ist.

**Andere Sprachen.** Das Dokument ist schlichtes OpenAPI 3.1, daher funktioniert jeder Generator, der es liest
(openapi-generator für PHP, Dart, Swift, Kotlin und weitere). Getestete Rezepte für PHP, Dart und Swift, in der CI
generiert und kompiliert, sind geplant; heute belegt die CI die TypeScript-Generierung und die Gültigkeit des
Dokuments (Workflow `api-contract.yml` des Kernels und die Tests von `exponentialcms-codegen`).

## Versionierungsrichtlinie

- Die Hauptversion steht im Pfad: `/api/content/v1`. Innerhalb von v1 sind Änderungen ausschließlich additiv: neue
  Routen, neue optionale Parameter, neue Felder in Antworten, neue Klassen. Clients müssen Felder ignorieren, die sie
  nicht kennen.
- Eine brechende Änderung bekommt `/v2`, mindestens 12 Monate neben `/v1` ausgeliefert; `/version` listet
  `apiVersions`.
- `info.version` ist `1.0.0+<schema hash>`: die API-Version, und das Inhaltsmodell als Build-Metadaten.
- Der Schema-Hash ändert sich, wenn sich das Inhaltsmodell ändert (eine Klasse, ein Attribut, ein Datentyp, die
  Benennung) oder der Generator sich ändert, und nie wegen des Hosts. Er ist keine Version: Vergleichen Sie ihn nur auf
  Gleichheit.

Siehe auch: [Referenz der GraphQL-API](graphql-referenz.md), [Datentypen](datentypen.md),
[Exponential headless mit Astro und React in 10 Minuten](astro-react-in-10-minuten.md).
