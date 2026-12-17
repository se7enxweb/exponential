# Die GraphQL-API: genau die Felder abfragen, die eine Seite braucht

Diese Seite ist für Entwickler, die ein Frontend, eine App, einen Generator für statische Websites oder eine
Integration auf den Inhalten einer Exponential-Installation bauen, und für Administratoren, die die API einschalten und
festlegen, was sie zeigt. Der Kernel beantwortet GraphQL-Abfragen unter `/api/graphql` in jedem Siteaccess, in dem sie
eingeschaltet ist. Das Schema wird aus den Inhaltsklassen der Installation erzeugt: Jede Klasse ist ein Typ, jedes
Attribut ein Feld. Jede Abfrage läuft als ein Benutzer der Installation, angemeldet mit einem OAuth-Token, einem
persönlichen API-Schlüssel, der Sitzung der Administration oder als anonymer Benutzer, und die Rollen und Richtlinien
dieses Benutzers entscheiden, was er lesen darf, genau wie in der Weboberfläche.

Die API liest Inhalte (Abfragen, gespeicherte Abfragen mit Antwort-Cache, Suche, Tags und Layouts), ändert sie, wo
[Mutationen](#mutationen) eingeschaltet sind, mit denselben Richtlinien, Workflows und demselben Audit wie die
Administration, und sagt anderen, was sich ändert, während es geschieht:
[signierte Webhooks und Subscriptions](#echtzeit-webhooks-und-subscriptions) über SSE und WebSocket. Was spätere
Phasen hinzufügen, steht unter [Was als Nächstes kommt](#was-als-nächstes-kommt).

| | |
|---|---|
| Endpunkt | `POST /api/graphql` (und `GET`) in jedem Siteaccess; der Sitzungs-Endpunkt `POST /graphql/query` |
| Aus, bis | `settings/graphql.ini` `[GraphQLSettings] Enabled=enabled`, wahlweise nur für die Siteaccesses aus `SiteAccessList[]` |
| Bibliothek | `webonyx/graphql-php` 15 (`^15.32.3`), optional: vom Kernel empfohlen, installiert von der eigenen Composer-Einrichtung des Kernels, von `se7enxweb/exponential-php-floor` 1.0.10, 1.1.18, 1.2.18, 1.3.19 und neuer (über `se7enxweb/exponential-graphql`) und von den Plattformen, die Version 15 verwenden; siehe [Die Bibliothek](#die-bibliothek) |
| Anmeldung | ein OAuth-Token, ein persönlicher API-Schlüssel mit dem Bereich `graphql:read` (und `graphql:write` für Mutationen), die Sitzung (Playground) oder keine (anonym) |
| Mutationen | zusammen mit dem Endpunkt eingeschaltet (`MutationsEnabled=enabled`, der Standard; `disabled` je Siteaccess für eine API, die nur liest); gegen Richtlinien geprüft, mit Workflows, im Audit, nur `POST`, nur angemeldet |
| Echtzeit | Webhooks (signierte POSTs der Ereignisse publish, update, trash, delete, move, hide, reveal und mutation, mit Wiederholungen) und Subscriptions (`/api/graphql/subscribe`: SSE überall, ein WebSocket mit `graphql-transport-ws` mit Velocity), jedes Ereignis gegen die Rechte des Abonnenten geprüft; Pakete fügen [eigene Ereignisarten](#ereignisarten-von-paketen) hinzu (seit 6.0.15) |
| Rechte | immer die Rollen und Richtlinien des Benutzers; die Schema-Einstellungen entscheiden, was überhaupt gefragt werden kann |
| Administration | Setup > GraphQL (Richtlinie `graphql/playground`): die Endpunkte, das Schema, die Siteaccesses, die Grenzen, der Antwort-Cache, die gespeicherten Abfragen, die Schlüssel und ein Playground; Schalter mit `graphql/administrate` |
| Konsole | `exp:graphql:enable`, `exp:graphql:disable`, `exp:graphql:status`, `exp:graphql:schema`, `exp:graphql:query`, `exp:graphql:persist`, `exp:graphql:keys`, `exp:graphql:public-key`, `exp:graphql:starter`, `exp:graphql:bench`, `exp:graphql:webhooks` |
| Einstellungen | [graphql.ini [GraphQLSettings]](../../beispiele/ini-einstellungen/graphql/GraphQLSettings.md), [[GraphQLNaming]](../../beispiele/ini-einstellungen/graphql/GraphQLNaming.md), [[GraphQLEvents]](../../beispiele/ini-einstellungen/graphql/GraphQLEvents.md), [[GraphQLWebhooks]](../../beispiele/ini-einstellungen/graphql/GraphQLWebhooks.md) |

## Inhalt

1. [Schnellstart in 60 Sekunden](#schnellstart-in-60-sekunden)
2. [Anfragen und Antworten](#anfragen-und-antworten)
3. [Anmelden](#anmelden)
4. [Das Schema](#das-schema)
5. [Abfragen, mit Beispielen](#abfragen-mit-beispielen)
6. [Mutationen](#mutationen)
7. [Gespeicherte Abfragen](#gespeicherte-abfragen)
8. [Echtzeit: Webhooks und Subscriptions](#echtzeit-webhooks-und-subscriptions)
9. [Sicherheit](#sicherheit)
10. [Geschwindigkeit](#geschwindigkeit)
11. [Fehler](#fehler)
12. [Der Playground und der Sitzungs-Endpunkt](#der-playground-und-der-sitzungs-endpunkt)
13. [Schema-Erweiterungen](#schema-erweiterungen)
14. [Konsolenbefehle](#konsolenbefehle)
15. [Die Bibliothek](#die-bibliothek)
16. [Einstellungen](#einstellungen)
17. [Was als Nächstes kommt](#was-als-nächstes-kommt)

## Schnellstart in 60 Sekunden

1. **Einschalten**, mit einem Befehl. Ohne `--apply` zeigt er, was er ändern würde, und schreibt nichts:

   ```bash
   ./console exp:graphql:enable --siteaccess=site --origin=https://shop.example.com --key-for=frontend
   ./console exp:graphql:enable --siteaccess=site --origin=https://shop.example.com --key-for=frontend --apply
   ```

   Er prüft, dass sich das Schema bauen lässt, setzt `Enabled=enabled` und `SiteAccessList[]=site` in
   `settings/override/graphql.ini.append.php` (ohne `--siteaccess`: jeder Siteaccess), erlaubt dem Frontend unter
   `https://shop.example.com` Aufrufe aus dem Browser (`rest.ini [CorsSettings]`), erzeugt einen persönlichen
   API-Schlüssel für den Benutzer `frontend` mit dem Bereich `graphql:read` (das Token wird einmal gezeigt), leert den
   INI-Cache und gibt den Endpunkt und eine `curl`-Zeile zum Ausprobieren aus. Die [Mutationen](#mutationen) kommen
   mit der API; `--mutations` gibt dem Schlüssel auch `graphql:write` (und schaltet die Mutationen wieder ein, wo
   `exp:graphql:disable --mutations` sie ausgeschaltet hat). Setup > GraphQL hat dieselben Schalter je
   Siteaccess. Von Hand ist es ein Block in `settings/override/graphql.ini.append.php`:

   ```ini
   <?php /* #?ini charset="utf-8"?
   [GraphQLSettings]
   Enabled=enabled
   */ ?>
   ```

   mit `SiteAccessList[]` für die Siteaccesses, die antworten (settings/override geht der eigenen Datei eines
   Siteaccess vor), und geleertem INI-Cache (`php bin/php/ezcache.php --clear-tag=ini`).

2. **Prüfen.**

   ```bash
   ./console exp:graphql:status --siteaccess=site
   ```

   ```text
   siteaccess     site
   enabled        yes
   end point      /api/graphql
   library        webonyx/graphql-php 15.39.0
   limits         depth 12, complexity 1000, list 100 (default 25)
   introspection  enabled
   naming         identifier
   schema         50c68965a5da, 88 classes, 828 fields
   string only    cjwnewsletteredition cjwnewsletterlist cjwnewsletterlistvirtual ezgmaplocation ezmultioption ezoption ezsrrating ezsubtreesubscription eztags ngclasslist ngenhancedlink sckenhancedselection xrowmetadata
   PASS the GraphQL API can run
   ```

3. **Fragen.** Anonym, mit den Rechten des anonymen Benutzers:

   ```bash
   curl -s https://example.com/api/graphql \
        -H 'Content-Type: application/json' \
        -d '{"query": "{ node(urlAlias: \"/\") { name children(limit: 3) { totalCount nodes { name urlAlias } } } }"}'
   ```

   ```json
   {"data":{"node":{"name":"Fit & Healthy","children":{"totalCount":16,"nodes":[{"name":"Fitness","urlAlias":"fitness"},{"name":"Healthy eating","urlAlias":"healthy-eating"},{"name":"Recipes","urlAlias":"recipes"}]}}},"extensions":{"requestId":"40b27114794d909f","schemaHash":"50c68965a5da"}}
   ```

   Mit einem persönlichen API-Schlüssel (Mein Konto > API-Zugang, Bereich **Read content through GraphQL**,
   `graphql:read`) läuft die Abfrage mit den Rechten des Eigentümers des Schlüssels, und der Client darf das Schema lesen:

   ```bash
   curl -s https://example.com/api/graphql \
        -H "Authorization: Bearer $EXP_API_KEY" \
        -H 'Content-Type: application/json' \
        -d '{"query": "{ currentUser { name signedInBy } siteaccess { name languages schemaHash } }"}'
   ```

4. **Abfragen im Browser ausprobieren**: Setup > GraphQL in der Administration, mit Ihren eigenen Rechten.

## Anfragen und Antworten

Der Endpunkt folgt den üblichen Konventionen von GraphQL über HTTP:

| Anfrage | Wie die Abfrage gelesen wird |
|---|---|
| `POST` mit `Content-Type: application/json` | der Body `{ "query": ..., "variables": { ... }, "operationName": ... }` |
| `POST` mit `Content-Type: application/graphql` | der Body ist allein die Abfrage |
| `POST` eines Formulars | die Felder `query`, `variables` (ein JSON-Text) und `operationName` |
| `GET` | dieselben drei im Query-String; nehmen Sie lieber `POST`: Eine Abfrage in einer Adresse landet in Zugriffsprotokollen |

`/api/graphql` und `/api/graphql/` sind derselbe Endpunkt. Es antwortet der Siteaccess, zu dem die Anfrage passt,
nach Host, Pfad oder dem Header `X-Siteaccess`, wie bei jeder REST-Anfrage; er bestimmt die Sprachen, den Wurzelknoten,
die Adressen in der Antwort und ob die API eingeschaltet ist.

| Status | Wann | Body |
|---|---|---|
| 200 | die Abfrage lief, Fehler der Abfrage eingeschlossen | `data`, `errors` (wenn es welche gibt), `extensions` |
| 400 | die Anfrage lässt sich nicht lesen: Der Body ist kein JSON, `variables` ist kein JSON-Objekt | `errors` mit `BAD_USER_INPUT` |
| 404 | die API ist in diesem Siteaccess ausgeschaltet | `errors` mit `DISABLED` |
| 503 | die Bibliothek ist nicht installiert | `errors` mit `INTERNAL` |

Jede Antwort ist JSON in UTF-8 und hat `Cache-Control: private, no-store`: Sie hängt vom Benutzer und von der Abfrage
ab, also darf kein gemeinsamer Cache sie behalten, und der Anwendungs-Cache der REST-Schicht ist für sie ausgeschaltet
(`rest.ini [expGraphQLRestController_CacheSettings] ApplicationCache=disabled`). Eine Antwort der Abfrage hat außerdem
den Header `X-GraphQL-Schema` mit dem Schema-Hash und `extensions`:

```json
"extensions": { "requestId": "40b27114794d909f", "schemaHash": "50c68965a5da" }
```

`requestId` ist für jede Anfrage neu (16 hexadezimale Ziffern) und steht in jedem Fehler noch einmal, sodass sich die
Meldung eines Clients den Protokollen zuordnen lässt. `schemaHash` (12 hexadezimale Ziffern) ändert sich, wenn sich
eine Klasse, ein Attribut oder die Benennung ändert: Ein Client, der das Schema oder daraus erzeugten Code
zwischenspeichert, vergleicht ihn und holt das Schema neu, wenn er abweicht. Derselbe Hash steht in
`siteaccess { schemaHash }`.

Eine Abfrage ist höchstens 100 000 Bytes lang.

## Anmelden

Die REST-Schicht liest die Zugangsdaten, wie bei jeder Route unter `/api/`:

| Die Anfrage trägt | Sie läuft als | `currentUser.signedInBy` |
|---|---|---|
| nichts | der anonyme Benutzer (oder `rest.ini [Authentication] DefaultUserID`) | `anonymous` |
| `Authorization: Bearer <OAuth-Token>` | der Benutzer, für den das Token ausgestellt wurde | `token` |
| `Authorization: Bearer expk_...`, ein persönlicher API-Schlüssel mit dem Bereich `graphql:read` | der Eigentümer des Schlüssels | `apikey` |
| das Sitzungs-Cookie, am Sitzungs-Endpunkt `graphql/query` | der angemeldete Benutzer des Browsers | `session` |
| `./console exp:graphql:query --as=<login>` | dieser Benutzer (ohne `--as` anonym) | `console` |

- **Freiwillig, nicht abwesend.** Die Route steht in `rest.ini [RouteSettings] OptionalAuthentication[]`: Sie wird nur
  authentifiziert, wenn die Anfrage Zugangsdaten vorlegt (einen `Authorization`-Header oder einen Token- oder
  Schlüssel-Parameter). Eine Anfrage mit einem falschen oder abgelaufenen Token wird wie auf jeder anderen Route
  abgelehnt; sie fällt nie auf den anonymen Benutzer zurück.
- **Der Bereich `graphql:read`.** `rest.ini` hat `Scopes[graphql:read]=content/read` und
  `RouteScopes[expGraphQLRestController_query]=graphql:read`: Ein persönlicher API-Schlüssel braucht diesen Bereich,
  und sein Eigentümer muss `content/read` weiterhin haben. Ein Schlüssel nur mit dem Bereich `read` wird an
  `/api/graphql` abgelehnt. Bereichs-IDs dürfen jetzt einen Namensraum tragen (`graphql:read`); siehe
  [API-Schlüssel, Bereiche](../../anleitungen/api-schluessel.md#6-bereiche). Senden Sie den Schlüssel im Header
  `Authorization`: Ein Schlüssel in der Adresse wird abgelehnt. Ein Schlüssel für ein Frontend lässt sich auf die
  Siteaccesses beschränken, die es liest (`exp:graphql:keys --key-siteaccess`, `exp:graphql:enable --key-limited`
  oder die Schlüsselseite); siehe
  [API-Schlüssel, Siteaccesses](../../anleitungen/api-schluessel.md#61-einen-schlüssel-auf-siteaccesses-beschränken).
- **Der Bereich `graphql:write`.** Ein Schlüssel, der [Mutationen](#mutationen) sendet, braucht zusätzlich
  `graphql:write` (`Scopes[graphql:write]=content/edit`); jede Mutation prüft weiterhin die Richtlinien des Eigentümers
  an dem Inhalt, den sie ändert.
- **OAuth-Token** kommen aus dem OAuth-Ablauf der REST-Schnittstelle: [REST-API v1 und v2](../../anleitungen/rest-api-v1-und-v2.md).

## Das Schema

Das Schema eines Siteaccess wird aus seinen definierten Inhaltsklassen gebaut, gefiltert durch `graphql.ini`, wenn eine
Anfrage eintrifft. Geben Sie es mit `./console exp:graphql:schema` aus (die Schemasprache) oder lesen Sie es mit einem
beliebigen GraphQL-Client über Introspection.

### Abfragen der Wurzel

```graphql
type Query {
  node(id: Int, remoteId: String, path: String, urlAlias: String, language: String): Content
  content(id: Int, remoteId: String, language: String): Content
  children(parentId: Int!, classes: [String!], sortField: ContentSortField, sortOrder: SortOrder,
           depth: Int = 1, limit: Int, offset: Int, first: Int, after: String, language: String): ContentConnection!
  search(text: String, classes: [String!], subtree: [Int!], sections: [Int!], publishedAfter: String,
         publishedBefore: String, facets: [String!], limit: Int, offset: Int, first: Int, after: String,
         language: String): SearchResult!
  tag(id: Int, remoteId: String, path: String, language: String): Tag          # solange eztags aktiv ist
  tags(parentId: Int = 0, keyword: String, limit: Int, offset: Int, language: String): [Tag!]!
  layout(id: Int, identifier: String, urlAlias: String): Layout                # solange explayouts aktiv ist
  layoutDraft(id: Int, identifier: String): LayoutDraft                        # für Redakteure von Layouts
  layoutPreview(token: String!, language: String): Layout                      # mit einem Layout-Vorschau-Token
  currentUser: User!
  siteaccess: SiteAccess!
  translations: [Language!]!
  contentClasses(identifiers: [String!]): [ContentClass!]!                     # wo Introspection erlaubt ist
}
```

| Abfrage | Antwortet mit |
|---|---|
| `node` | dem Inhalt an einem Ort (Knoten), nach genau einem von: der Knoten-ID, der Remote-ID des Orts, dem Pfad (`/1/2/58/`) oder dem URL-Alias (`about/company`; `""` oder `/` ist der Wurzelknoten des Siteaccess) |
| `content` | einem Inhaltsobjekt an seinem Hauptort, nach genau einem von: seiner ID oder seiner Remote-ID |
| `children` | den Inhalten unterhalb eines Orts (siehe [Listen](#listen-limit-und-offset-oder-cursor)) |
| `search` | den Inhalten, die die Suchmaschine findet, nach Text und Filtern (siehe [Suche](#suche)) |
| `tag`, `tags` | Tags von eztags (siehe [Tags](#tags)) |
| `layout` | einem Layout des Seitenbaukastens (siehe [Layouts](#layouts)) |
| `layoutDraft`, `layoutPreview` | dem Entwurf eines Layouts, und einem Layout mit den Entwürfen, die ein Vorschau-Token nennt (siehe [Layouts ändern](#layouts-ändern-entwürfe-blöcke-veröffentlichen)) |
| `currentUser` | `id`, `login`, `name`, `anonymous`, `signedInBy` des Benutzers, als der die Anfrage läuft |
| `siteaccess` | `name`, `languages`, `rootNodeId`, `schemaHash` |
| `translations` | den Inhaltssprachen der Installation: `code` und `name` |
| `contentClasses` | den Inhaltsklassen des Schemas, für Codegeneratoren (siehe [Inhaltsklassen für Codegeneratoren](#inhaltsklassen-für-codegeneratoren)) |

### Inhaltsklassen für Codegeneratoren

Ein Codegenerator (`codegen` des TypeScript-SDK, ein Plugin des GraphQL Code Generator, ein eigenes Skript) muss mehr
wissen, als die Schemasprache sagt: für welche Klasse ein Typ steht, welches Attribut ein Feld ist, sein Datentyp, ob
es Pflicht oder übersetzbar ist, und die Auswahlmöglichkeiten einer Auswahl. `contentClasses` beantwortet genau das,
im Benennungsstil des Siteaccess, für die Klassen und Attribute, die das Schema zeigt (`ClassList[]`,
`ExcludedClassList[]`, `HiddenFieldList[]` und `HiddenDatatypeList[]` gelten wie überall):

```graphql
{
  siteaccess { name languages schemaHash }
  translations { code name }
  contentClasses(identifiers: ["ng_article"]) {
    identifier typeName name description container
    fields { identifier fieldName name datatype graphqlType mapped required translatable searchable options { id name } }
  }
}
```

| Feld | |
|---|---|
| `identifier`, `typeName` | der Bezeichner der Klasse und der Name ihres Typs im Schema (`ng_article`, oder `NgArticle` im Stil `pascal`) |
| `name`, `description`, `container` | wie die Klassendefinition sie hat |
| `fields[].identifier`, `fields[].fieldName` | der Bezeichner des Attributs und der Name seines Felds (`name` wird `name_field`, siehe [Benennungsstile](#benennungsstile)) |
| `fields[].datatype`, `fields[].graphqlType` | der Datentyp (`ezimage`) und der Typ des Felds im Schema (`Image`, `[SelectionOption!]!`) |
| `fields[].mapped` | `false`, wenn der Datentyp keine eigene Abbildung hat und das Feld sein Text ist (`String`) |
| `fields[].required`, `translatable`, `searchable` | wie das Klassenattribut sie hat |
| `fields[].options` | die Auswahlmöglichkeiten eines Attributs `ezselection` (`id`, `name`); leer bei jedem anderen Datentyp |

Die Antwort ist das Schema, deshalb ist sie dort erlaubt, wo [Introspection](#sicherheit) es ist: standardmäßig für
jede Anfrage (`Introspection=enabled`, jede sieht die Klassen, die sie lesen darf); mit `Introspection=signed-in` werden
anonyme Anfragen mit `INTROSPECTION_DISABLED` abgelehnt. Ein Generator meldet
sich mit einem persönlichen API-Schlüssel an (`graphql:read` genügt), liest `contentClasses` und
`siteaccess { schemaHash }` zusammen und schreibt seine Typen nur dann neu, wenn sich der Hash geändert hat. Dieselbe
Übersicht, ohne Anmeldung, gibt `./console exp:graphql:schema --format=summary --siteaccess=<siteaccess>`.

### Inhalte: ein Typ je Klasse

Jede Inhaltsklasse im Schema ist ein Objekttyp, der das Interface `Content` implementiert. Das Interface hat die
Felder, die jeder Inhalt hat:

| Feld | Typ | |
|---|---|---|
| `id` | `Int!` | die ID des Inhaltsobjekts |
| `remoteId` | `String!` | die Remote-ID des Objekts |
| `name` | `String!` | der Name, in der gelesenen Übersetzung |
| `classIdentifier`, `className` | `String!` | die Klasse |
| `published`, `modified` | `String` | ISO 8601 (`2026-10-29T13:45:00+00:00`) |
| `currentVersion` | `Int!` | die Nummer der jetzt veröffentlichten Version (bei einem gelesenen Entwurf: die veröffentlichte, nicht die des Entwurfs); `publishDraft(expectedVersion:)` prüft sie |
| `language` | `String!` | die Übersetzung, in der die Felder gelesen werden |
| `languages` | `[String!]!` | seine Übersetzungen |
| `mainLanguage` | `String!` | die Sprache, in der es zuerst geschrieben wurde |
| `ownerId`, `ownerName`, `sectionId` | | der Eigentümer und die Sektion |
| `url` | `String` | die Adresse des Orts in diesem Siteaccess |
| `urlAlias` | `String` | der URL-Alias des Orts (`about/company`) |
| `location` | `Location` | der Ort, über den er erreicht wurde: der Knoten, den eine Abfrage oder eine Liste nannte, sonst der Hauptort |
| `mainLocation` | `Location` | der Hauptort |
| `locations` | `[Location!]!` | jeder Ort, den der Benutzer lesen darf |
| `parent` | `Content` | der Inhalt des übergeordneten Orts |
| `children` | `ContentConnection!` | die Inhalte unterhalb des Orts, mit den Argumenten der Wurzelabfrage `children` |

Der Typ einer Klasse fügt danach ein Feld je Attribut hinzu. Seine Beschreibung sind Name und Beschreibung der Klasse
und der Klassenbezeichner; die Beschreibung eines Felds sind Name und Beschreibung des Attributs und der Datentyp. Ein
`Location` hat `id`, `remoteId`, `parentId`, `depth`, `pathString`, `priority`, `hidden`, `invisible`, `urlAlias`,
`url`, `content`, `parent` und `children`.

### Benennungsstile

`[GraphQLSettings] NamingStyle` entscheidet, wie Klassen und Attribute heißen:

| Stil | Klasse `ng_article`, Attribut `short_title` |
|---|---|
| `identifier` (der Standard) | Typ `ng_article`, Feld `short_title`: die Bezeichner der Administration, wie sie sind |
| `pascal` | Typ `NgArticle`, Feld `shortTitle` |
| `map` | wie `identifier`, aber `[GraphQLNaming] TypeNames[ng_article]=Article` und `FieldNames[ng_article/short_title]=shortTitle` haben Vorrang |

Regeln, die in jedem Stil gelten, damit jede Klasse einen gültigen, eindeutigen und stabilen Namen bekommt:

- Ein Zeichen, das GraphQL in einem Namen nicht erlaubt (ein Bindestrich, ein Punkt), wird zu `_`; ein Name, der mit
  einer Ziffer beginnt, bekommt ein `_` davor; ein führendes `__` (für die Introspection reserviert) wird zu einem
  einzelnen `_`.
- **Die Endung `_field`.** Ein Attribut, das wie ein Feld des Interfaces `Content` heißt (`name`, `location`, `url`,
  `children` ...), bekommt die Endung `_field`: Das Attribut `name` einer Klasse ist das Feld `name_field`, neben
  `name`, dem Namen des Objekts.
- **Die Endung `Content`.** Ein Typname, der einer der eigenen Typen des Schemas ist (`Image`, `Location`, `User`,
  `Link` ...), bekommt die Endung `Content`: Die Klasse `image` ist im Stil `pascal` der Typ `ImageContent`.
- Zwei Klassen, deren Namen gleich ausfallen, bekommen `_2`, `_3` ... in der Reihenfolge der Klassen; ebenso zwei
  Attribute einer Klasse.

Wählen Sie den Stil, bevor Clients sich darauf verlassen: Die Abfragen eines Clients nennen die Typen und Felder.

### Datentypen

| Datentyp | GraphQL-Typ |
|---|---|
| `ezstring`, `eztext`, `ezemail`, `ezisbn`, `ezidentifier` | `String` |
| `ezinteger` | `Int` |
| `ezfloat` | `Float` |
| `ezboolean` | `Boolean` |
| `ezdate` | `String`, `2026-10-29` |
| `ezdatetime` | `String`, ISO 8601 |
| `eztime` | `String`, `13:45:00` |
| `ezxmltext` | `RichText`: `html`, `text`, `xml`, `excerpt(length: 200)`, `links` (`RichTextLink`: `urlId`, `url`, `nodeId`, `objectId`, `nodeRemoteId`, `objectRemoteId`, `href`, `anchor`) |
| `ezimage` | `Image`: `url(alias:)`, `width`, `height`, `mimeType` (jeweils mit `alias`), `alt`, `focalPoint(alias:)` (`x`, `y`: der Fokuspunkt der Redaktion in ganzen Prozent dessen, was der Alias zeigt), `variations(aliases:)` |
| `ezbinaryfile`, `ezmedia` | `BinaryFile`: `fileName`, `mimeType`, `size`, `url` (die Download-Adresse), `storedName` und `path` (die Datei im Speicher, wie ein Design sie verlinkt) |
| `ezprice` | `Price`: `price`, `incVat`, `exVat`, `vatPercent`; der Rabatt des Lesers (eZDiscount-Regeln des aktuellen Benutzers): `hasDiscount`, `discountPercent` (0 ohne Rabatt), `discountIncVat`, `discountExVat` |
| `ezurl` | `Link`: `url`, `text` |
| `ezselection` | `[SelectionOption!]!`: `id`, `name` der gewählten Optionen |
| `ezcountry` | `[Country!]!`: `code`, `name` |
| `ezkeyword` | `[String!]!` |
| `ezauthor` | `[Author!]!`: `name` |
| `ezmatrix` | `Matrix`: `columns`, `rows` |
| `ezobjectrelation` | `Content` |
| `ezobjectrelationlist` | `[Content!]!` |
| `ezgmaplocation` | `GeoLocation`: `latitude`, `longitude`, `address` |
| `ezsrrating` (Sternebewertung) | `Rating`: `average` (null ohne Stimmen), `count` |
| `xrowmetadata` | `Metadata`: `title`, `description`, `keywords`, `priority`, `change`, `sitemapUse`, `canonicalUrl` |
| `ngenhancedlink` | `EnhancedLink`: `type` (`internal`, `external`), `url`, `label`, `target`, `suffix`, `rel`, `reference` (wie gespeichert: die Content-ID oder die Adresse), `content` (der verlinkte Inhalt, wenn lesbar) |
| `sckenhancedselection` | `[String!]!`: die gewählten Bezeichner |
| `ngclasslist` | `[String!]!`: Klassenbezeichner |
| `ezoption` | `OptionList`: `name`, `options` (`id`, `value`, `additionalPrice`) |
| `ezmultioption` | `[OptionGroup!]!`: `name`, `options` |
| `ezrangeoption` | `Range`: `name`, `start`, `stop`, `step` |
| `ezmultiprice` | `[CurrencyPrice!]!`: `currency`, `value`, `type` |
| `ezenum` | `[EnumValue!]!`: `element`, `value` |
| `ezsubtreesubscription` | `Boolean` |
| `ezproductcategory` | `String`: der Name der Kategorie |
| `eztags` | `[Tag!]!`, solange eztags aktiv ist ([Tags](#tags)) |
| ein Datentyp einer [Schema-Erweiterung](#schema-erweiterungen) | der Typ, den die Erweiterung ihm gibt |
| jeder andere Datentyp | `String`: die Textform des Felds (`toString()`) |

Jedes Attribut steht im Schema (wenn es nicht ausgeblendet ist): Ein Datentyp ohne eigene Abbildung, aus dem Kernel
oder einer Schema-Erweiterung, ist ein `String` mit dem Text, den der Datentyp für den Export liefert.
`exp:graphql:status` listet diese Datentypen unter `string only`, und `exp:graphql:schema --format=summary` markiert
jedes solche Feld mit `"mapped": false`. Ein Datentyp einer Erweiterung, die im Siteaccess nicht aktiv ist, hat dort
keinen Inhalt, also ist sein Feld `null` (oder eine leere Liste).

## Abfragen, mit Beispielen

Jedes Beispiel hier lief mit `./console exp:graphql:query` auf einer Entwicklungsinstallation mit Demo-Inhalten; die
Antworten sind nur dort gekürzt, wo es dabeisteht. Adressen in einer Antwort beginnen mit Schema und Host der Anfrage
(`https://example.com/...`); auf der Konsole beginnen sie mit `/`.

### Ein Knoten nach URL-Alias, mit seinen Kindern

```graphql
{
  node(urlAlias: "/") {
    name
    classIdentifier
    children(limit: 3) {
      totalCount
      nodes { name classIdentifier urlAlias }
      pageInfo { hasNextPage endCursor }
    }
  }
}
```

```json
{
    "data": {
        "node": {
            "name": "Fit & Healthy",
            "classIdentifier": "ng_frontpage",
            "children": {
                "totalCount": 16,
                "nodes": [
                    { "name": "Fitness", "classIdentifier": "ng_landing_page", "urlAlias": "fitness" },
                    { "name": "Healthy eating", "classIdentifier": "ng_landing_page", "urlAlias": "healthy-eating" },
                    { "name": "Recipes", "classIdentifier": "ng_category", "urlAlias": "recipes" }
                ],
                "pageInfo": { "hasNextPage": true, "endCursor": "ZXhwOjI=" }
            }
        }
    }
}
```

Nach ID: `node(id: 89)`; nach der Remote-ID des Orts: `node(remoteId: "...")`; nach Pfad: `node(path: "/1/2/89/")`.
Ein Inhaltsobjekt an seinem Hauptort: `content(id: 57)` oder `content(remoteId: "...")`. Inhalt, den es nicht gibt oder
den der Benutzer nicht lesen darf, ist `null`.

### Listen: limit und offset, oder Cursor

Ein Listenfeld (`children` der Wurzel, eines Inhalts und eines Orts) nimmt:

| Argument | |
|---|---|
| `classes` | nur Inhalte dieser Klassenbezeichner (eine Klasse, die nicht im Schema steht, entfällt) |
| `sortField`, `sortOrder` | `PATH`, `PUBLISHED`, `MODIFIED`, `SECTION`, `DEPTH`, `CLASS_IDENTIFIER`, `CLASS_NAME`, `PRIORITY`, `NAME`, `NODE_ID`; `ASC` (der Standard) oder `DESC`. Standard: die Sortierung des übergeordneten Orts |
| `depth` | wie tief unterhalb des Orts: 1 (der Standard) die Kinder, 2 auch deren Kinder ... |
| `limit`, `offset` | eine Seite nach Position |
| `first`, `after` | eine Seite nach Cursor: `first` Einträge nach dem Cursor `after` |

Beide Arten der Seitenaufteilung gehen auf demselben Feld; `first` und `after` haben Vorrang vor `limit` und `offset`,
wenn sie angegeben sind. Ohne beide liefert eine Liste `DefaultListLimit` Einträge (25); mehr als `MaxListLimit` (100)
wird darauf gesenkt. `totalCount` kostet eine Zählabfrage und läuft nur, wenn danach gefragt wird.

Die Cursor-Art, wie Relay-Clients sie erwarten:

```graphql
query Articles($parent: Int!, $after: String) {
  children(parentId: $parent, classes: ["ng_article"], depth: 3,
           sortField: PUBLISHED, sortOrder: DESC, first: 2, after: $after) {
    totalCount
    edges { cursor node { name urlAlias } }
    pageInfo { hasNextPage hasPreviousPage startCursor endCursor }
  }
}
```

```bash
./console exp:graphql:query articles.graphql --variables='{"parent": 89}'
./console exp:graphql:query articles.graphql --variables='{"parent": 89, "after": "ZXhwOjE="}'
```

Der zweite Aufruf liefert die nächsten zwei, mit `"hasPreviousPage": true` und `"startCursor": "ZXhwOjI="`. Ein Cursor
ist die Position eines Eintrags in der ganzen Liste; er bleibt gültig, solange sich die Liste nicht ändert. Ein Cursor,
den diese API nicht ausgegeben hat, wird mit `BAD_USER_INPUT` abgelehnt.

### Felder einer Klasse: Inline-Fragmente

`node`, `content`, `children` und die Relationsfelder antworten mit dem Interface `Content`. Die Felder einer Klasse
lesen Sie mit einem Inline-Fragment auf ihren Typ:

```graphql
{
  children(parentId: 89, classes: ["ng_article"], depth: 3, first: 2) {
    nodes {
      name
      ... on ng_article {
        title
        teaser_intro { excerpt(length: 80) }
        related_content { name url }
      }
    }
  }
}
```

Ein Feld einer Klasse ohne das Fragment ist ein Validierungsfehler, der die Typen nennt, die es haben:
`Cannot query field "title" on type "Content". Did you mean to use an inline fragment on "article", ...?`

### Bilder

```graphql
... on ng_article {
  image {
    url(alias: "small")
    alt
    variations(aliases: ["small", "large"]) { alias url width height }
  }
}
```

```json
"image": {
    "url": "/var/site/storage/images/fit-healthy/fitness/effective-training-techniques-isolation-vs-compound/889-1-eng-US/effective-training-techniques-isolation-vs-compound_small.jpg",
    "alt": "",
    "variations": [
        { "alias": "small", "url": "/var/site/storage/images/.../effective-training-techniques-isolation-vs-compound_small.jpg", "width": 100, "height": 75 },
        { "alias": "large", "url": "/var/site/storage/images/.../effective-training-techniques-isolation-vs-compound_large.jpg", "width": 1066, "height": 800 }
    ]
}
```

(Die URLs unter `variations` sind hier gekürzt.) Jede Größe ist ein Bildalias aus `settings/image.ini`, erzeugt beim
ersten Abruf, wie in einem Template. `url`, `width`, `height` und `mimeType` nehmen `alias` (Standard `original`).
`variations` ohne `aliases` liefert die Aliase aus `[GraphQLSettings] ImageAliasList[]` (`small`, `medium`, `large`).
Ein Alias, den `image.ini` nicht kennt, ist ein Fehler mit `BAD_USER_INPUT`.

### Rich Text

```graphql
body { html }                  # gerendertes HTML, wie die Website es zeigt
body { text }                  # reiner Text, eine Zeile je Block
body { xml }                   # das gespeicherte XML
teaser_intro { excerpt(length: 80) }   # der Anfang des reinen Texts, an einem Wort gekürzt, endet mit …
body { xml links { urlId url nodeId objectId href anchor } }   # das XML und die Adresse jedes Links darin
```

Das gespeicherte XML nennt eine externe Adresse über einen Eintrag der Tabelle `ezurl` (`<link url_id="12">`) und
Inhalte über ihre Knoten- oder Objekt-ID. `links` gibt jedem Link die Adresse, auf die die Website selbst verlinkt
(`href`), mit den Rechten des Lesers aufgelöst: eine externe Adresse nur, wenn sie `http`, `https`, `mailto`, `tel`
oder relativ ist, den URL-Alias des Inhalts im antwortenden Siteaccess und `null` für Inhalte, die der Leser nicht
lesen darf. `url` ist die gespeicherte Adresse als Daten (nie `//host`); verlinken Sie mit `href`. Höchstens 500 Links
eines Feldes werden aufgelöst, mit einer festen Zahl von Abfragen.

```json
"links": [ { "urlId": 12, "url": "https://exponential.earth/", "nodeId": null, "objectId": null, "href": "https://exponential.earth/", "anchor": null },
           { "urlId": null, "url": null, "nodeId": 58, "objectId": 57, "href": "https://example.com/about/company", "anchor": null } ]
```

```json
"teaser_intro": { "excerpt": "This Cookie Policy explains what this website stores in your browser, why, and…" }
```

### Suche

`search` fragt die Suchmaschine der Installation (`site.ini [SearchSettings] SearchEngine`): die des Kernels oder Solr
über ezfind. Die Suchmaschine wendet die Rechte des Benutzers an; nur Klassen des Schemas werden durchsucht und
beantwortet.

```graphql
{
  search(text: "pasta", classes: ["ng_article", "ng_recipe"], subtree: [2], publishedAfter: "2024-01-01", first: 10) {
    totalCount
    engine
    nodes { name url ... on ng_article { intro { excerpt(length: 120) } } }
    pageInfo { hasNextPage endCursor }
  }
}
```

| Argument | Filtert nach |
|---|---|
| `text` | den gesuchten Wörtern, in der Syntax der Suchmaschine |
| `classes` | Klassenbezeichnern |
| `subtree` | Knoten-IDs: nur Inhalte darunter |
| `sections` | Sektions-IDs |
| `publishedAfter`, `publishedBefore` | dem Veröffentlichungsdatum, ISO 8601 (`2026-10-30`, `2026-10-30T12:00:00+01:00`) |
| `facets` | den zu zählenden Facetten (`class`, `section`, `author`, `keywords`, `year` ...); nur Solr hat Facetten, die Suchmaschine des Kernels antwortet mit einer leeren Liste |

Eine Suche braucht einen Text oder einen Filter (sonst `BAD_USER_INPUT`); die Suchmaschine des Kernels findet nur nach
Wörtern, braucht also einen Text, Solr findet auch nach Filtern allein. `limit`/`offset` und `first`/`after` wirken wie
bei jeder Liste, `totalCount` ist, was die Suchmaschine zählt, `engine` nennt die Suchmaschine, die geantwortet hat,
und `facets` liefert jede verlangte Facette mit ihren Werten: `{ field values { value name count } }`. Die Suche läuft
einmal für alle ihre Felder, und die URL-Aliasse ihrer Seite entstehen zusammen, wie bei jeder Liste.

### Tags

Solange eztags aktiv ist, fügt seine Schema-Erweiterung (`expGraphQLTagsExtension`, standardmäßig in
`SchemaExtensionList[]`) die Abfragen `tag` und `tags` hinzu, und jedes `eztags`-Feld eines Inhalts ist eine Liste von
`Tag`:

```graphql
{
  tag(path: "Topics/Asian") {            # oder id: 42, oder remoteId: "..."
    id keyword url childrenCount
    parent { keyword }
    path { keyword }                     # von oben bis zum Elterntag
    synonyms { keyword }
    content(classes: ["ng_recipe"], limit: 10) { totalCount nodes { name url } }
  }
  tags(parentId: 0, limit: 20) { id keyword }   # die obersten Tags; keyword: "Pasta" findet nach Schlagwort
  node(urlAlias: "recipes/pad-thai") { ... on ng_recipe { tags { keyword url } } }
}
```

- `Tag`: `id`, `keyword` (in der Übersetzung von `language`, sonst der Hauptübersetzung), `remoteId`, `parentId`,
  `mainTagId`, `isSynonym`, `depth`, `pathString`, `modified`, `languages`, `url` (die Seite des Tags, `tags/view/...`),
  `parent`, `mainTag`, `path`, `children(limit, offset)`, `childrenCount`, `synonyms` und `content`: die Inhalte, die mit
  dem Tag oder einem seiner Synonyme getaggt sind, irgendwo unterhalb der Wurzel des Siteaccess, eine Liste wie jede
  Liste (`classes`, `sortField`, `limit`, `first`/`after` ...), so wie der Benutzer sie lesen darf.
- Die Elterntags, Haupttags und Pfade einer Ebene werden in einem Stapel gelesen.
- `tag` und `tags` antworten nur einem Benutzer mit der Richtlinie `tags/read` (sonst `null` und `[]`); die Tags des
  Felds eines Inhalts gehören zum Inhalt und brauchen keine eigene Richtlinie.

### Layouts

Solange explayouts aktiv ist, fügt seine Schema-Erweiterung (`expGraphQLLayoutsExtension`, standardmäßig in
`SchemaExtensionList[]`) die Abfrage `layout` und das Feld `layout` von `Location` hinzu: das Layout des
Seitenbaukastens, seine Zonen und deren Blöcke, damit ein Frontend eine Seite so aufbauen kann wie die Site.

```graphql
{
  node(urlAlias: "fit-healthy") {
    name
    location {
      layout {                           # das Layout, das die Regeln von explayouts dieser Seite geben
        identifier type
        zones {
          identifier linkedLayoutId      # eine mit einem geteilten Layout verknüpfte Zone zeigt dessen Blöcke
          blocks {
            id definition viewType itemViewType
            title: parameter(name: "title")
            parameters { name value }
            collectionType
            items { name url ... on ng_article { image { url(alias: "small") } } }
            children { definition items { name } }
          }
        }
      }
    }
  }
  home: layout(urlAlias: "") { identifier }   # oder id: 29, oder identifier: "..."
}
```

- `Layout`: `id`, `identifier`, `name`, `type` (der Layouttyp aus `explayouts.ini`), `shared`, `modified`, `zones`,
  `zone(identifier)`.
- `LayoutZone`: `identifier`, `linkedLayoutId`, `linkedZone` (die erste Verknüpfung, wie gespeichert),
  `sourceLayoutId`, `sourceZone` (das Layout und die Zone, deren Blöcke sie zeigt: das Ende ihrer Verknüpfungskette,
  wie der Kernel ihr mit einer Liste der besuchten Zonen folgt; eine Zone mit eigenen Blöcken nennt ihr eigenes Layout
  und sich selbst), `blocks`.
- `LayoutBlock`: `id`, `uuid`, `definition` (die Blockdefinition: `list`, `title`, `html` ...), `viewType`,
  `itemViewType`, `name`, `position`, `placeholder`, `parameters` (`name`, `value` wie gespeichert), `parameter(name)`,
  `collectionType` (`manual`, `dynamic` oder null), `totalCount` (alle Einträge seiner Sammlung, zum Blättern; null
  ohne Sammlung), `items` (die Inhalte seiner Sammlung an ihren Orten, so wie der Benutzer sie lesen darf: von Hand
  gelegt oder das Ergebnis der Abfrage einer dynamischen Sammlung), `children` (die Blöcke eines Containers).
- `id` ist die ID einer Zeile: Der Entwurf und jede Veröffentlichung kopieren die Blöcke in neue Zeilen. `uuid` ist
  der Block selbst, im Entwurf und nach der Veröffentlichung derselbe (seit 6.0.15 mit explayouts 1.5.1 und
  explayouts_core 1.0.20; ein vorher gespeicherter und noch nicht nachgetragener Block antwortet `block-<id>`, was sich
  beim Veröffentlichen ändert).
- `layout` nimmt genau eines von `id`, `identifier`, `urlAlias`; ein ausdrückliches `null` ist kein Argument, also
  wird `layout(id: null)` mit `BAD_USER_INPUT` abgelehnt und nie mit dem Layout der Startseite beantwortet.
- `layout` beantwortet nur veröffentlichte Layouts der Site: nie einen Entwurf, nie ein Layout der Administration. Die
  Abfrage einer dynamischen Sammlung läuft wie beim Rendern der Seite (Offset, Limit, angeheftete Einträge), für die
  Seite von `urlAlias` oder des Orts: Sammlungen, die der Seite folgen (ihre Kinder, ohne sie selbst, ihr Thema),
  antworten wie auf der Seite.
- Eine Antwort mit einem veröffentlichten Layout nennt sein [Purge-Tag](#geschwindigkeit) `lay<id>`, und `lay<id>` der
  Layouts, die seine verknüpften Zonen zeigen (die erste Verknüpfung und das Ende der Kette). Das Veröffentlichen eines
  Layouts vermerkt das Ereignis `layout.publish` mit den `purgeTags` `lay<id>`: Ein Frontend leert jede Seite, die das
  Layout zeigte, oder einen geteilten Kopf- oder Fußbereich darin.
- Die Parameter und die Sammlungen der Blöcke einer Ebene kommen in je einem Stapel, die Einträge einer Sammlung mit
  einer Abfrage.

### Layouts ändern: Entwürfe, Blöcke, Veröffentlichen

Mit explayouts_core und `LayoutEditor=enabled` (graphql.ini `[GraphQLSettings]`; **standardmäßig ausgeschaltet**) bringt
die Schema-Erweiterung von explayouts die Entwürfe des Layout-Editors in die API, für einen Live-Editor, der eine Seite
dort ändert, wo sie gezeigt wird. Ausgeschaltet sind `layoutDraft`, `layoutPreview`, die Mutationen unten und die
Ereignisart `layout.publish` nicht im Schema (eine Abfrage danach ist `VALIDATION`), und die Erweiterung meldet
`explayouts/2` statt `explayouts/2+editor`; `uuid`, `sourceLayoutId`, `sourceZone` und die Tags `lay<id>` gibt es in
beiden Fällen. Einschalten mit `./console exp:graphql:enable --layout-editor --apply` (mit `--siteaccess=` auch im
Siteaccess der Administration: ein Veröffentlichen im Layout-Editor vermerkt `layout.publish` dort, wo es läuft). Jedes dieser Felder braucht die Richtlinie des
Layout-Editors, `explayouts_ui_api/edit` (ohne sie `FORBIDDEN`), und die Mutationen folgen den
[Regeln jeder Mutation](#mutationen): `POST`, angemeldet, `graphql:write` für einen API-Schlüssel, das Formular-Token
für eine Sitzung, im Audit als `content.graphql.mutation` erfasst (das Objekt ist `layout`), der Antwort-Cache wird
geleert.

| Feld | Tut |
|---|---|
| `layoutDraft(id \| identifier)` | der Entwurf eines Layouts (`LayoutDraft`: die Felder von `Layout` und `publishedId`), oder null, wenn es keinen hat |
| `createLayoutDraft(id \| identifier)` | der Entwurf: aus dem veröffentlichten Layout angelegt (Blöcke, Parameter, Sammlungen), oder der vorhandene; Status `DRAFT` |
| `updateLayoutBlock(layoutId, blockId \| uuid, parameters, viewType, itemViewType, name)` | ändert einen Block des Entwurfs: Parameter (`LayoutBlockParameterInput`: `name`, `value`; ein Wert null entfernt einen), eine Ansicht und eine Eintragsansicht seiner Definition, seinen Namen; Status `DRAFT` |
| `publishLayout(id)` | veröffentlicht den Entwurf (Status `PUBLISHED`); die Zeile des Entwurfs ist weg, `published` ist jetzt das Layout; vermerkt das Ereignis `layout.publish` |
| `discardLayoutDraft(id)` | entfernt den Entwurf (Status `DELETED`); ein nie veröffentlichtes Layout behält seinen Entwurf |
| `createLayoutPreviewToken(layoutId, contents, ttl)` | ein Token für `layoutPreview(token:)` (`LayoutPreviewToken`: `token`, `expires`, `layoutId`, `contents`) |
| `layoutPreview(token, language)` | der Entwurf (sonst das veröffentlichte Layout), den das Token nennt, mit den Inhaltsversionen, die es nennt, statt der veröffentlichten; ohne Anmeldung |

- `id`/`layoutId` ist die ID einer der beiden Zeilen des Layouts, der veröffentlichten oder des Entwurfs.
  `publishLayout` und das Veröffentlichen im Editor sind derselbe Code (`expLayoutsCoreLayoutService::publish()`), der
  nur einen Entwurf veröffentlicht.
- Ein Block wird über `uuid` (im Entwurf und im veröffentlichten Layout dieselbe) oder über `blockId` benannt; eine ID
  des veröffentlichten Layouts benennt den Block des Entwurfs mit derselben uuid. Ein Block, den eine verknüpfte Zone
  zeigt, gehört zum geteilten Layout und wird abgelehnt (`FORBIDDEN`): Ändern Sie ihn im Entwurf jenes Layouts, wie der
  Editor es tut.
- Eine Ansicht oder Eintragsansicht, die die Definition des Blocks (`explayouts.ini [BlockDefinition_*]`) nicht nennt,
  ist `BAD_USER_INPUT`, ebenso ein Parametername, der nicht aus Buchstaben, Ziffern, `_`, `.`, `-` besteht (am Anfang
  ein Buchstabe), mehr als 100 Parameter und ein Wert über 64 KiB.
- `layoutDraft(id: null)` wird abgelehnt wie `layout(id: null)`.
- Ein Layout-Vorschau-Token nennt das Layout über seinen Bezeichner und bis zu 50 Inhaltsversionen
  (`PreviewVersionInput`: `id`, `version`), jede eine Version, die der Benutzer lesen darf (ein eigener Entwurf, oder
  mit `content/versionread`). Es ist signiert wie ein Vorschau-Token für Inhalte, unter dem eigenen Präfix `expl1`,
  also wird keine Art für die andere gehalten; es gilt `PreviewTokenTtl` (höchstens `MaxPreviewTokenTtl`). Die Antwort
  von `layoutPreview` nennt kein Purge-Tag des Layouts und ist nie für einen geteilten Cache.

```graphql
mutation { createLayoutDraft(identifier: "home") { status layout { id publishedId } } }
mutation {
  updateLayoutBlock(layoutId: 29, uuid: "9f0c2f4e-5b1a-4d43-8a43-1f0b8f1c1e2a",
                    parameters: [{ name: "title", value: "Frühling" }], viewType: "title_large") {
    status block { id uuid viewType parameters { name value } }
  }
}
mutation { createLayoutPreviewToken(layoutId: 29, contents: [{ id: 59338, version: 4 }], ttl: 600) { token expires } }
mutation { publishLayout(id: 29) { status published { id modified } } }
```

Eine Installation, die explayouts auf 1.5.1 aktualisiert, führt `update/database/<engine>/1.4/dbupdate-1.4.57-1.4.58.sql`
von explayouts aus und dann `php bin/php/ezexec.php extension/explayouts/bin/php/backfill_block_uuids.php`, das den
Blöcken eines Entwurfs die uuids der veröffentlichten Blöcke gibt, aus denen sie kopiert wurden.

### Migrationen

Die Schema-Erweiterung der Migrationen (`expMigrationGraphQLExtension`, standardmäßig in `SchemaExtensionList[]`)
fügt vier Abfragen der Wurzel hinzu, die lesen, was `./console exp:migration:status` und Setup > Migrationen zeigen.
Sie antworten nur Benutzern mit der Richtlinie `migration/read` (allen anderen null oder eine leere Liste), und nichts
in der API führt eine Migration aus oder nimmt sie zurück: Das bleibt bei der Konsole und der Administration, wo
„Bestätigen Sie, dass Sie es sind" gefragt wird.

```graphql
{
  migrationStatus { pending failed orphans total ready environment engine lock warnings errors }
  pending: migrations(state: "pending") { id source description file }
  migrations(source: "site") { id state changed runId finishedAt }
  migrationRuns(limit: 5) { id state startedAt finishedAt runBy captionBefore commitId pushState }
  migrationRun(id: "20261108-100000-ab12cd") { id state migrations { id state durationMs engine message } }
}
```

- `MigrationStatus`: die Zählungen, die Umgebung, die Datenbank-Engine, wer die Sperre hält, die Warnungen und Fehler.
- `Migration`: `id`, `source` (`kernel`, `site` oder eine Erweiterung), `description`, `stage`, `file`, `state`
  (`done`, `pending`, `not-needed`, `failed`, `unknown`), `detail`, `changed` (die Datei hat sich nach dem Anwenden
  geändert) und `runId` / `finishedAt` des Laufs, der sie aufgezeichnet hat.
- `MigrationRun`: ein Lauf oder eine Rücknahme, seine Sicherungspunkte, Commit, Tag und Push; `migrations` nennt, was
  er geschrieben hat, nur in `migrationRun`.
- Dieselben Daten liefert REST unter `/api/migration/v1/status`, `/runs` und `/runs/<id>`
  ([REST-API v1 und v2](../../anleitungen/rest-api-v1-und-v2.md#9-migrationen)). Ein API-Schlüssel braucht `graphql:read`
  für die GraphQL-Abfragen oder `migration:read` für die REST-Routen, sein Eigentümer `migration/read`.

### Sprachen

Ohne `language` werden die Felder in der Übersetzung gelesen, die der Siteaccess zeigt (die erste seiner Sprachen, die
das Objekt hat). `language` an `node`, `content` und `children` fragt nach einer anderen; hat das Objekt keine solche
Übersetzung, gilt die Wahl des Siteaccess. `language` und `languages` des Inhalts sagen, was gelesen wurde und was es
gibt:

```graphql
{
  node(urlAlias: "fitness", language: "ger-DE") { name language languages mainLanguage }
  translations { code name }
}
```

```json
{
    "data": {
        "node": { "name": "Fitness", "language": "eng-US", "languages": [ "eng-US" ], "mainLanguage": "eng-US" },
        "translations": [
            { "code": "eng-US", "name": "English (American)" },
            { "code": "ger-DE", "name": "German" },
            { "code": "qlo-ZZ", "name": "Lorem Ipsum" }
        ]
    }
}
```

Die Seite hat keine deutsche Übersetzung, also wird sie englisch gelesen, und `language` sagt es.

### Wer fragt, und wo

```graphql
{
  siteaccess { name languages rootNodeId schemaHash }
  currentUser { id anonymous signedInBy }
}
```

```json
{
    "data": {
        "siteaccess": { "name": "site", "languages": [ "eng-US" ], "rootNodeId": 89, "schemaHash": "50c68965a5da" },
        "currentUser": { "id": 10, "anonymous": true, "signedInBy": "console" }
    }
}
```

## Mutationen

Mutationen ändern Inhalte: anlegen, eine neue Version schreiben, übersetzen, einen Entwurf veröffentlichen, entfernen,
verschieben, verbergen und wieder sichtbar machen, einen weiteren Ort geben, Bilder hochladen. Sie sind **zusammen mit
dem Endpunkt eingeschaltet** (`MutationsEnabled=enabled` ist der Standard). Für eine API, die nur liest, schalten Sie
sie je Siteaccess aus, mit `./console exp:graphql:disable --siteaccess=<name> --mutations --apply`, der Schaltfläche
**Mutationen aus** in Setup > GraphQL oder von Hand:

```ini
# settings/siteaccess/<der Siteaccess, der nur liest>/graphql.ini.append.php
[GraphQLSettings]
MutationsEnabled=disabled
```

Solange sie aus sind, hat das Schema keinen Typ `Mutation`, und eine Mutation wird mit `DISABLED` abgelehnt.
Solange sie eingeschaltet sind, gelten für jede Mutation dieselben Regeln wie in der Administration:

- **Die Richtlinien des Benutzers.** Jede Mutation prüft die Rechte des Benutzers, als der sie läuft, an dem Inhalt,
  den sie ändert: `content/create` unter dem Elternknoten (für die Klasse und die Sprache), `content/edit` am Objekt (in
  der Sprache), `content/remove` an jedem Ort, den sie entfernt, `content/edit` und `content/remove` an einem Ort, den
  sie verschiebt, und `content/create` unter dem neuen Elternknoten, `content/hide`, `section/assign` für die Sektion, `state/assign` für jeden Zustand. Inhalt, den der Benutzer nicht
  lesen darf, wird mit `NOT_FOUND` beantwortet, so wie eine Abfrage ihn als nicht vorhanden beantwortet; Inhalt, den er
  lesen, aber nicht ändern darf, mit `FORBIDDEN`. Eine Klasse, die das Schema nicht zeigt (die Benutzerkonten,
  `ExcludedClassList[]`), wird nie geschrieben, ebenso wenig ein verborgenes Feld oder ein verborgener Datentyp
  (`HiddenFieldList[]`, `HiddenDatatypeList[]`: das Benutzerkonto, das Passwort). Ein Ort der obersten Ebene wird nie
  entfernt oder verschoben.
- **Die Workflows.** Eine Mutation führt die eigenen Operationen des Kernels aus, `content/publish`, `content/delete`,
  `content/move`, `content/hide`, `content/addlocation`, `content/updatesection` und `content/updateobjectstate`, also laufen die Workflows, die daran hängen, wie in der
  Administration. Eine Veröffentlichung, die ein Freigabe-Workflow anhält, antwortet `PENDING`; eine, die ein Workflow
  abbricht, `CANCELLED`.
- **Wer eine senden darf.** Eine Mutation wird mit `POST` gesendet, nie mit `GET`. Eine anonyme Anfrage wird abgelehnt
  (`FORBIDDEN`), außer mit `AnonymousMutations=enabled`, und dann entscheidet die Rolle Anonymous; die einzige
  Ausnahme ist eine Operation, deren Wurzelfelder alle eine [Schema-Erweiterung](#schema-erweiterungen) für anonyme
  Aufrufer öffnet (etwa eine Newsletter-Anmeldung), die dann selbst prüft. Ein persönlicher
  API-Schlüssel braucht neben `graphql:read` den Bereich `graphql:write` (`rest.ini Scopes[graphql:write]=content/edit`).
  Der Sitzungs-Endpunkt (der Playground) braucht das Formular-Token der Sitzung im Header `X-CSRF-Token`, wie jeder
  andere `POST` einer angemeldeten Sitzung. Ein OAuth-Token und die Konsole (`exp:graphql:query --as=<login>`) brauchen
  nichts weiter.
- **Das Audit.** Jede Mutation wird als `content.graphql.mutation` aufgezeichnet: die Mutation, wie die Anfrage
  angemeldet war, ihre Anfrage-ID, der API-Schlüssel, die Bezeichner der geschriebenen Felder (nie ihre Werte), der
  Status und die geänderten IDs. Die eigenen Ereignisse des Kernels zu der Änderung (`content.node.move`,
  `content.node.remove.trash` ...) sind ihre Kinder. Eine abgelehnte oder fehlgeschlagene ist
  `content.graphql.mutation.failed`, mit dem Grund (`anonymous`, `scope`, `form_token`, `get`, `forbidden`,
  `not_found`, `bad_user_input` ...). Beide sind standardmäßig an; siehe [das Audit](../../bc/6.0/audit.md).
- **Der Antwort-Cache.** Eine Mutation, die etwas geändert hat, lässt den [Antwort-Cache](#geschwindigkeit) verfallen,
  und die Antwort einer Mutation wird nie behalten.

### Die Mutationen

| Mutation | Tut |
|---|---|
| `createContent(parentId, classIdentifier, fields, language, remoteId, publish)` | legt Inhalt unter einem Ort an und veröffentlicht ihn (`publish: false`: lässt einen Entwurf) |
| `updateContent(id, fields, language, publish)` | schreibt die angegebenen Felder in eine neue Version (die anderen behalten ihren Wert) und veröffentlicht sie, oder lässt einen Entwurf |
| `translateContent(id, language, fields, publish)` | fügt eine Übersetzung hinzu: eine neue Version in der Sprache, kopiert aus der Hauptsprache |
| `publishDraft(id, version, expectedVersion)` | veröffentlicht einen Entwurf (einen eigenen, oder einen, den der Benutzer lesen und bearbeiten darf); mit `expectedVersion` mit `CONFLICT` abgelehnt, wenn jetzt eine andere als diese Version veröffentlicht ist |
| `updateDraft(id, version, fields, language)` | (`DraftEditing=enabled`) schreibt die angegebenen Felder in einen eigenen Entwurf, dieselbe Version (keine neue); der Entwurf bleibt ein Entwurf |
| `discardDraft(id, version)` | (`DraftEditing=enabled`) entfernt einen Entwurf (einen eigenen, oder einen, den der Benutzer bearbeiten darf; der Entwurf eines nie veröffentlichten Inhalts nimmt den Inhalt mit), Status `DELETED` |
| `deleteContent(id \| nodeId, trash)` | entfernt einen Ort (`nodeId`) oder jeden Ort eines Objekts (`id`); in den Papierkorb, außer mit `trash: false` |
| `moveContent(nodeId, newParentId)` | verschiebt einen Ort unter einen anderen |
| `hideContent(nodeId)`, `revealContent(nodeId)` | verbirgt einen Ort samt dem Inhalt darunter oder macht ihn wieder sichtbar |
| `addLocation(id, parentId)` | gibt Inhalt einen weiteren Ort |
| `assignSection(nodeId, sectionId, scope)` | legt den Inhalt eines Orts in eine Sektion: `scope` `subtree` (der Standard, auch alles darunter, was der Benutzer zuweisen darf) oder `object`; nur eine Sektion, die `section/assign` für das Objekt erlaubt |
| `setObjectStates(id, states)` | setzt Objektzustände, jeden als `gruppe/zustand` nach Bezeichner (`review/approved`); als Ganzes abgelehnt, wenn einer unbekannt ist (`BAD_USER_INPUT`) oder `state/assign` ihn nicht erlaubt (`FORBIDDEN`); die eigenen Gruppen des Kernels (`ez...`) werden hier nicht gesetzt |
| `restoreContent(id, parentId)` | stellt Inhalt aus dem Papierkorb wieder her, unter seinem ursprünglichen Elternknoten oder unter `parentId` (nötig, wenn der ursprüngliche nicht mehr da ist): `content/restore` und `content/create` unter dem Elternknoten; veröffentlicht über `content/publish`, also laufen dessen Workflows |
| `uploadImage(parentId, file, name, alt, classIdentifier, fieldIdentifier, nameIdentifier, language, publish)` | legt ein Bild aus einer mit der Anfrage gesendeten Datei an |
| `uploadFromUrl(parentId, url, ...)` | legt ein Bild aus einer `https`-Adresse auf einem Host aus `UploadFromUrlHostList[]` an (Importe; aus, solange die Liste leer ist) |
| `createPreviewToken(id, version, language, ttl)` | ein kurzlebiges Token, um eine Version (einen Entwurf) mit `preview(token:)` zu lesen |

Jede antwortet mit einem `ContentPayload`: `status` (`PUBLISHED`, `DRAFT`, `PENDING`, `CANCELLED`, `DONE`, `TRASHED`,
`DELETED`), `contentId`, `nodeId`, `version` und `content`, der Inhalt, wie der Benutzer ihn jetzt lesen darf (bei einem
Entwurf: diese Version). Eine Mutation, die fehlschlägt, antwortet `null` und einen Fehler; die Mutationen vor ihr in
derselben Anfrage behalten ihre Antworten, da die Spezifikation die Felder einer Mutation nacheinander ausführt.

### Felder: `FieldInput`

Ein Feld wird über seinen Attribut-Bezeichner geschrieben (den der Administration, welcher
[Benennungsstil](#benennungsstile) auch gilt) und seinen Wert im Textformat seines Datentyps: das Format des
CSV-Imports und von `fromString()` (eine Textzeile wie sie ist, eine Ganzzahl als Ziffern, ein Datum als Unix-Zeit,
eine Auswahl als ihre Optionsnamen, getrennt durch `|`, eine Relationsliste als Objekt-IDs, getrennt durch `-` ...).
Ein Rich-Text-Feld (`ezxmltext`) nimmt auch `format: TEXT` (reiner Text, ein Absatz je Textblock, getrennt durch eine
Leerzeile) oder `format: HTML` (einfaches HTML: `p`, `h1` bis `h6`, `strong`, `em`, `a`, Listen, Tabellen; unbekanntes
Markup fällt weg). Ein neues Objekt braucht jedes Pflichtfeld.

```graphql
mutation {
  createContent(parentId: 2, classIdentifier: "folder", fields: [
    { identifier: "name", value: "Neuigkeiten" },
    { identifier: "short_description", value: "Was passiert.\n\nUnd warum.", format: TEXT }
  ]) {
    status contentId nodeId
    content { name url }
  }
}
```

```json
{ "data": { "createContent": { "status": "PUBLISHED", "contentId": 59338, "nodeId": 57446,
                               "content": { "name": "Neuigkeiten", "url": "/neuigkeiten" } } } }
```

Erst ein Entwurf, ein Blick darauf, dann veröffentlichen:

```graphql
mutation { updateContent(id: 59338, fields: [{ identifier: "name", value: "Neuigkeiten und Geschichten" }], publish: false) { status version } }
mutation { createPreviewToken(id: 59338, version: 2, ttl: 600) { token expires } }
mutation { publishDraft(id: 59338, version: 2) { status content { name } } }
```

Mit `DraftEditing=enabled` (graphql.ini `[GraphQLSettings]`; **standardmäßig ausgeschaltet**, eingeschaltet mit
`./console exp:graphql:enable --draft-editing --apply`) schreibt ein Editor, der oft speichert, in einen Entwurf: das erste Speichern mit `updateContent(publish: false)`, jedes
weitere mit `updateDraft(id:, version:)`, das in dieselbe Version schreibt, statt jedes Mal eine neue aus der
veröffentlichten anzulegen. `discardDraft` entfernt einen Entwurf, der nicht gebraucht wird (die Schaltfläche
Verwerfen). Arbeiten mehrere Redakteure zugleich, lesen Sie beim Beginn des Entwurfs `currentVersion` mit dem Inhalt
und geben Sie sie `publishDraft` als `expectedVersion` mit: Hat inzwischen jemand eine andere Version veröffentlicht,
wird das Veröffentlichen mit `CONFLICT` abgelehnt, und nichts wird veröffentlicht.

```graphql
mutation { updateDraft(id: 59338, version: 2, fields: [{ identifier: "name", value: "Nachrichten und mehr" }]) { status version } }
mutation { publishDraft(id: 59338, version: 2, expectedVersion: 1) { status } }   # CONFLICT, wenn Version 1 nicht mehr die veröffentlichte ist
```

### Dateien: Multipart-Anfragen

Ein Feld einer Datei (`ezimage`, `ezbinaryfile`, `ezmedia` und die Datentypen aus `FileDatatypeList[]`) nimmt eine mit
der Anfrage gesendete Datei, nie einen Wert: Ein Pfad in einem Wert ließe einen Client jede Datei des Servers
importieren. Die Datei kommt nach der
[GraphQL multipart request specification](https://github.com/jaydenseric/graphql-multipart-request-spec), die Apollo
Client (`apollo-upload-client`), urql und graphql-request senden: ein `POST` als `multipart/form-data` mit dem Feld
`operations` (die JSON-Anfrage), dem Feld `map` (welche Datei in welche Variable geht) und den Dateien.

```bash
curl https://example.com/api/graphql -H 'Authorization: Bearer <token>' \
  -F operations='{"query":"mutation ($f: Upload!) { uploadImage(parentId: 52, file: $f, alt: \"Der Hafen\") { status contentId content { name } } }","variables":{"f":null}}' \
  -F map='{"0":["variables.f"]}' \
  -F 0=@hafen.jpg
```

Eine Datei in einem `FieldInput` geht genauso nach `variables.<Variable>.<n>.upload`. Der Skalar `Upload` nimmt nur
eine solche Datei; ein Text wird abgelehnt. Bevor eine Datei gespeichert wird, wird sie geprüft: `MaxUploadSize`
(standardmäßig 32 MiB; `upload_max_filesize` und `post_max_size` von PHP halten eine größere Anfrage früher auf), eine
Datei, die PHP nicht vollständig erhalten hat, und jede Prüfung aus `UploadCheckList[]`, Klassen, die
`expGraphQLUploadCheck` implementieren (ein Virenscanner, ein Filter für Dateitypen). Die erste Prüfung, die einen
Grund nennt, lehnt die Datei damit ab; eine fehlende Prüfung lehnt jede Datei ab, also lässt ein entfernter Scanner nie
ungeprüfte Dateien durch. Die Datei wird unter ihrem Namen mit nur Buchstaben, Ziffern, `-`, `_` und `.` gespeichert;
die Bild-Aliase entstehen wie bei einem Bild, das in der Administration hochgeladen wird.

`uploadFromUrl` holt eine Datei, die der Server selbst liest, für Importe: nur `https`, von einem Host aus
`UploadFromUrlHostList[]` (genau; leer: ausgeschaltet), ohne Weiterleitungen, höchstens `MaxUploadSize`.

### Entwürfe und Vorschau-Token

`content(id:, version:)` liest eine Version eines Objekts (einen Entwurf, eine archivierte Version) für einen Benutzer,
der das darf: einen eigenen Entwurf, oder mit `content/versionread`. `createPreviewToken` erzeugt ein Token für eine
Version in einer Sprache, gültig `PreviewTokenTtl` Sekunden (standardmäßig 3600, höchstens `MaxPreviewTokenTtl`);
`preview(token:)` liest diese Version damit, auch ohne Anmeldung, damit ein Frontend einem Redakteur die Seite zeigen
kann, bevor sie veröffentlicht ist. Ein Token ist mit dem geheimen Schlüssel der Installation signiert
(`EXP_SECRET_KEY` oder `var/secrets/exp_secret.key`), braucht keine Tabelle und wird abgelehnt (`FORBIDDEN`), sobald
es abgelaufen ist, verändert wurde oder der geheime Schlüssel rotiert wurde.

```graphql
{ preview(token: "exp1.eyJvIjo1OTMzOC...") { name ... on folder { short_description { html } } } }
```

## Gespeicherte Abfragen

Eine gespeicherte Abfrage (Persisted Query) liegt auf dem Server und wird mit einer Id statt mit ihrem Text
aufgerufen: Die Adresse bleibt kurz, wer sie aufruft, kann die Abfrage nicht ändern, und nur gespeicherte Abfragen
werden im [Antwort-Cache](#geschwindigkeit) gehalten. Die Id ist der SHA-256 der Abfrage (64 Hexadezimalziffern) oder
der Name, unter dem sie gespeichert wurde.

```bash
# jede .graphql-Datei eines Verzeichnisses gegen das Schema prüfen, nichts speichern
./console exp:graphql:persist frontend/queries/
# speichern: jede unter ihrem SHA-256 und ihrem Dateinamen ohne .graphql
./console exp:graphql:persist frontend/queries/ --apply
./console exp:graphql:persist menu.graphql --name=main-menu --apply
./console exp:graphql:persist --list
./console exp:graphql:persist --remove=main-menu --apply
```

Eine Abfrage, die nicht zum Schema passt (ein Syntaxfehler, ein unbekanntes Feld), wird abgelehnt, und dann wird nichts
gespeichert. Der Speicher ist `var/<site>/graphql/persisted/`: `<sha256>.graphql` und `names.json`. Eine Erweiterung
oder ein Deployment liefert Abfragen stattdessen in einem Verzeichnis von `PersistedQueryDirectoryList[]` aus: Jede
`<name>.graphql` dort ist die gespeicherte Abfrage `<name>`, nur lesbar.

Eine aufrufen:

```bash
# nach Namen, GET: variables und operationName wie bei jedem GET
curl 'https://example.com/api/graphql?id=articles50'
curl 'https://example.com/api/graphql?id=menu&variables=%7B%22depth%22%3A2%7D'
# nach Hash, in einem JSON-Body
curl -H 'Content-Type: application/json' -d '{"id":"21f7a4e0...ffad"}' https://example.com/api/graphql
# auf der Konsole
./console exp:graphql:query --id=articles50
```

**Die automatischen Persisted Queries von Apollo** funktionieren so, wie Apollo Client sie sendet: Eine Anfrage mit
`extensions={"persistedQuery":{"version":1,"sha256Hash":"<sha256>"}}` und ohne Abfrage führt die gespeicherte
Abfrage aus oder wird mit `PersistedQueryNotFound` (`PERSISTED_QUERY_NOT_FOUND`) beantwortet; der Client sendet dann
den Text mit dem Hash, und der Server speichert ihn, wenn die Anfrage Abfragen speichern darf
(`AutomaticPersistedQueries`: standardmäßig `signed-in`, höchstens `MaxPersistedQueries` Stück), und führt ihn in jedem
Fall aus. Ein Hash, der nicht der der Abfrage ist, wird abgelehnt (`BAD_USER_INPUT`).

**Nur gespeicherte Abfragen.** `PersistedQueriesOnly=anonymous` lässt anonyme Anfragen nur gespeicherte Abfragen
ausführen; `enabled` tut das für jede Anfrage an `/api/graphql`. Eine Ad-hoc-Abfrage wird dann mit
`PERSISTED_QUERY_REQUIRED` abgelehnt. Der Playground (der Sitzungs-Endpunkt) und die Konsole führen jede Abfrage aus.
`PersistedQueries=disabled` schaltet gespeicherte Abfragen ab (`PERSISTED_QUERY_NOT_SUPPORTED`).

## Echtzeit: Webhooks und Subscriptions

Zwei Wege, von Änderungen an Inhalten zu erfahren, während sie geschehen, beide aus demselben **Ereignisjournal**:

| | Webhooks | Subscriptions |
|---|---|---|
| Wer hört zu | ein anderer Server (ein Shop, ein Suchindex, ein CDN, ein Chat-Kanal) | ein Client: ein Browser, eine App, ein Dashboard |
| Wie | die Installation sendet einen signierten JSON-Body per POST an eine URL | der Client hält einen Stream offen: SSE unter `/api/graphql/subscribe` oder ein WebSocket (`graphql-transport-ws`) mit Velocity |
| Rechte | von einem Administrator eingerichtet, gesendet unabhängig von den Richtlinien des Inhalts | jedes Ereignis nur an Abonnenten, die seinen Inhalt lesen dürfen, je Ereignis geprüft |
| Eingerichtet mit | `./console exp:graphql:webhooks --add=... --apply`, Setup > GraphQL | `subscription { ... }` vom Client |
| Zustellung | mindestens einmal, mit Wiederholungen über Stunden, protokolliert | solange der Stream offen ist; ein Client, der sich mit `Last-Event-ID` wieder verbindet, verpasst nichts, was das Journal noch hat |

### Das Ereignisjournal

Wo immer sich Inhalte ändern (in der Administration, durch eine GraphQL-Mutation, einen Befehl, einen Cronjob, einen
Import), notiert der Kernel es und schreibt am Ende dieser Anfrage, nach ihrer Transaktion, eine JSON-Zeile je Ereignis
nach `var/<site>/graphql/events/`:

| Ereignis | Wann |
|---|---|
| `publish` | die erste Version eines Objekts wird veröffentlicht (neuer Inhalt) |
| `update` | eine spätere Version wird veröffentlicht |
| `trash` | ein Objekt kommt in den Papierkorb |
| `delete` | ein Objekt wird endgültig entfernt |
| `move` | ein Ort wird unter einen anderen Elternknoten verschoben |
| `hide`, `reveal` | ein Ort wird verborgen oder wieder sichtbar |
| `mutation` | eine GraphQL-Mutation war erfolgreich (`mutation` nennt sie: `createContent`, `moveContent` ...) |
| `clear` | die Inhalts-Caches wurden als Ganzes geleert (jeder View-Cache oder der GraphQL-Cache): `data.scope` ist `content` oder `graphql`; ohne Inhaltsobjekt, einmal je Anfrage; nur an einen Webhook oder eine Subscription, die es nennen |

Ein Ereignis enthält die Objekt-ID und die Remote-ID, die Version, die Klasse, den Namen, die Sprache und die Sprachen
der Version, die Orte und ihre Elternknoten und die Zeit. Aus der Anfrage, die den Inhalt geändert hat, wird nichts
gesendet: Die Webhooks sendet ein Cronjob-Teil, und eine Subscription liest das Journal selbst. Das Journal wird nur
geschrieben, solange die API eingeschaltet ist und jemand zuhört (Subscriptions an oder ein Webhook eingerichtet); eine
Datei wächst bis `[GraphQLEvents] JournalMaxBytes` (5 MB), dann beginnt die nächste, und die neuesten `JournalKeep` (3)
Dateien bleiben. Dateien statt einer Tabelle: Eine Subscription folgt dem Journal ohne Datenbankverbindung, jeder
PHP-FPM- und Velocity-Worker sieht dieselben Ereignisse, und ein Schreiber hängt unter einer exklusiven Sperre an.

**Migrationen.** Die Inhalte, die eine Migration ändert, stehen im Journal wie die Änderung eines Redakteurs, mit dem
Feld `migration` (der ID der Migration) an jedem Ereignis, auch in der Nutzlast eines Webhooks und in einer
Subscription (`ContentEvent.migration`). Eine Migration, die Tausende Objekte ändert, sagt in ihrem Kopf, was aus ihren
Änderungen wird ([das Dateiformat](../../spezifikationen/6.0/migrationsdateiformat.md#der-kopf)):

| `events:` | Was das Journal erhält |
|---|---|
| `each` (Standard) | jede Änderung als eigenes Ereignis, mit der Migration gekennzeichnet |
| `summary` | kein Ereignis je Änderung; am Ende ein `mutation`-Ereignis mit `mutation: "migration"`, `migration` und den geänderten `objectIds` und `nodeIds` (je höchstens 1000) |
| `none` | nichts |

Eine Migration, die scheitert und zurückgerollt wird, hinterlässt keines ihrer Ereignisse (keines, das noch nicht
geschrieben war: ein Befehl schreibt alle 50). Ein Lauf von Migrationen selbst erreicht andere Systeme über das
Audit-Protokoll (`system.migration.*`, die Webhook-Senke von `audit.ini`), nicht über das Journal.

### Ereignisse für Frontends

Ein Frontend, das die API cacht (Next.js, ein CDN-Worker, eine App), validiert bei diesen Ereignissen neu. Das
TypeScript-SDK (`@exponentialcms/client`) gibt ihnen die Namen, die Frontends verwenden, und macht aus jedem die
[Cache-Tags](#geschwindigkeit), die zu leeren sind:

| SDK-Name | Arten | Leeren |
|---|---|---|
| `content.published` | `publish`, `update` | `c<objectId>`, `l<nodeId>`, `pl<parentNodeId>` |
| `node.moved` | `move` | wie oben, mit dem alten und dem neuen Elternknoten |
| `node.hidden`, `node.revealed` | `hide`, `reveal` | wie oben |
| `node.deleted` | `trash`, `delete` | wie oben |
| `cache.cleared` | `clear` | `ez-all` |
| `layout.published` | `layout.publish` (explayouts) | `lay<layoutId>`: die `purgeTags` des Ereignisses |

Jedes Ereignis trägt seine `purgeTags`; ein Empfänger, der leert, was sie nennen, braucht keine eigene Tabelle. Ein
Webhook für ein Frontend nennt die Arten, auf die es reagiert, `clear` darunter:
`./console exp:graphql:webhooks --add=front --url=https://front.example.com/api/revalidate
--events=publish,update,move,hide,reveal,trash,delete,clear,layout.publish --apply`.

### Ereignisarten von Paketen

Seit 6.0.15 kann ein Paket Webhooks und Subscriptions über eigene Ereignisse informieren (ein Newsletter-Abonnement
wurde bestätigt, eine Bestellung bezahlt, ein Formular abgeschickt), als eigene Ereignisarten, statt die Art
`mutation` zu leihen. Seine [Schema-Erweiterung](#schema-erweiterungen) gibt sie an, und das Paket meldet jedes
Ereignis mit einem Aufruf.

**Angeben.** Die Klasse aus `SchemaExtensionList[]` implementiert zusätzlich `expGraphQLEventExtension`:

```php
class myShopGraphQLExtension implements expGraphQLSchemaExtension, expGraphQLEventExtension
{
    // isAvailable(), name(), queryFields() ... wie bei jeder Schema-Erweiterung

    public function eventKinds()
    {
        return array(
            'shop.order.paid' => array(
                'description' => 'An order was paid.',
                'object' => false,                          // an kein Inhaltsobjekt gebunden
                'policy' => array( 'shop', 'administrate' ),  // wer es hören darf: uneingeschränkter Zugriff auf diese Policy
                'fields' => array( 'orderId' => 'int', 'currency' => 'string', 'itemIds' => 'int[]' ),
            ),
        );
    }
}
```

| Regel | |
|---|---|
| Name | mindestens zwei durch Punkte getrennte Teile aus Kleinbuchstaben und Ziffern, jeder mit einem Buchstaben am Anfang, höchstens 64 Zeichen (`shop.order.paid`); der erste Teil ist nach Konvention das Paket. Die Arten des Kernels haben keinen Punkt, die beiden kommen sich also nie in die Quere |
| Wer es hören darf | `object` (das Ereignis betrifft ein Inhaltsobjekt: wer das Objekt lesen darf, hört es), `policy` (`array( module, function )`: nur wer sie **ohne Einschränkung** hat, hört es, denn eine Einschränkung lässt sich ohne Objekt nicht beurteilen) oder beides (beides muss gelten); eine Art mit keinem von beiden wird abgelehnt |
| Felder | höchstens 20, benannt wie `orderId`, mit den Typen `int`, `string`, `bool`, `int[]`, `string[]` |
| Doppelte | eine Art, die zwei Erweiterungen angeben, bleibt bei der ersten in `SchemaExtensionList[]` |

Eine Angabe, die eine Regel bricht, wird mit ihrem Grund abgelehnt, die anderen Arten der Erweiterung werden
registriert, und `exp:graphql:status` listet beides auf. Eine Art ist in einem Siteaccess bekannt, solange ihre
Erweiterung dort verfügbar ist.

**Keine Personendaten.** Die Felder sind die Prüfstelle, die Personendaten aus dem Journal und aus jedem Webhook
heraushält: Sie tragen IDs und Zustände, nie E-Mail-Adressen, Namen oder Text, den eine Person geschrieben hat. Der
Kernel kann einen Wert nicht beurteilen; er behält nur, was die Art angibt, mit dem angegebenen Typ.

**Melden.**

```php
expGraphQLEventListener::packageEvent( 'shop.order.paid', array( 'orderId' => 812, 'currency' => 'EUR' ) );
// an ein Inhaltsobjekt gebunden: seine ID und, wenn gewünscht, die Orte, die es betrifft
expGraphQLEventListener::packageEvent( 'newsletter.subscription.confirmed', array( 'listId' => 57 ), $listObjectId );
```

Das Ereignis wird wie ein Inhaltsereignis vermerkt und am Ende der Anfrage geschrieben, nur solange jemand zuhört; eines,
das an ein Objekt gebunden ist, bekommt im Journal Klasse, Orte und Sprachen des Objekts. Nur die angegebenen Felder
bleiben: Ein nicht angegebenes Feld oder eines mit falschem Typ fällt mit einer Warnung weg, die Feld und Art nennt
(nie den Wert), ein String über 1000 Zeichen und eine Liste über 100 Einträge werden gekürzt, und Felder, die zusammen
mehr als 8 KB brauchen, bleiben weg (das Ereignis wird ohne sie geschrieben, mit einem Fehler im Protokoll). Eine
unbekannte Art oder eine an ein Objekt gebundene Art ohne ihr Objekt wird protokolliert und nicht vermerkt.
`packageEvent()` antwortet, ob es das Ereignis vermerkt hat; es wirft nie, die Anfrage, die es meldet, scheitert also
nie daran. Während einer Migration folgt ein Paketereignis `events: none` und trägt sonst das Feld `migration`, wird
aber nie in eine `summary` eingerechnet.

**Purge-Tags.** Ein Ereignis einer Paketart leert nichts, außer das Paket nennt die Tags, die seine Antworten tragen:
das sechste Argument von `packageEvent()` (`array( 'lay29' )`), Tags so, wie die Antworten sie nennen (Kleinbuchstaben
und Bindestriche, Ziffern am Ende, höchstens 100). Sie sind die `purgeTags` des Ereignisses, in der Nutzlast eines
Webhooks und in einer Subscription.

**Die Arten, die der Kernel mitbringt.** Die Schema-Erweiterung von explayouts meldet `layout.publish` an (Felder
`layoutId`, `identifier`, `shared`; Richtlinie `explayouts_ui_api/read`; Purge-Tag `lay<layoutId>`), einmal vermerkt
bei jedem Veröffentlichen eines Layouts, über `publishLayout` oder über den Layout-Editor (ab explayouts_core 1.0.20).

**Wer es bekommt.** Ein Webhook bekommt ein Paketereignis nur, wenn seine `Events[]` die Art oder ihren Namensraum
nennen (`Events[]=shop.*`); ein Endpunkt, der keine Ereignisse nennt, bekommt weiter nur die Arten des Kernels, wie
bisher. Eine Subscription fragt in `contentEvents(events: [shop_order_paid])` danach (in der Aufzählung ist jeder Punkt
ein Unterstrich); `contentEvents` ohne `events` folgt nur den Arten des Kernels. Das Ereignis zeigt seine Felder in
`data`: in der Nutzlast eines Webhooks als Objekt (`"data":{"orderId":812,"currency":"EUR"}`), in einer Subscription
als Liste von `ContentEventDatum` (`name`, `value` für einen Einzelwert als Text, `values` für eine Liste). Der Header
`X-Exponential-Event` und das Feld `event` eines Webhooks tragen die Art mit Punkten.

### Webhooks

```bash
# ein Probelauf zeigt die Änderung an settings/override/graphql.ini.append.php
./console exp:graphql:webhooks --add=shop --url=https://shop.example.com/hooks/exponential \
    --events=publish,update,trash --classes=ng_article --siteaccess=site
# schreiben, das Signiergeheimnis erzeugen und einmal zeigen
./console exp:graphql:webhooks --add=shop --url=https://shop.example.com/hooks/exponential \
    --events=publish,update,trash --classes=ng_article --siteaccess=site --apply
./console exp:graphql:webhooks --test=shop --apply       # ein Testereignis (ping), sofort
./console exp:graphql:webhooks                           # die Liste, ihr Zustand, wartende und aufgegebene
./console exp:graphql:webhooks --log --limit=50          # das Zustellprotokoll
./console exp:graphql:webhooks --rotate=shop --grace=86400 --apply   # ein neues Signiergeheimnis; das alte signiert einen Tag mit
./console exp:graphql:webhooks --replay=<Zustell-ID> --apply         # eine Zustellung erneut senden (oder --replay=shop --from= --to=)
./console exp:graphql:webhooks --remove=shop --apply
```

Dasselbe geht in Setup > GraphQL, Abschnitt *Webhooks* (gezeigt mit `webhook/read`, geändert mit `webhook/manage` oder
`graphql/administrate`), der auch die
letzten Zustellungen zeigt. In beiden Fällen wird der Endpunkt zu Einstellungen:

```ini
[GraphQLWebhooks]
EndpointList[]=shop

[GraphQLWebhook_shop]
URL=https://shop.example.com/hooks/exponential
Events[]=publish
Events[]=update
Events[]=trash
SiteAccessList[]=site
ClassList[]=ng_article
Secret=graphql.webhook.shop
Payload=event
```

`Events[]` leer: jedes Ereignis der Arten des Kernels außer `clear` (genannt: `Events[]=clear`, das kein Filter nach
Klasse, Teilbaum oder Siteaccess auslässt, denn es betrifft jeden Inhalt); die [Arten von Paketen](#ereignisarten-von-paketen) nur, wenn
sie genannt sind, einzeln (`Events[]=shop.order.paid`) oder per Namensraum (`Events[]=shop.*`). Eine genannte Art, die
keine Schema-Erweiterung des Siteaccess registriert, der die Einstellungen liest, ist eine Warnung (in der Liste von
`exp:graphql:webhooks` und in Setup > GraphQL), keine Ablehnung: Das Journal wird von jedem Siteaccess geschrieben. Ein
Ereignis ohne Inhaltsobjekt erreicht keinen Endpunkt, der nach Siteaccess, Klasse oder Teilbaum filtert.
`SiteAccessList[]`: nur Inhalte unter dem Wurzelknoten dieser Siteaccesses
(`content.ini [NodeSettings] RootNode`), in ihren Sprachen (`SiteLanguageList[]`). `SubtreeList[]`: nur Inhalte an
oder unter diesen Knoten. `Enabled=disabled` behält einen Endpunkt, sendet ihm aber nichts.

**Die Anfrage.** `POST`, `Content-Type: application/json`:

```json
{"data":{"contentEvent":{"id":"1761815702120381-5b0c2e7a","event":"publish","time":"2026-10-30T09:15:02.120Z",
  "objectId":312,"remoteId":"8f2c...","version":1,"classIdentifier":"ng_article","name":"Ten minutes of mobility",
  "language":"eng-US","languages":["eng-US"],"nodeIds":[868],"mainNodeId":868,"parentNodeIds":[556],
  "oldParentNodeId":null,"newParentNodeId":null,"mutation":null}},
 "extensions":{"schema":"exp-graphql-webhook/1","webhook":"shop","delivery":"1761815760004112-c41d9e02","attempt":1}}
```

mit den Headern `X-Exponential-Webhook`, `X-Exponential-Event`, `X-Exponential-Event-Id`, `X-Exponential-Delivery`,
`X-Exponential-Timestamp` (Sekunden seit der Epoche) und `X-Exponential-Signature: sha256=<hex>`, dem HMAC-SHA-256 von
`<timestamp>.<body>` mit dem Signiergeheimnis des Endpunkts. `Payload=query` sendet stattdessen die Antwort einer
gespeicherten Abfrage (`Query=`, ihr Name oder SHA-256), ausgeführt als `QueryUser` (ein Login; standardmäßig der
anonyme Benutzer) mit den Variablen `objectId`, `nodeId` (der Hauptort), `version`, `language` und `event`; das
Ereignis steht dann in `extensions.event`.

**Die Prüfung** auf der Empfängerseite: die Signatur über den Zeitstempel und den unveränderten Body, in konstanter Zeit
verglichen, und ein Zeitstempel, der höchstens fünf Minuten abweicht (so kann eine aufgezeichnete Anfrage später nicht
wiederholt werden):

```php
$body = file_get_contents( 'php://input' );
$ts = $_SERVER['HTTP_X_EXPONENTIAL_TIMESTAMP'] ?? '';
$expected = 'sha256=' . hash_hmac( 'sha256', $ts . '.' . $body, getenv( 'EXPONENTIAL_WEBHOOK_SECRET' ) );
if ( !ctype_digit( $ts ) || abs( time() - (int)$ts ) > 300
     || !hash_equals( $expected, $_SERVER['HTTP_X_EXPONENTIAL_SIGNATURE'] ?? '' ) )
{
    http_response_code( 401 );
    exit;
}
```

```js
// Node.js (express.raw({ type: 'application/json' }) behält den Body, wie er kam)
const crypto = require('crypto');
const ts = req.get('X-Exponential-Timestamp');
const expected = 'sha256=' + crypto.createHmac('sha256', process.env.EXPONENTIAL_WEBHOOK_SECRET)
  .update(ts + '.' + req.body).digest('hex');
const given = req.get('X-Exponential-Signature') || '';
const fresh = Math.abs(Date.now() / 1000 - Number(ts)) <= 300;
if (!fresh || given.length !== expected.length || !crypto.timingSafeEqual(Buffer.from(given), Buffer.from(expected))) {
  return res.sendStatus(401);
}
```

Eine Kernel-Installation kann `expGraphQLWebhooks::verify( $secret, $timestamp, $body, $signature )` verwenden (`''`,
wenn gültig, sonst `stale_timestamp` oder `bad_signature`).

**Senden, Wiederholungen, das Protokoll.** Der Cronjob-Teil `graphqlwebhooks` (in der Gruppe `frequent` und allein als
`php runcronjobs.php graphqlwebhooks` für einen kürzeren Abstand) liest das Journal ab der Stelle, an der sein letzter
Lauf aufhörte, legt für jeden Endpunkt, der ein Ereignis haben will, eine Zustellung in den Ausgang und sendet, was
fällig ist. Eine 2xx-Antwort stellt sie zu; alles andere (ein Fehlerstatus, eine Zeitüberschreitung nach `Timeout`
Sekunden, keine Antwort) wird nach `RetryBackoff` Sekunden (30) erneut versucht, jedes Mal doppelt so spät bis
`MaxBackoff` (eine Stunde), höchstens `MaxAttempts` (8) Mal; dann bleibt die Zustellung in
`var/<site>/graphql/webhooks/failed/`. Eine Zustellung behält ihre ID (`X-Exponential-Delivery`) über ihre
Wiederholungen und ein Ereignis seine ID über alle Endpunkte: Ein Empfänger entfernt damit Doppelte, denn zugestellt
wird mindestens einmal. Weiterleitungen werden nicht verfolgt. Jeder Versuch ist eine Zeile von
`var/<site>/graphql/webhooks/deliveries.jsonl` (Zeit, Webhook, Ereignis, Ergebnis, Status, Millisekunden, Fehler; nie
ein Body oder ein Geheimnis). Ein erster Lauf beginnt am Ende des Journals: Ein Endpunkt bekommt, was nach seiner
Einrichtung geschieht.

**Zustellung über die Job-Warteschlange.** Mit `Delivery=queue` in seinem Block werden die Zustellungen eines
Endpunkts Jobs von [expqueue](erweiterungen/expqueue.md) statt Dateien des Postausgangs, solange expqueue mit
seinen Tabellen aktiv ist: ein Job des Typs `graphql.webhook` (`settings/expqueue.ini`) je Zustellung, geschlüsselt
nach der Zustellungs-ID (zweimal eingereiht ist es ein Job), mit der Ressource `graphql-webhook:<name>` (so begrenzt
`[QueueResource_graphql-webhook:<name>] MaxConcurrent`, wie viele gleichzeitig an einen Empfänger gehen) und
`MaxAttempts` Versuchen. Die Worker der Warteschlange senden ihn mit demselben Body, derselben Signatur, denselben
Headern und derselben Protokollzeile; ein fehlgeschlagener Versuch wird frühestens nach dem Backoff des Endpunkts
wiederholt, und der letzte kommt in den Dead Letter von Setup > Job-Warteschlange, wo er von Hand wiederholt werden
kann. Die Worker senden sie, nicht der Cronjob-Teil, auf dem Knoten, auf dem einer läuft; der Job trägt das Ereignis,
nie das Geheimnis. Solange expqueue nicht aktiv ist oder einen Job ablehnt (ein Kontingent), geht die Zustellung wie
bisher in den Postausgang. Gesetzt wird es mit `--delivery=queue` von `exp:graphql:webhooks --add`; die Liste des
Befehls (`delivery queue`) und die Webhooks von Setup > GraphQL (das Tag *job queue*) zeigen den Modus.

```ini
[GraphQLWebhook_front]
URL=https://front.example.com/api/revalidate
Delivery=queue
```

**Das Signiergeheimnis** steht nie in einer Einstellungsdatei, einem Protokoll oder, nachdem es erzeugt wurde, auf einer
Seite: `--add` und Setup > GraphQL erzeugen 32 Zufallsbytes, legen sie im [Geheimnisspeicher](geheimnisspeicher.md) des
Kernels ab (verschlüsselt, Setup > Secrets) unter dem Namen, den `Secret` nennt (`graphql.webhook.<name>`), und zeigen
sie einmal. `Secret=env:SHOP_HOOK_SECRET` liest stattdessen eine Umgebungsvariable. Um ein Geheimnis zu wechseln, setzen
Sie in Setup > Secrets und beim Empfänger einen neuen Wert; `--remove` entfernt das Geheimnis des Endpunkts aus dem
Speicher mit.

### Subscriptions

```graphql
subscription NewArticles {
  contentPublished(classes: ["ng_article"], parentId: 556) {
    event
    objectId
    time
    content {
      name
      url
      ... on ng_article { teaser_intro { text } }
    }
  }
}
```

| Feld von `Subscription` | Ereignisse |
|---|---|
| `contentEvents(events: [ContentEventKind!], classes, parentId, subtreeId)` | die aus `events` (keine: jede Art des Kernels); die [Arten von Paketen](#ereignisarten-von-paketen) des Siteaccess nur, wenn sie genannt sind |
| `contentPublished(classes, parentId, subtreeId)` | `publish` und `update` |
| `contentUpdated(...)` | `update` |
| `contentDeleted(...)` | `trash` und `delete` (`content` ist `null`) |
| `contentMoved(...)` | `move` |
| `contentHidden(...)` | `hide` und `reveal` |

`classes` nennt Klassenbezeichner, `parentId` den Knoten, direkt unter dem der Inhalt liegt, `subtreeId` einen Knoten,
an oder irgendwo unter dem er liegt. Jedes Feld antwortet mit einem `ContentEvent`: `id`, `event`, `time`, `objectId`,
`remoteId`, `version`, `classIdentifier`, `name`, `language`, `languages`, `nodeIds`, `mainNodeId`, `parentNodeIds`,
`oldParentNodeId`, `newParentNodeId`, `mutation`, `data` (die Felder eines Ereignisses eines Pakets, leer für die
Ereignisse des Kernels) und `content` (der Inhalt, wie er jetzt ist, mit jedem Feld des Schemas). Ein Ereignis einer
Art, die das Schema nicht kennt (ihr Paket ausgeschaltet), wird übersprungen; eines eines Pakets wird nach der Regel
seiner Art zugestellt ([wer es hören darf](#ereignisarten-von-paketen)). Eine Subscription fragt nach genau einem
dieser Felder; sie wird wie eine Abfrage geprüft (Tiefe, Komplexität, Introspection), bevor ihr Stream öffnet.
`/api/graphql` lehnt eine Subscription ab; senden Sie sie an `/api/graphql/subscribe`.

```graphql
subscription { contentEvents(events: [newsletter_subscription_confirmed]) { event time data { name value values } } }
```

**Server-Sent Events**, mit PHP-FPM hinter Apache und mit Velocity gleichermaßen, im Protokoll von
[graphql-sse](https://github.com/enisdenjo/graphql-sse/blob/master/PROTOCOL.md) („distinct connections“):

```bash
curl -N -H 'Accept: text/event-stream' -H 'Content-Type: application/json' -H 'Authorization: Bearer <Token oder Schlüssel>' \
     -d '{"query":"subscription { contentPublished(classes: [\"ng_article\"]) { event objectId content { name url } } }"}' \
     https://example.com/api/graphql/subscribe
```

```text
: subscribed

event: next
id: 4.182211
data: {"data":{"contentPublished":{"event":"publish","objectId":312,"content":{"name":"Ten minutes of mobility","url":"/Fit-Healthy/Ten-minutes-of-mobility"}}}}

: heartbeat
```

```js
import { createClient } from 'graphql-sse';
const client = createClient({ url: '/api/graphql/subscribe', headers: { Authorization: 'Bearer ' + token } });
for await (const result of client.iterate({ query: 'subscription { contentPublished { objectId content { name url } } }' })) {
  console.log(result.data.contentPublished);
}
```

Ein `GET` mit `query` (und `variables`, `operationName`) in der Adresse geht auch, so dass eine einfache `EventSource`
abonnieren kann (sie kann keine Header senden: anonym, mit `AnonymousSubscriptions=enabled`, oder mit dem
Token-Parameter der REST-Schicht). Hören Sie auf das Ereignis `next`. Eine Abfrage an `/api/graphql/subscribe` wird
als ein `next` und ein `complete` beantwortet.

**WebSocket**, mit Velocity: Der Server nimmt unter `/api/graphql/subscribe` einen WebSocket an, der das Unterprotokoll
`graphql-transport-ws` anbietet (velocity.ini `[ServerSettings] GraphQLWebSocketPaths[]`), spricht das
[Protokoll](https://github.com/enisdenjo/graphql-ws/blob/master/PROTOCOL.md) selbst und öffnet für jede Subscription
den Event-Stream von oben über seine Worker. Jeder `graphql-ws`-Client (Apollo Clients `GraphQLWsLink`, urql, Relay)
funktioniert:

```js
import { createClient } from 'graphql-ws';
const client = createClient({ url: 'wss://example.com/api/graphql/subscribe',
                              connectionParams: { Authorization: 'Bearer ' + token } });
client.subscribe({ query: 'subscription { contentDeleted { event objectId name } }' },
                 { next: (r) => console.log(r.data), error: console.error, complete: () => {} });
```

`Authorization`, `X-Api-Key`, `X-Siteaccess` und `Accept-Language` aus dem Payload von `connection_init` (und ein
String `token`, gesendet als Bearer-Token) gehen mit jeder Anfrage der Verbindung mit; ein Browser kann bei einem
WebSocket keine Header setzen. Apache mit PHP-FPM spricht kein WebSocket: Nutzen Sie dort SSE, oder setzen Sie Velocity
vor `/api/graphql/subscribe`.

**Rechte, je Ereignis.** Eine Subscription läuft als der Benutzer, der sie geöffnet hat, und jedes Ereignis wird für
diesen Benutzer geprüft, wenn es geschieht: Der Benutzer wird neu gelesen, der Inhalt muss lesbar sein (`content/read`
mit seinen Einschränkungen, verborgene Orte so, wie die Einstellungen des Benutzers es sagen), und erst dann wird die
Auswahl der Subscription darauf ausgeführt. Ein Objekt im Papierkorb oder ein gelöschtes Objekt ist nicht mehr lesbar,
also wird sein Ereignis gegen die Richtlinien geprüft, die die Rollen des Benutzers geben, mit dem, was das Ereignis
festhielt (Klasse, Sektion, Besitzer, Orte, Objektzustände); eine Einschränkung, die sich so nicht beurteilen lässt,
lehnt ab. Ein Benutzer, der das Recht verliert, etwas zu lesen, bekommt dessen Ereignisse sofort nicht mehr; ein
widerrufener Schlüssel endet beim nächsten Start des Streams.

**Keine Datenbank beim Warten.** Ein Stream hält einen PHP-Prozess (ein PHP-FPM-Kind oder einen Velocity-Worker
innerhalb seines `StreamShare`), solange er offen ist, aber keine Datenbankverbindung: Er schließt die Verbindung der
Anfrage, bevor er zu warten beginnt, folgt dem Journal über Dateien und öffnet für jedes Ereignis, das er zustellt, eine
Verbindung, die er gleich danach wieder schließt.

**Grenzen.**

- `MaxSubscriptions` (200) gleichzeitig offen in der Installation, `MaxSubscriptionsPerUser` (5) für einen angemeldeten
  Benutzer, `MaxSubscriptionsPerAddress` (10) für eine IP-Adresse; darüber wird die Anfrage mit `429` und
  `SUBSCRIPTION_LIMIT` abgelehnt. Gezählt wird in `var/<site>/graphql/subscriptions/` von jedem Worker gleich; ein
  Stream, der keinen Herzschlag mehr gibt, zählt nach drei Herzschlägen (mindestens einer Minute) nicht mehr.
- `AnonymousSubscriptions=disabled` (der Standard) lehnt anonyme Subscriptions mit `FORBIDDEN` ab.
- Ein Kommentar (`: heartbeat`) alle `SubscriptionHeartbeat` Sekunden (15) hält Proxys davon ab, den Stream zu
  schließen, und findet einen Client, der gegangen ist.
- Ein Stream endet nach `SubscriptionMaxDuration` Sekunden (280, unter Velocitys `StreamTimeout` von 300) oder nach
  `SubscriptionIdleTimeout` Sekunden ohne Ereignis (0: nie); der Client verbindet sich mit `Last-Event-ID` wieder
  (SSE-Clients und die Brücke von Velocity tun das selbst) und bekommt die verpassten Ereignisse, solange das Journal
  sie noch hat.
- Mit Velocity muss ein WebSocket `connection_init` innerhalb von 10 Sekunden senden, wird nach 60 Sekunden ohne
  Subscription geschlossen, alle 30 Sekunden angepingt und hält höchstens 20 Subscriptions (velocity.ini
  `GraphQLWebSocketInitTimeout`, `GraphQLWebSocketIdleTimeout`, `GraphQLWebSocketPingInterval`,
  `GraphQLWebSocketMaxSubscriptions`).
- Die Ratenbegrenzung zählt die Anfrage, die einen Stream öffnet, wie jede Anfrage.

**Einrichten.** Subscriptions kommen mit dem Endpunkt (`Subscriptions=enabled`). Halten Sie `MaxSubscriptions` unter
dem, was für Seiten bleibt: Jeder offene Stream hält ein PHP-FPM-Kind (`pm.max_children`) oder einen Velocity-Worker
(`StreamShare` von `Workers`, standardmäßig ein Viertel); über dieser Grenze antwortet Velocity mit `503` und
`Retry-After`. Ein Reverse-Proxy davor darf die Antwort nicht puffern (für nginx wird `X-Accel-Buffering: no` gesendet)
und muss sie `SubscriptionMaxDuration` lang offen lassen.

## Sicherheit

- **Die Richtlinien gelten immer.** Jedes Inhaltsobjekt, jeder Ort und jede Relation wird über das Rechtesystem mit
  den Rechten des Benutzers gelesen, als der die Anfrage läuft: Inhalt, den der Benutzer nicht lesen darf, ist in einem
  einzelnen Feld `null` und fehlt in einer Liste und in einer Relationsliste, genau wie ein `fetch` im Template ihn
  auslässt. `totalCount` zählt, was der Benutzer lesen darf. Der anonyme Benutzer liest, was die Rolle Anonymous
  erlaubt.
- **Was das Schema zeigt.** Eine Klasse oder ein Attribut, das nicht im Schema steht, kann niemand abfragen:
  `ExcludedClassList[]` hält standardmäßig die Benutzerkonten, die Benutzergruppen und die Einstellungsklassen heraus
  (`user`, `user_group`, `common_ini_settings`, `template_look`); `ClassList[]` nennt stattdessen die einzigen gezeigten
  Klassen; `HiddenFieldList[]` blendet Attribute aus (`ng_article/internal_note`, oder `*/internal_note` in jeder
  Klasse); `HiddenDatatypeList[]` blendet Datentypen aus (standardmäßig `ezuser` und `ezpassword`: Logins,
  E-Mail-Adressen und Passwort-Hashes stehen nie im Schema). Inhalt einer Klasse, die nicht im Schema steht, ist `null`,
  auch wo der Benutzer ihn lesen darf. `HiddenFieldList[]` blendet standardmäßig die Adressen der Standard-Formularklassen
  aus: den Empfänger (`recipient`), an den ein Formular seine Mail schickt, und die Adresse des Absenders, die es
  sammelt (`feedback_form/recipient`, `feedback_form/email`, `ng_contact_form/recipient`, `ng_contact_form/sender_email`
  und die übrigen Empfänger der `ng_*_form`-Klassen und von `cjw_feedback_form`).
- **E-Mail-Adressen werden nicht anonym gelesen.** Ein Feld eines Datentyps aus `AnonymousHiddenDatatypeList[]`
  (standardmäßig `ezemail`) bleibt im Schema, ist für eine anonyme Anfrage aber `null`, was immer die Rolle Anonymous
  lesen darf; eine mit Token, persönlichem API-Schlüssel oder Sitzung angemeldete Anfrage liest es, wie die Rechte des
  Benutzers es erlauben. `AnonymousAllowedFieldList[]` nennt die Adressen, die öffentlich sein sollen
  (`contact/public_email`, oder `*/public_email` in jeder Klasse); `AnonymousHiddenDatatypeList[]` allein, eine leere
  Liste, schaltet die Regel ab.
- **Introspection** (das Schema lesen, wie es ein GraphQL-Client oder der Playground tut) ist standardmäßig für jede
  Anfrage erlaubt (`Introspection=enabled`): Anonyme Besucher lesen den öffentlichen Vertrag, nur die Klassen, die sie
  lesen dürfen. `signed-in` beschränkt sie auf angemeldete Anfragen, `disabled` erlaubt sie niemandem (die Konsolenbefehle geben es trotzdem aus).
- **Grenzen, geprüft, bevor eine Abfrage läuft.** `MaxDepth` (12): die tiefste Verschachtelung von Feldern.
  `MaxComplexity` (1000): Jedes Feld zählt 1, ein Listenfeld zählt sein `limit` oder `first` (oder `DefaultListLimit`)
  mal die Felder darunter, sodass eine Liste von 100 Einträgen mit einer Liste von 100 darunter sofort abgelehnt wird:
  `Die Abfrage hat eine Komplexität von 20202; höchstens 1000 sind erlaubt.` (`COMPLEXITY_LIMIT`). `MaxListLimit` (100) begrenzt jede Seite,
  und eine Abfrage ist höchstens `MaxQueryLength` Bytes lang (100 000).
- **Nur gespeicherte Abfragen**, für anonyme Anfragen oder für alle (`PersistedQueriesOnly`,
  [oben](#gespeicherte-abfragen)): Ein Frontend in Produktion, das immer nur seine eigenen gespeicherten Abfragen
  sendet, lässt nichts anderes zum Ausprobieren übrig.
- **Ratenbegrenzung.** Ein angemeldeter Benutzer oder ein persönlicher API-Schlüssel darf `RateLimit` Anfragen (600) in
  `RateLimitWindow` Sekunden (60) senden, eine anonyme IP-Adresse `RateLimitAnonymous` (120), ein öffentlicher
  Leseschlüssel `RateLimitPublicKey` (3000); `0` schaltet eine Grenze
  ab. Eine Anfrage über ihrer Grenze wird mit `429 Too Many Requests`, `RATE_LIMITED` und `Retry-After` beantwortet,
  bevor ein Schema gebaut wird oder eine Abfrage läuft; jede Antwort trägt `X-RateLimit-Limit`,
  `X-RateLimit-Remaining` und `X-RateLimit-Reset`. Die Zähler sind kleine Dateien in `var/cache/graphql/rate/` mit
  exklusiver Sperre, also zählt jeder PHP-FPM- und jeder [Velocity](velocity-webserver.md)-Worker dieselben Anfragen,
  ohne Datenbankverbindung. Der Playground zählt je Benutzer; die Konsole ist nicht begrenzt. Ein Lasttest von einer
  Adresse braucht `RateLimitAnonymous=0` (oder ein Token) im gemessenen Siteaccess.
- **Änderungen nur durch die Prüfungen.** Eine Abfrage ändert nie Inhalte. [Mutationen](#mutationen) sind zusammen
  mit dem Endpunkt eingeschaltet (`MutationsEnabled=enabled`, der Standard; `disabled` in einem Siteaccess macht seine
  API zu einer, die nur liest); sie gehen nur mit `POST`, werden für anonyme Anfragen
  (`AnonymousMutations`), für einen Schlüssel ohne `graphql:write` und für eine Sitzung ohne ihr Formular-Token
  abgelehnt, gegen die Richtlinien des Benutzers geprüft, über die Operationen des Kernels und ihre Workflows
  ausgeführt und im Audit aufgezeichnet.
- **Kein Caching über Rechte hinweg.** Eine Ad-hoc-Antwort ist `private, no-store` und wird nie behalten. Die Antwort
  einer gespeicherten Abfrage wird je Benutzerrechten gehalten (die Rollen des Benutzers und die Werte seiner
  eingeschränkten Rollenzuweisungen, so wie der View-Cache sie schlüsselt), also bekommt ein Benutzer nie eine Antwort,
  die für andere Rechte entstand; eine Antwort, die den Benutzer nennt (`currentUser`), wird für angemeldete Benutzer
  nicht behalten, und eine Antwort mit Fehlern nie. Der Anwendungs-Cache der REST-Schicht behält nie eine Antwort.
- **Fehler verraten nichts.** Ein Fehler des Codes (eine PHP-Exception) wird als `Internal server error` mit `INTERNAL`
  beantwortet; die Einzelheiten gehen ins Fehlerprotokoll. `Debug=enabled` schreibt die Meldung und den Trace in
  `extensions.debug`: nur auf einem Entwicklungs-Siteaccess.
- **Echtzeit ohne Weg an den Rechten vorbei.** Eine Subscription bekommt ein Ereignis nur, wenn ihr Benutzer den
  Inhalt in diesem Moment lesen darf (ein entferntes Objekt: nach den Richtlinien gegen das, was das Ereignis
  festhielt); der anonyme Benutzer darf nur abonnieren, wenn `AnonymousSubscriptions=enabled` ist; offene Streams sind
  je Installation, Benutzer und Adresse begrenzt; ein Stream hält beim Warten keine Datenbankverbindung. Webhooks
  richten nur Administratoren ein (`graphql/administrate`, die Konsole); gesendet werden sie von einem Cronjob-Teil und
  nie aus der Anfrage, die Inhalte geändert hat, signiert mit HMAC-SHA-256 über den Zeitstempel und den Body (ein
  Empfänger lehnt einen Zeitstempel ab, der mehr als fünf Minuten abweicht, so dass sich eine aufgezeichnete Anfrage
  nicht wiederholen lässt), nie weitergeleitet, und ihre Signiergeheimnisse liegen im Geheimnisspeicher, nie in einer
  Einstellungsdatei, einem Protokoll oder dem Zustellprotokoll. Die URL eines Webhooks wählt der Administrator: Richten
  Sie sie nur auf Systeme, die bekommen sollen, was er sendet (`Payload=event` sendet IDs, Klasse, Name und Sprachen;
  `query`, was die gespeicherte Abfrage als `QueryUser` liest).
- **Aus, bis sie eingeschaltet wird**, je Siteaccess: Ein Siteaccess ohne sie antwortet mit `404` und `DISABLED`, und
  sonst ändert sich nichts.

### Browser-Clients: CORS und Schlüssel je Siteaccess

Ein Frontend im Browser auf einem anderen Host (eine Next.js- oder Nuxt-Site, ein Expo-Web-Build, das TypeScript-SDK in
einer Seite) ruft `/api/graphql` über Origin-Grenzen hinweg auf. Drei Einstellungen entscheiden, was es darf, und alle
drei können sich je Siteaccess unterscheiden: Legen Sie sie in `settings/siteaccess/<siteaccess>/<datei>.append.php` ab,
dann antwortet der Siteaccess, den die Anfrage nennt (`X-Siteaccess` oder sein Host), mit seinen eigenen. Ein Preflight (`OPTIONS`) trägt kein
`X-Siteaccess`: Ihn beantwortet der Siteaccess seines Hosts. Geben Sie der API deshalb einen Host je Siteaccess, oder
geben Sie dem Siteaccess des API-Hosts die CORS-Einstellungen aller Frontends, die er bedient.

| Was | Wo | Für ein Browser-Frontend |
|---|---|---|
| Wer aufrufen darf | `rest.ini [CorsSettings]`: `Cors=enabled`, `AllowedOrigins[]` (genaue Origins, nie `*` mit Anmeldedaten) | die Origins des Frontends, je Siteaccess: die Origin der öffentlichen Site im öffentlichen Siteaccess, den Vorschau-Host der Redaktion nur in dem Siteaccess, der Entwürfe ausliefert |
| Was ein Skript lesen darf | `rest.ini [CorsSettings] ExposedHeaders[]` | `X-Exponential-Cache-Tags` (die [Cache-Tags](#geschwindigkeit)), `X-GraphQL-Schema`, `X-GraphQL-Cache`, `X-Request-Id`, `ETag`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset`, `Retry-After`: ohne sie sieht ein Skript keinen dieser Header |
| Was die API anbietet | `graphql.ini [GraphQLSettings]`: `Enabled` und `SiteAccessList[]`, `MutationsEnabled`, `AnonymousMutations`, `Introspection`, `PersistedQueriesOnly`, `RateLimitAnonymous` | ein öffentlicher Siteaccess, der nur liest: `MutationsEnabled=disabled`, `PersistedQueriesOnly=anonymous`; der Redaktions-Siteaccess mit Mutationen |

```ini
<?php /* #?ini charset="utf-8"?
# settings/siteaccess/site/rest.ini.append.php
[CorsSettings]
Cors=enabled
AllowedOrigins[]
AllowedOrigins[]=https://www.example.com
ExposedHeaders[]
ExposedHeaders[]=X-Exponential-Cache-Tags
ExposedHeaders[]=X-GraphQL-Schema
ExposedHeaders[]=X-Request-Id
ExposedHeaders[]=ETag
ExposedHeaders[]=X-RateLimit-Remaining
ExposedHeaders[]=Retry-After
*/ ?>
```

**Schlüssel und ihre Scopes.** Anonymes Lesen braucht keinen Schlüssel: Die Anfrage liest, was die Rolle Anonymous in
diesem Siteaccess erlaubt, unter `RateLimitAnonymous` je Adresse. Das ist der öffentliche Leseweg eines Browsers;
liefern Sie nie einen persönlichen API-Schlüssel in einer Seite aus, dort kann ihn jeder lesen. Ein Schlüssel ist für
Server und Build-Schritte: `graphql:read` für Abfragen (ein Codegenerator, der
[`contentClasses`](#inhaltsklassen-für-codegeneratoren) liest, ein statischer Build), `graphql:write` für
[Mutationen](#mutationen) (mit den Richtlinien des Besitzers bei jeder Änderung) und die REST-Scopes (`read`,
`publish`, `edit`, `remove`) für REST v2. Ein Schlüssel liest in jedem Siteaccess, dessen `graphql.ini` die API
einschaltet, mit den Richtlinien seines Besitzers (die eine Rollenzuweisung nach Teilbaum oder Sektion begrenzen kann),
es sei denn, er ist [auf Siteaccesses beschränkt](../../anleitungen/api-schluessel.md#61-einen-schlüssel-auf-siteaccesses-beschränken).
Der einzige Schlüssel, den eine Seite tragen darf, ist ein **öffentlicher Leseschlüssel** (`exp:graphql:keys --create
--public --scope=graphql:read --key-siteaccess=site`): nur `graphql:read`, nur die Siteaccesses, die er nennt, ein
Besitzer, dessen Rollen nur lesen (kein `content/create`, `edit` oder `remove`), und eine eigene Ratenbegrenzung
(`RateLimitPublicKey`), statt dass sich die Adressen der Besucher `RateLimitAnonymous` teilen; siehe
[API-Schlüssel, öffentliche Leseschlüssel](../../anleitungen/api-schluessel.md#62-öffentliche-leseschlüssel); `exp:graphql:public-key --siteaccess=site --apply` legt einen solchen Besitzer und den Schlüssel in einem Schritt an. Besucher, die sich an einem Frontend anmelden, verwenden OAuth-Token ihres
eigenen Kontos, die ihre eigenen Richtlinien begrenzen. CORS und Scopes werden geprüft, bevor eine Abfrage läuft, und
abgelehnte Anfragen zählen gegen die Ratenbegrenzung.

## Geschwindigkeit

Eine Abfrage fragt eine ganze Seite auf einmal ab, also liest die API den Inhalt einer Seite so, wie eine Seite gelesen
wird: in Gruppen, nicht ein Element nach dem anderen.

- **Gebündeltes Laden** (das DataLoader-Muster). Der Executor führt zuerst alle Felder einer Ebene der Abfrage aus und
  sammelt, was sie brauchen: Die Eigentümer von 50 Artikeln werden mit einer Abfrage gelesen, die Eltern einer Liste mit
  einer, die verknüpften Objekte aller Beziehungsfelder einer Seite mit einer (ihre Hauptorte mit den Objekten, dann
  ihre Felder) und die URL-Aliasse einer Seite mit zwei, wie lang die Seite auch ist. Ein einmal gelesener Wert wird für
  den Rest der Anfrage aus dem Speicher beantwortet. Gemessen am Demo-Inhalt: 50 Artikel mit Bild, Eigentümer und
  Adresse kosten 11 SQL-Anweisungen, einzeln gelesen waren es 249. Ein Test hält das fest
  (`expGraphQLQueryBudgetTest`: höchstens 12 Anweisungen, und eine Seite mit 50 höchstens eine mehr als eine Seite mit
  3); er läuft gegen eine Kopie einer Datenbank, die `GRAPHQL_BUDGET_DB` nennt.
- **Das Schema aus einer Cache-Datei.** Die Inhaltsklassen, aus denen das Schema entsteht, werden einmal aus der
  Datenbank gelesen und in `var/<site>/cache/graphql/catalogue-*.php` gehalten, eine Datei je Siteaccess,
  Filtereinstellungen, Sprachen und Klassenänderung: Das Speichern einer Klasse (der Ablauf `class-identifier-cache`)
  lässt die nächste Anfrage eine neue Datei schreiben. OPcache hält die Datei, also liest eine Anfrage keine Klasse aus
  der Datenbank.
- **Listen mit einer Abfrage.** Eine Liste liest ihre Elemente samt Feldern mit einem Teilbaum-Abruf, und `totalCount`
  kostet nur dann eine Zählabfrage, wenn danach gefragt wird.
- **Layouts in wenigen Abfragen.** Die eine Abfrage einer Zone bringt ihre Blöcke mit den Blöcken in ihren Containern
  (wie der Seiten-Renderer sie aufbaut), und die Einträge aller Blöcke einer Ebene werden zusammen gelesen, nicht Block
  für Block.
- **Abfragen vom Lesereplikat, auch als `POST`.** Mit `[DatabaseSettings] UseSlaveServer=enabled` liest ein `POST` an
  `/api/graphql` wie ein anonymes `GET` vom Replikat, wenn er kein Sitzungs-Cookie und keine Anmeldedaten
  (`Authorization`, `X-Api-Key`, HTTP-Basic-Authentifizierung) mitbringt und sein Dokument nur Abfragen enthält (ein
  JSON- oder `application/graphql`-Body; eine gespeicherte Abfrage über ihren gespeicherten Text). Ein Dokument mit
  einer Mutation oder einer Subscription an beliebiger Stelle, ein Stapel, ein Formular, ein Upload oder ein Body,
  der sich nicht lesen lässt, liest vom Primärserver. Der Rest der Replikat-Regel gilt unverändert
  ([Lesereplikate](../../bc/6.0/postgresql-lesereplikat.md#welche-anweisungen-vom-replikat-lesen)).

**Der Antwort-Cache** (`ResponseCache=enabled`, der Standard) hält die Antworten [gespeicherter
Abfragen](#gespeicherte-abfragen) in `var/cache/graphql/responses/`:

- Ein **anonymes `GET`** einer gespeicherten Abfrage (`/api/graphql?id=articles` oder die `extensions` von Apollo) wird
  ganz am Anfang von `index_rest.php` beantwortet, vor Autoload, Einstellungen, Siteaccess, Sitzung und Datenbank: Sein
  Schlüssel entsteht aus der rohen Anfrage (Schema, Host, Adresse, Query-String, `X-Siteaccess`, `Origin`), und nur das
  entscheidet seine Antwort. Es zählt trotzdem gegen die anonyme Ratenbegrenzung, und eine CORS-Anfrage bekommt die
  `Access-Control-*`-Header, die `rest.ini [CorsSettings]` ihrem Origin gab, als die Antwort entstand.
- Ein **`POST`** einer gespeicherten Abfrage wird dort genauso beantwortet, wenn sein JSON-Body sie nennt
  (`{"id": "articles", "variables": {...}}` oder die `extensions` von Apollo): Der Schlüssel ist die rohe Anfrage mit der
  gespeicherten Abfrage, den Variablen und dem Operationsnamen des Bodys (höchstens 64 KB). Ein Formular,
  `application/graphql`, eine Ad-hoc-Abfrage oder ein Abfragetext, dessen SHA-256 nicht der genannte Hash ist, geht
  weiter an den Kernel.
- Ein **angemeldetes `GET` oder `POST`** (ein OAuth-Token oder ein persönlicher API-Schlüssel) wird dort ebenfalls beantwortet,
  sobald der Kernel seine Anmeldedaten geprüft hat: Der Kernel merkt sich die Rechte der Anmeldedaten (einen Hash des
  Tokens, nie das Token) für `CredentialCacheTtl` Sekunden (60) in `var/cache/graphql/credentials/` und vergisst alle
  auf einmal, wenn ein API-Schlüssel widerrufen oder entfernt wird, sich eine Rolle oder Richtlinie ändert oder die
  Benutzer-Caches aufgeräumt werden. Innerhalb dieser Sekunden liest ein auf anderem Weg widerrufenes Token noch die
  Antworten, die für seine Rechte schon gecacht sind; `CredentialCacheTtl=0` schickt jede angemeldete Anfrage durch den
  Kernel. Die Anfrage zählt gegen die Ratenbegrenzung des Benutzers oder Schlüssels.
- Alles andere (die erste Anfrage neuer Anmeldedaten, ein Formular-`POST`) schlägt der Kernel nach, sobald der
  Benutzer bekannt ist, unter demselben Schlüssel, also findet die frühe Antwort, was der Kernel gespeichert hat. Ein
  Token oder API-Schlüssel meldet die Anfrage nur für sich selbst an: keine Sitzung, kein Cookie und keine Zeile in
  „Ihre Geräte“ je Anfrage.
- Nur die Antwort einer **Abfrage** (query) wird behalten: Eine Mutation oder eine Subscription läuft jedes Mal, mit
  welcher Methode auch immer.
- **Abgelaufen** ist alles, sobald Inhalt veröffentlicht oder die View-Caches geleert werden (jeder Weg von
  `eZContentCacheManager` schreibt einen Zeitstempel in `var/cache/graphql/expired`; eine Antwort von davor ist
  veraltet), wenn sich eine Klasse ändert, wenn gespeicherte Abfragen gespeichert oder entfernt werden, nach
  `ResponseCacheTtl` Sekunden (86400) und mit `./console ezcache --clear-id=graphql`, das in `--clear-tag=content` und
  `--clear-tag=ini` enthalten ist: Leeren Sie nach einer Änderung an `graphql.ini` die INI-Caches, wie nach jeder
  Einstellung.
- **Auf einem Cluster** hält jeder Knoten seine eigenen Antworten, und der oben geschriebene Ablauf erreicht nur den
  Knoten, der veröffentlicht hat. Geben Sie jedem Knoten dasselbe `ResponseCacheSharedDirectory` (ein Verzeichnis auf
  dem gemeinsamen Datenträger, absolut oder relativ zum Wurzelverzeichnis der Installation): Der Ablauf wird auch dort
  geschrieben und neben dem eigenen des Knotens gelesen, sodass eine Veröffentlichung, eine Klassenänderung oder ein
  Leeren des Caches auf einem Knoten die Antworten aller Knoten ablaufen lässt. Die Einstellung wird in
  `var/cache/graphql/shared-expiry` festgehalten, damit die frühe Antwort von `index_rest.php` sie ohne Einstellungen
  verwendet; eine Änderung lässt alle Antworten ablaufen, und ist das Verzeichnis nicht erreichbar, wird keine gehaltene
  Antwort verwendet. Leer (Standard) ist richtig für einen Knoten.
- **Das Layout einer Seite.** Eine Antwort, die das Layout nennt, das die Regeln einer Seite geben (`layout(urlAlias:)`,
  `Location.layout`), wird höchstens `ResponseCacheLayoutRuleTtl` Sekunden (600) gehalten: Eine Regeländerung lässt den
  Cache nicht in jeder Version von explayouts ablaufen. 0 hält sie so lange wie jede andere Antwort.
- **Header.** `X-GraphQL-Cache: HIT`, `MISS` oder `BYPASS` (eine gespeicherte Abfrage, deren Antwort nicht behalten
  wird); jede Antwort hat ein `ETag` (schwach bei Ad-hoc-Antworten, deren Anfrage-Id sich unterscheidet), und eine
  Anfrage mit passendem `If-None-Match` bekommt `304 Not Modified` ohne Body. Eine gecachte anonyme Antwort ist
  `public, max-age=0, must-revalidate` (ein Proxy darf sie halten, muss aber neu fragen), eine angemeldete
  `private, no-cache`. Die Anfrage-Id einer gecachten Antwort steht im Header `X-Request-Id`, nicht im Body, also ist
  der Body für jede Anfrage derselbe.

**Cache-Tags.** Die Antwort einer Abfrage nennt die Purge-Tags dessen, was sie zeigt, im Header
`X-Exponential-Cache-Tags` (`[GraphQLSettings] CacheTags=enabled`, der Standard), mit den Namen, die der HTTP-Cache des
Kernels seinen Seiten gibt:

| Tag | Genannt für |
|---|---|
| `ez-all` | jede Antwort (von jeder Inhaltsänderung geleert, solange `httpcache.ini ContentChangePurges=all` gilt, der Standard) |
| `c<Objekt>`, `ct<Klasse>`, `s<Sektion>` | jeden Inhalt der Antwort, seine Klasse und seine Sektion |
| `l<Knoten>`, `pl<übergeordneter Knoten>`, `p<Knoten>` | den Ort, über den er erreicht wurde, dessen Elternknoten und jeden Knoten seines Pfads (die Teilbaum-Tags) |
| `pl<Knoten>`, und `p<Knoten>` bei `depth` über 1 | eine Liste unterhalb eines Orts (`children`): ein Kind kommt hinzu, wird verschoben oder entfernt |
| `dq` | eine `search` oder die Inhalte eines Tags: Was sie finden, kann sich mit jedem Inhalt ändern |

```http
X-Exponential-Cache-Tags: ez-all c58 ct16 s1 l60 pl2 p2 p60 pl60 c312 l868 pl556 p556 p868
```

Ein Client markiert damit seinen eigenen Cache (`fetch(url, { next: { tags } })` in Next.js, ein Key-Value-Speicher
am Edge) und leert ihn nach den Ereignissen der [Webhooks](#webhooks) und [Subscriptions](#subscriptions): Ein Ereignis
`publish`, `update`, `move`, `hide`, `reveal`, `trash` oder `delete` nennt das Objekt (`c<objectId>`), seine Knoten
(`l<nodeId>`) und deren Eltern (`pl<parentNodeId>`). Eine Antwort mit mehr als 500 Tags nennt nur `ez-all`. Eine
Mutation nennt keine. Nennt `httpcache.ini [HttpCacheSettings] TagHeader` einen Header für einen purgenden Proxy davor
(`xkey`, `Surrogate-Key`, `Cache-Tag`), gehen dieselben Tags auch dorthin, sodass Varnish, Fastly oder Cloudflare
API-Antworten und Seiten gleichermaßen leeren können. Eine gecachte Antwort behält ihre Tags: Die frühe Antwort von
`index_rest.php` sendet sie wie der Kernel. Die Tags nennen interne IDs, wie die Antworten auch; `CacheTags=disabled`
sendet keine.

**Messen Sie es** mit [`exp:graphql:bench`](../../beispiele/befehle/expgraphqlbench.md), gegen jeden Endpunkt:

```bash
./console exp:graphql:bench --url=https://example.com/api/graphql --id=articles --variables='{"limit":50}' \
    --query-file=queries/articles.graphql --requests=200 --runs=3
GRAPHQL_BENCH_TOKEN=<Token oder API-Schlüssel> ./console exp:graphql:bench --url=https://example.com/api/graphql --id=articles
```

Er sendet ein zwischengespeichertes `GET`, ein `304`, ein zwischengespeichertes `POST`, eine zwischengespeicherte
Antwort, die den Kernel startet (ein Formular-`POST`, das die frühe Antwort nicht liest: was die erste Anfrage neuer
Anmeldedaten kostet), und die Abfrage als Ad-hoc-`POST` ohne Zwischenspeicher, und gibt Median, p95 und Maximum jeder
Zeile gegen Entscheidung 18 aus: jede zwischengespeicherte Antwort innerhalb von 33 ms (das Maximum), die Ziele 20 ms,
dann 13 ms, für Median und p95.

Damit gemessen auf dem Code von alpha (PHP-FPM 8.5 mit OPcache hinter nginx, 4 Worker, die Erweiterungen von alpha
aktiv, eine Kopie der Datenbank von alpha mit SQLite; eine Liste von bis zu 50 Artikeln mit Bild, Eigentümer und
Adresse; 3 Läufe zu je 200 Anfragen nacheinander, auf einem geteilten Host mit einer Last von 2,5 bis 4,5):

| Anfrage | Median | p95 | Maximum |
|---|---|---|---|
| gecacht, `GET` | 1,0 ms | 2,0 ms | 5,6 ms |
| `304 Not Modified` | 0,9 ms | 1,5 ms | 3,8 ms |
| gecacht, `POST` | 0,8 ms | 1,3 ms | 4,1 ms |
| gecacht, angemeldet mit einem API-Schlüssel (`GET`, `POST`) | 0,8 bis 1,0 ms | 1,5 bis 2,2 ms | 7,4 bis 16,5 ms |
| gecacht, durch den Kernel (anonym) | 15,0 ms | 19,1 ms | 27,0 ms |
| gecacht, durch den Kernel (ein API-Schlüssel, den der Kernel prüft) | 16,0 ms | 20,4 ms | 28,0 ms in einem ruhigen Lauf |
| nicht gecacht (eine Ad-hoc-Abfrage) | 53,8 ms | 67,2 ms | 103,7 ms |

Jede frühe Antwort liegt bei jeder Anfrage unter 33 ms und im Median und p95 unter 13 ms. Eine Antwort, die den Kernel
starten muss, kostet etwa 15 ms: Der Kernel startet den kompilierten
[Kernel-Service-Container](../../beispiele/ini-einstellungen/kernelservices/README.md) wie der Web-Kernel (ohne ihn
kosten die 90 Erweiterungen von alpha weitere 14 ms), und etwa 6 ms davon braucht SQLite, um für die Verbindung sein
Schema zu öffnen. Auf einem ausgelasteten Host kann eine einzelne Anfrage durch den Kernel noch über 33 ms kommen; die
frühe Antwort hält ein Frontend innerhalb der Grenze, für `GET` und `POST` gleichermaßen.

Nichts davon wird zwischen Anfragen behalten: Die Loader und ihr Speicher gehören zu einer Anfrage, also antwortet ein
dauerhafter Worker ([Velocity](velocity-webserver.md)) nie aus dem Speicher einer anderen Anfrage und hält keine eigene
Datenbankverbindung.

## Fehler

Ein Fehler folgt der GraphQL-Spezifikation, mit `extensions.code` und `extensions.requestId`:

```json
{
    "errors": [
        {
            "message": "node needs exactly one of id, remoteId, path and urlAlias.",
            "locations": [ { "line": 1, "column": 3 } ],
            "path": [ "node" ],
            "extensions": { "code": "BAD_USER_INPUT", "requestId": "029c3f6310f931ef" }
        }
    ],
    "data": { "node": null },
    "extensions": { "requestId": "029c3f6310f931ef", "schemaHash": "50c68965a5da" }
}
```

| `extensions.code` | Bedeutung |
|---|---|
| `PARSE` | die Abfrage ist keine gültige GraphQL-Syntax |
| `VALIDATION` | die Abfrage passt nicht zum Schema (ein unbekanntes Feld, ein fehlendes Fragment, ein falscher Argumenttyp) |
| `BAD_USER_INPUT` | ein Argument ist falsch (zwei von `id`/`urlAlias`, ein Cursor, den diese API nicht ausgab, ein unbekannter Bildalias), oder die Anfrage lässt sich nicht lesen |
| `DEPTH_LIMIT` | tiefer als `MaxDepth` |
| `COMPLEXITY_LIMIT` | komplexer als `MaxComplexity` |
| `INTROSPECTION_DISABLED` | die Anfrage darf das Schema nicht lesen (`Introspection`) |
| `DISABLED` | die API ist in diesem Siteaccess ausgeschaltet (HTTP 404), oder eine Mutation, wo Mutationen aus sind |
| `FORBIDDEN` | eine Mutation, die die Anfrage nicht senden darf (anonym, ein Schlüssel ohne `graphql:write`, eine Sitzung ohne ihr Formular-Token), eine Änderung, die die Richtlinien des Benutzers nicht erlauben, oder ein ungültiges Vorschau-Token |
| `NOT_FOUND` | eine Mutation an Inhalt, der nicht da ist oder den der Benutzer nicht lesen darf (eine Abfrage antwortet auf solchen Inhalt mit `null`) |
| `CONFLICT` | was die Mutation ändert, hat sich bewegt, seit der Aufrufer es gelesen hat (`publishDraft` mit einer `expectedVersion`, die nicht mehr veröffentlicht ist); nichts wurde geändert |
| `INTERNAL` | ein Fehler des Codes, oder die Bibliothek fehlt (HTTP 503) |
| `PERSISTED_QUERY_NOT_FOUND` | keine gespeicherte Abfrage hat diese Id oder diesen Hash (die Meldung ist `PersistedQueryNotFound`, wie Apollo Client sie erwartet) |
| `PERSISTED_QUERY_NOT_SUPPORTED` | gespeicherte Abfragen sind abgeschaltet (`PersistedQueries=disabled`; die Meldung ist `PersistedQueryNotSupported`) |
| `PERSISTED_QUERY_REQUIRED` | eine Ad-hoc-Abfrage, wo nur gespeicherte Abfragen angenommen werden (`PersistedQueriesOnly`) |
| `RATE_LIMITED` | über der Ratenbegrenzung (HTTP 429, mit `Retry-After`) |
| `SUBSCRIPTION_LIMIT` | eine Subscription über `MaxSubscriptions`, `MaxSubscriptionsPerUser` oder `MaxSubscriptionsPerAddress` (HTTP 429) |

Die Codes sind ein stabiler Vertrag: Ein veröffentlichter Code behält Namen und Bedeutung, neue Codes kommen nur hinzu.

**Die Sprache der Meldungen.** Eine Meldung steht in der Sprache, nach der die Anfrage mit `Accept-Language` fragt
(`de-DE,de;q=0.9`: die erste Sprache, nach ihrem `q`, für die es einen Katalog der Administration gibt, nach ihrem
vollen Code oder ihrer Sprache), sonst in der Sprache des Siteaccess (`site.ini [RegionalSettings] Locale`). Die Texte
stehen im Kontext `kernel/graphql` von `share/translations/<sprache>/translation.ts`, in jedem Katalog der
Administration. `extensions.code` ändert sich nie mit der Sprache: Entscheiden Sie nach dem Code, zeigen Sie die
Meldung. Die Meldungen der Validierung der GraphQL-Spezifikation (ein unbekanntes Feld, ein Syntaxfehler) kommen aus
der Bibliothek und bleiben Englisch, weil sie die Abfrage zitieren; `PersistedQueryNotFound` und
`PersistedQueryNotSupported` bleiben, wie sie sind, weil Apollo Client sie liest.

```bash
curl -H 'Accept-Language: de' 'https://example.com/api/graphql?query=%7Bnode%7Bid%7D%7D'
# {"errors":[{"message":"node braucht genau eines von id, remoteId, path und urlAlias.", ... "code":"BAD_USER_INPUT" ...
```

## Der Playground und der Sitzungs-Endpunkt

**Setup > GraphQL** (`graphql/playground`, in der Gruppe der Datentabellen und des Geheimnisspeichers) zeigt, ob die API
im Siteaccess antwortet, die Adresse des Endpunkts, die Bibliothek und ihre Version, den Schema-Hash und die Zahl der
Klassen, und ob Mutationen an sind; dann:

- **Siteaccesses**: ob die API und ihre Mutationen in jedem Siteaccess antworten, mit **Einschalten**, **Ausschalten**,
  **Mutationen an** und **Mutationen aus** (die Änderungen von `exp:graphql:enable` und `exp:graphql:disable`:
  geschrieben in `settings/override` und die `graphql.ini.append.php` des Siteaccess, vorher gesichert, als
  `system.setting.write` aufgezeichnet, der INI-Cache geleert);
- **Grenzen**: Tiefe, Komplexität, Einträge je Liste, die Ratenbegrenzungen, Introspection, nur gespeicherte Abfragen,
  die größte Abfrage und der größte Upload des Siteaccess;
- **Antwort-Cache**: an oder aus, die gehaltenen Antworten und ihre Bytes, wie lange, wann er zuletzt verfiel, und
  **Antwort-Cache leeren**;
- **Gespeicherte Abfragen**: ihre Namen, ihr SHA-256, ihre Größe und ob sie gespeichert oder mitgeliefert sind, mit
  **Entfernen** für eine gespeicherte;
- **Webhooks**: die Endpunkte, ihr Zustand und ihre Zustellungen sowie ein Formular, um einen hinzuzufügen; es bietet
  die Arten des Kernels, die [Arten, die Pakete](#ereignisarten-von-paketen) im Siteaccess registrieren, mit ihrer
  Beschreibung und je Paket einen Namensraum (`newsletter.*`) an; eine genannte Art, die hier nicht registriert ist, ist
  mit ihrer Warnung markiert;
- **API-Schlüssel**: die persönlichen API-Schlüssel mit `graphql:read` oder `graphql:write`, ihr Eigentümer, Zustand und
  letzte Nutzung (Ihre eigenen, oder die aller Benutzer mit `graphql/administrate`), mit Links zur Seite API-Zugang und
  zu allen Schlüsseln;
- einen Playground: eine Abfrage, ihre Variablen (JSON) und **Run** (oder Strg+Enter, Cmd+Enter). Die Abfrage läuft mit
  Ihren Rechten, angemeldet mit der Sitzung der Administration, und die Introspection ist erlaubt, da die Anfrage
  angemeldet ist. `/api/graphql/playground` leitet dorthin weiter.

Die Schaltflächen brauchen die Richtlinie `graphql/administrate`; ohne sie zeigt die Seite dieselben Angaben und ändert
nichts. Sie folgt dem admin4-Design im hellen und dunklen Modus, nur mit den gemeinsamen Komponenten und Tokens.

Der Playground sendet an den **Sitzungs-Endpunkt** `graphql/query`: `POST /graphql/query` (in der Adresse des
Siteaccess, zum Beispiel `/admin/graphql/query`), mit demselben JSON-Body wie `/api/graphql`, dem Sitzungs-Cookie und
dem Formular-Token der Seite im Header `X-CSRF-Token`, wie jeder `POST` einer angemeldeten Sitzung es braucht. Er
antwortet wie `/api/graphql` (`200`, `400`, `404`, `503`); ein `GET` wird mit `400` abgelehnt, sodass eine Abfrage
einer Sitzung nie in einer Adresse landet. Auch eine Seite der Website kann ihn nutzen, für den angemeldeten Benutzer
des Browsers.

| Richtlinie | Erlaubt |
|---|---|
| `graphql/playground` | Setup > GraphQL öffnen |
| `graphql/query` | Abfragen über den Sitzungs-Endpunkt ausführen (der Playground braucht sie ebenfalls) |
| `graphql/administrate` | die Schaltflächen von Setup > GraphQL: die API und ihre Mutationen ein- und ausschalten, den Antwort-Cache leeren, gespeicherte Abfragen entfernen; die GraphQL-Schlüssel aller Benutzer sehen; auch die Webhooks (wie vor `webhook/*`) |
| `webhook/read` | der Abschnitt Webhooks von Setup > GraphQL und die Lesezugriffe des API-Bereichs webhooks |
| `webhook/manage` | Webhooks dort und über die API hinzufügen, ändern, testen und entfernen (schließt `webhook/read` ein) |

Keine der beiden Richtlinien hat Einschränkungen; was eine Abfrage liest, entscheiden wie immer die Richtlinien für
Inhalte. `/api/graphql` braucht keine eigene Richtlinie: Ein Token oder Schlüssel läuft mit den Rechten seines
Benutzers, und ein Schlüssel braucht den Bereich `graphql:read`.

### Kontoformulare

Ein Design, das die Benutzerseiten aus der API zeichnet (das React-Design `react_media`), braucht, was die PHP-Ansichten
dieser Seiten aus der Sitzung lesen: die Passkey-Challenge des Anmeldeformulars, die Rechte des Besuchers, das Konto
des angemeldeten Benutzers und das Formular-Token der Sitzung. Dafür fügt die Schema-Erweiterung des Kernels
`expGraphQLAccountFormsExtension` (seit 6.0.15, in `SchemaExtensionList[]`) die Abfrage `accountForms` hinzu. Sie
antwortet **nur am Sitzungs-Endpunkt**; an `/api/graphql` (Token, API-Schlüssel, öffentlicher Schlüssel, anonym) ist
sie immer `null`.

```graphql
{
  accountForms {
    login { passkeyOptions rememberMe canRegister socialLogin }
    register { attributes { id classAttributeId identifier name dataType classIdentifier } errorMessage
               mailCategories { identifier name description doubleOptIn } requireConfirmEmail socialLogin }
    profile { id login email name formToken formTokenField menu { profile edit password basket adminSiteAccess }
              links { apiKeysCanCreate apiKeysActive twoFactorPresent twoFactorActive twoFactorMethod
                      passkeys sessions security bookmarks drafts orders pendingList notifications shop basketCount } }
  }
}
```

- `login` ist das Anmeldeformular (`user/login`), wie ein Besucher es zuerst sieht. `passkeyOptions` ist der Wert von
  `data-exp-passkey-options`: **bei jeder Abfrage eine neue Challenge**, ausgestellt in die Sitzung der Anfrage (die
  dabei beginnt; die Antwort trägt deshalb ihr `Set-Cookie`). Ein Server, der die Seite zeichnet, gibt dieses Cookie an
  den Browser weiter, der sich dann mit dem Passkey in derselben Sitzung anmeldet. `null`, wenn das Formular keine
  Passkeys anbietet (`[PasskeySettings]`). `rememberMe` folgt `[Session] RememberMeTimeout`, `canRegister` dem Recht
  des Besuchers, `user/register` zu öffnen, `socialLogin` der Ansicht `user2fa/oauth`.
- `register` ist das Registrierungsformular (`user/register`), wie die Ansicht es beim ersten Besuch zeichnet: die
  Attribute des Kontoentwurfs, den die Ansicht in der Sitzung hält (`RegisterUserID`); fehlt er, legt das Feld ihn
  genau wie die Ansicht an. Ein daraus gezeichnetes Formular sendet an `user/register`, und die Ansicht findet ihren
  Entwurf. Die Eingaben heißen nach den Attribut-IDs (`ContentObjectAttribute_ezstring_data_text_<id>`). `null`,
  wenn die Ansicht das Formular nicht zeichnen würde: Der Browser hat noch kein Sitzungs-Cookie (die Ansicht prüft
  zuerst, ob Cookies gehen), oder eine Registrierung wird gerade gesendet.
- `profile` ist die Profilseite (`user/edit`) des **angemeldeten** Benutzers, `null` für eine anonyme Sitzung.
  `formToken` ist der Wert, den ezformtoken in jedes Formular der Seite eines angemeldeten Benutzers schreibt (Feld
  `formTokenField`, `ezxform_token`); `null`, wenn ezformtoken aus ist. `links` sagt, auf welche Kontoseiten das
  Profil verweist, mit denselben Prüfungen wie das Template (Richtlinien, Module, Einstellungen). `menu` enthält die
  Einträge des Benutzermenüs im Seitenkopf (Mein Profil, Profil bearbeiten, Passwort ändern, Warenkorb und
  `adminSiteAccess`: der erste Siteaccess aus `[HeaderUserMenu] AdminSiteAccessList` der menu.ini, in dem sich der
  Benutzer anmelden darf).
- Die Formulare senden weiter an die PHP-Ansichten, die alles prüfen wie bisher. Die Anmeldung mit einem zweiten
  Schritt (Zwei-Faktor) bleibt auf ihrer PHP-Seite.
- Der Sitzungs-Endpunkt antwortet mit `Cache-Control: private, no-store`, und ein Server, der diese Seiten zeichnet,
  darf sie ebenfalls nicht aufbewahren: Challenge, Token und E-Mail-Adresse gehören zu einer Sitzung.
- Anonyme Besucher erreichen den Sitzungs-Endpunkt nur mit der Richtlinie `graphql/query` für die Rolle Anonymous in
  diesem Siteaccess (eine Einschränkung nach Siteaccess hält sie auf den Siteaccess, der sie braucht).

## Schema-Erweiterungen

Eine Erweiterung ergänzt das Schema mit einer Klasse, die `expGraphQLSchemaExtension` implementiert und in
`[GraphQLSettings] SchemaExtensionList[]` ihrer `settings/graphql.ini.append.php` steht. Sie wird nur dort gefragt, wo
ihr `isAvailable()` sagt, dass sie antworten kann (ihre Erweiterung aktiv, ihre Klassen vorhanden), und sie kann
hinzufügen:

- **Abfragen der Wurzel** (`queryFields()`), neben `node`, `content` und `children` (ein Name, den der Kernel nutzt,
  bleibt);
- **Felder von `Location`** (`locationFields()`; der Wert ist ein `expGraphQLLocation`);
- **den Typ ihrer Datentypen** (`datatypes()` und `fieldMapping()`): Ein Feld eines solchen Attributs bekommt den Typ
  der Erweiterung statt eines `String`;
- **Mutationen** (seit 6.0.15): Eine Klasse, die zusätzlich `expGraphQLMutationExtension` implementiert, ergänzt
  `Mutation` um `mutationFields()`, nach denen des Kernels (ein Name, den der Kernel nutzt, bleibt). Ihr Resolver wendet
  zuerst die Regeln jeder Mutation an: Er ruft `expGraphQLMutations::refusal( $ctx )` auf und wirft einen
  `expGraphQLError` mit dessen Antwort (Mutationen ausgeschaltet, ein GET, ein anonymer Benutzer, ein API-Schlüssel ohne
  `graphql:write`, eine Sitzung ohne ihr CSRF-Token). `expwtWrite` der Website-Seitenleiste ist eine davon
  ([die Website-Seitenleiste](website-seitenleiste.md));
- **Ereignisarten** (seit 6.0.15): Eine Klasse, die zusätzlich `expGraphQLEventExtension` implementiert, gibt Arten
  ihres Pakets für das Ereignisjournal an (`eventKinds()`); siehe [Ereignisarten von Paketen](#ereignisarten-von-paketen).
  Die Arten und die Namen ihrer Felder gehen in den Schema-Hash ein;
- **Mutationen für anonyme Aufrufer** (seit 6.0.15): Eine Erweiterung, deren Mutationen ein Besucher ohne Anmeldung
  senden können muss (anmelden, bestätigen, abmelden), nennt sie in der optionalen Methode `anonymousMutationFields()`
  (ein Array von Feldnamen; nicht Teil des Interfaces, eine Erweiterung ohne sie bleibt unverändert). Der Endpunkt
  lehnt eine anonyme Mutation ab, bevor ein Resolver läuft, außer mit `AnonymousMutations=enabled`; mit dieser Methode
  besteht eine anonyme Operation diese eine Regel, wenn **jedes** Wurzelfeld dort von der Erweiterung genannt ist, die
  es hinzufügt. `__typename` darf dabei sein; ein Fragment-Spread oder ein Inline-Fragment an der Wurzel, eine Mutation
  des Kernels (`createContent` ...) oder ein Feld einer anderen Erweiterung ist nie offen, die Inhaltsmutationen bleiben
  also bei `AnonymousMutations=disabled` geschlossen. Alle anderen Regeln bleiben: ausgeschaltet, `GET`, ein Schlüssel
  ohne `graphql:write`, eine Sitzung ohne ihr Formular-Token, und eine Ablehnung wird wie bisher im Audit
  aufgezeichnet. Ein solcher Resolver kann `expGraphQLMutations::refusal( $ctx )` nicht aufrufen (es lehnt den anonymen
  Benutzer ab): Er prüft die anderen Regeln selbst und ergänzt seine eigene Richtlinienprüfung und Ratenbegrenzung.
  cjw_newsletter ist die erste: ihr `anonymousMutationFields()` gibt
  `array( 'newsletterSubscribe', 'newsletterConfirm', 'newsletterUnsubscribe' )` zurück.

```php
class myColorGraphQLExtension implements expGraphQLSchemaExtension
{
    public function isAvailable() { return class_exists( 'myColorType' ); }
    public function name() { return 'mycolor/1'; }
    public function datatypes() { return array( 'mycolor' ); }
    public function queryFields( expGraphQLTypes $types ) { return array(); }
    public function locationFields( expGraphQLTypes $types ) { return array(); }
    public function fieldMapping( array $attribute, expGraphQLTypes $types )
    {
        $type = $types->register( 'MyColor', function () {
            return new GraphQL\Type\Definition\ObjectType( array( 'name' => 'MyColor', 'fields' => array(
                'hex' => array( 'type' => GraphQL\Type\Definition\Type::string(), 'resolve' => function ( $c ) { return $c['hex']; } ) ) ) );
        } );
        return array( $type, function ( eZContentObjectAttribute $field, expGraphQLContext $ctx ) {
            return $field->hasContent() ? array( 'hex' => (string)$field->attribute( 'data_text' ) ) : null;
        } );
    }
}
```

Ein Typ entsteht einmal je Schema mit `$types->register( name, factory )`. Ein Resolver liest mit den Rechten des
Benutzers, wie die des Kernels, und fragt einen Batch-Loader, wenn eine Ebene einer Liste viele Werte braucht:
`$ctx->loader( 'mycolor', false, function ( array $keys ) { ... } )->load( $key )`. Der `name()` der Erweiterung gehört
zum Schema-Hash, also sehen Clients, dass sich das Schema ändert. `exp:graphql:status` und
`exp:graphql:schema --format=summary` listen die Erweiterungen, die antworten.

## Konsolenbefehle

| Befehl | Tut |
|---|---|
| [`exp:graphql:status`](../../beispiele/befehle/expgraphqlstatus.md) | ein- oder ausgeschaltet, Endpunkt, Bibliothek und Version, Grenzen, Introspection, Benennung, Schema-Hash, Klassen, die Datentypen ohne Abbildung, die [Ereignisarten von Paketen](#ereignisarten-von-paketen) mit ihrer Erweiterung und die abgelehnten Angaben mit dem Grund; `--format=text\|json` |
| [`exp:graphql:schema`](../../beispiele/befehle/expgraphqlschema.md) | das Schema: `--format=sdl` (die Schemasprache, für Code-Generatoren und Editoren), `json` (das Ergebnis der Introspection), `summary` (Klassen, Typen, Felder, Datentypen, abgebildet oder nicht); `--output=<datei>` |
| [`exp:graphql:query`](../../beispiele/befehle/expgraphqlquery.md) | führt eine Abfrage aus, angegeben als Argument, als `.graphql`- oder `.gql`-Datei oder `-` für die Standardeingabe, oder eine gespeicherte Abfrage mit `--id=<Name oder sha256>`; `--variables`, `--operation`, `--as=<login>`, `--format=json\|table` |
| [`exp:graphql:persist`](../../beispiele/befehle/expgraphqlpersist.md) | speichert `.graphql`-Dateien als [gespeicherte Abfragen](#gespeicherte-abfragen), nachdem sie gegen das Schema geprüft wurden (`--apply`; `--name=`), `--list` (`--format=text\|json`), `--remove=<Name oder sha256> --apply` |
| [`exp:graphql:enable`](../../beispiele/befehle/expgraphqlenable.md) | schaltet die API mit einem Befehl ein, ihre Mutationen mit ihr: `--siteaccess=`, `--mutations` (wieder ein nach `disable --mutations`; ein Schlüssel erhält `graphql:write`), `--origin=` (CORS), `--key-for=<login>` mit `--key-name=`, `--scope=`, `--days=`; prüft das Schema, gibt den Endpunkt und eine `curl`-Zeile aus; ein Probelauf (ein Diff) ohne `--apply` |
| [`exp:graphql:disable`](../../beispiele/befehle/expgraphqldisable.md) | schaltet sie aus, überall oder für `--siteaccess=`; `--mutations` schaltet nur die Mutationen aus (eine API, die nur liest); ein Probelauf ohne `--apply` |
| [`exp:graphql:starter`](../../beispiele/befehle/expgraphqlstarter.md) | erzeugt ein Starter-Frontend in ein neues Verzeichnis (`--kit=html\|next\|nuxt\|astro\|expo`, `--to=`, `--endpoint=`, `--list`): die Dateien des Kits und aus dem Schema erzeugte Abfragen (das Menü, eine Seite nach URL-Alias, jedes Feld jeder Klasse), jede vorher gegen das Schema geprüft; siehe [Schritt für Schritt](../../anleitungen/graphql-schritt-fuer-schritt.md); ein Probelauf ohne `--apply` |
| [`exp:graphql:keys`](../../beispiele/befehle/expgraphqlkeys.md) | die persönlichen API-Schlüssel mit einem GraphQL-Bereich: die Liste (`--format=text\|json`), `--create --for=<login>` (`--name`, `--scope`, `--days`; das Token wird einmal gezeigt), `--revoke=<Präfix oder ID>`; ein Probelauf ohne `--apply` |
| [`exp:graphql:public-key`](../../beispiele/befehle/expgraphqlpublickey.md) | ein [öffentlicher Leseschlüssel](../../anleitungen/api-schluessel.md#63-ein-öffentlicher-schlüssel-und-sein-besitzer-mit-einem-befehl) und sein Besitzer mit einem Befehl: `--siteaccess=` (erforderlich) legt einmal die Rolle *GraphQL public reader* (`content/read`, wie der anonyme Benutzer liest, `apikey/create` mit Scope `graphql:read`), die verborgene Gruppe *GraphQL public readers* und den Benutzer `graphql-public` an, der sich nicht anmelden kann, dann den Schlüssel (`--name`, `--days`; das Token wird einmal gezeigt; ohne `--new` kein zweiter für dieselben Siteaccesses); `--list`, `--revoke=<Präfix>`; ein Probelauf ohne `--apply` |
| [`exp:graphql:bench`](../../beispiele/befehle/expgraphqlbench.md) | misst die Geschwindigkeit eines Endpunkts an Entscheidung 18 ([Geschwindigkeit](#geschwindigkeit)): zwischengespeichertes `GET`, `304`, zwischengespeichertes `POST`, eine zwischengespeicherte Antwort über den Kernel, ohne Zwischenspeicher (`--query-file`); Median, p95 und Maximum je Zeile, PASS oder FAIL gegen die harte Grenze von 33 ms; `--format=text\|json` |
| [`exp:graphql:webhooks`](../../beispiele/befehle/expgraphqlwebhooks.md) | die [Webhooks](#webhooks): die Liste (`--format=text\|json`), `--add=<name> --url=` (`--events`, `--siteaccess`, `--classes`, `--subtree`, `--payload=event\|query`, `--query`, `--as`, `--secret-name`; ein neues Signiergeheimnis wird einmal gezeigt), `--remove=<name>`, `--test=<name>` (sofort gesendet), `--deliver` (die Arbeit des Cronjob-Teils, sofort), `--log` (`--limit`); ein Probelauf ohne `--apply` |

```bash
./console exp:graphql:status --format=json
./console exp:graphql:schema --siteaccess=site --output=schema.graphql
./console exp:graphql:schema --format=summary
./console exp:graphql:query '{ node(id: 2) { name children { totalCount } } }'
./console exp:graphql:query queries/menu.graphql --variables='{"depth": 2}' --as=admin
./console exp:graphql:query '{ siteaccess { name schemaHash } translations { code name } }' --format=table
```

`--format=table` gibt eine Zeile je Wert aus, seinen Pfad und den Wert, getrennt durch einen Tabulator:

```text
data.siteaccess.name	site
data.siteaccess.schemaHash	50c68965a5da
data.translations.0.code	eng-US
data.translations.0.name	English (American)
data.translations.1.code	ger-DE
data.translations.1.name	German
```

`exp:graphql:schema` und `exp:graphql:query` arbeiten, ob die API eingeschaltet ist oder nicht (ein Schema für die
Entwicklung, eine Abfrage in einer Prüfung beim Deploy), und die Konsole darf das Schema immer lesen. Eine Abfrage
läuft als anonymer Benutzer, außer `--as` nennt ein Login.

| Exit-Code | `status` | `schema` | `query` |
|---|---|---|---|
| 0 | die Bibliothek ist verfügbar | ausgegeben oder geschrieben | eine Antwort ohne Fehler |
| 1 | | die Datei ließ sich nicht schreiben | eine Antwort mit Fehlern |
| 2 | falsche Optionen | falsche Optionen | falsche Optionen: keine Abfrage, Variablen kein JSON, ein unbekannter Benutzer |
| 3 | die Bibliothek fehlt | die Bibliothek fehlt | die Bibliothek fehlt |

`exp:graphql:enable` antwortet 0, wenn erledigt oder gezeigt, 1, wenn eine Datei nicht geschrieben oder der Schlüssel
nicht erzeugt werden konnte, 2 bei falschen Optionen (ein unbekannter Siteaccess oder Benutzer, ein Origin, der keiner
ist, ein Bereich, den der Benutzer nicht haben darf), 3, wenn die Bibliothek fehlt; `exp:graphql:disable`,
`exp:graphql:keys`, `exp:graphql:public-key` und `exp:graphql:webhooks` antworten 0, 1 und 2 ebenso (`exp:graphql:webhooks` 1 auch, wenn ein
Test nicht mit 2xx beantwortet wird oder eine Zustellung scheitert). Die Einstellungsbefehle schreiben über den INI-Editor des Kernels, wie
`exp:ini`: Zeile für Zeile, vorher eine Sicherung in `var/backup/ini/`, im Audit aufgezeichnet, abgelehnt, wo die
Konfiguration verwaltet wird.

```bash
./console exp:graphql:enable --siteaccess=site --mutations --key-for=editor --apply
./console exp:graphql:disable --siteaccess=site --mutations --apply
./console exp:graphql:keys --create --for=frontend --name='Shop-Frontend' --days=90 --apply
./console exp:graphql:keys --revoke=expk_qkjdsz3uznp8 --apply
```

Die maschinenlesbare Ausgabe ist versioniert: `exp-graphql-status/1` (`status --format=json`),
`exp-graphql-schema-summary/1` (`schema --format=summary`), `exp-graphql-keys/1` (`keys --format=json`) und
`exp-graphql-webhook/1` (`webhooks --format=json` und `extensions.schema` jedes Webhook-Bodys) nennen sich in ihrem
Feld `schema`. `exp:graphql:status` sagt auch, ob die Mutationen an sind (`mutations`).

**Ein stabiler Vertrag.** Wie die [Befehle `exp:template:*`](../../anleitungen/template-syntaxpruefung.md#kompatibilitätsversprechen)
sind die Befehle `exp:graphql:*` eine öffentliche Schnittstelle, die Jahrzehnte halten soll: Befehlsnamen und Aliase,
Optionsnamen, Exit-Codes, Formate und die Felder der maschinenlesbaren Ausgabe werden nie entfernt, umbenannt oder in
ihrer Bedeutung geändert; neue kommen nur hinzu. Dasselbe gilt für die Fehlercodes der API, die Namen der eigenen Typen
des Schemas (`Content`, `Location`, `ContentConnection`, `Image` ...) und die Felder des Interfaces `Content`. Ein Test
im Kernel (`expGraphQLCommandContractTest`) hält das fest.

## Die Bibliothek

Die API läuft auf [webonyx/graphql-php](https://github.com/webonyx/graphql-php) 15, ab 15.32.3 (die Releases, die kein
Sicherheitshinweis betrifft). Die Bibliothek ist **optional**: Die `composer.json` des Kernels führt sie unter `suggest`
und `require-dev`, nicht unter `require`. Exponential installiert sich und läuft ohne sie; nur die GraphQL-API ist dann
nicht verfügbar.

**Warum sie keine Voraussetzung ist.** Den Kernel installieren auch Plattformen, die für ihr eigenes GraphQL-Bundle eine
eigene GraphQL-Bibliothek mitbringen, in einer Version, mit der die API des Kernels nicht arbeiten kann und die sich nicht
neben `webonyx/graphql-php` 15 installieren lässt. Eine feste Voraussetzung ließ diese Installationen scheitern (vom
30. Oktober 2026, bis sie am 31. Oktober 2026 herausgenommen wurde):

| Installation | GraphQL-Bibliothek, die sie installiert | Die GraphQL-API des Kernels |
|---|---|---|
| Der Kernel allein (`composer create-project`, oder ein Checkout und `composer install`), PHP 7.4 bis 8.6 | `webonyx/graphql-php` 15 (über `require-dev`) | verfügbar |
| Der Kernel, installiert mit `--no-dev` | `webonyx/graphql-php` 15 über `se7enxweb/exponential-php-floor` 1.0.10, 1.1.18, 1.2.18, 1.3.19 oder neuer (seit 16. Dezember 2026); keine mit einem älteren Floor-Release | verfügbar; mit einem älteren Floor-Release nicht verfügbar, bis `composer update se7enxweb/exponential-php-floor` oder `composer require webonyx/graphql-php:^15.32.3` |
| Exponential Platform Legacy 4.6.x ab PHP 8.0, Platform Legacy 5.x | `webonyx/graphql-php` 15 (die der Plattform) | verfügbar |
| Exponential Platform Legacy 4.6.x auf PHP 7.4 | `se7enxweb/graphql-php` 14.11 (die der Plattform) | nicht verfügbar: eine andere Hauptversion |
| Exponential Platform Legacy 3.x | `ibexa/graphql-php` 0.13 (die der Plattform) | nicht verfügbar: eine andere Hauptversion |

**Über das Floor-Metapaket (seit 16. Dezember 2026).** Der Kernel selbst verlangt die Bibliothek weiterhin nicht, aber
das Metapaket `se7enxweb/exponential-php-floor`, das der Kernel verlangt, tut es auf jeder PHP-Linie ab 1.0.10 (PHP
7.4), 1.1.18 (PHP 8.0), 1.2.18 (PHP 8.1 bis 8.3) und 1.3.19 (PHP 8.4 und neuer): Es verlangt das Metapaket
`se7enxweb/exponential-graphql` 1.0, das `webonyx/graphql-php` `^15.32.3` verlangt. Eine Produktionsinstallation
(`composer install --no-dev`) des Kernels hat die Bibliothek deshalb. Distributionen mit einer eigenen
GraphQL-Bibliothek (Platform Legacy, Nexus) ersetzen `se7enxweb/exponential-graphql` in ihrer Wurzel-`composer.json`
(`replace`), sodass sich das Floor-Metapaket dort wie bisher installiert. Ältere Floor-Releases installierten die
Bibliothek aus dem oben genannten Grund auf keiner PHP-Linie (geprüft mit Composer 2.10.3 und eingeschalteter Sperre
bei Sicherheitshinweisen am 31. Oktober 2026).

**Ohne die Bibliothek, oder mit einer anderen Hauptversion,** ist sonst nichts betroffen: Die Endpunkte antworten mit
`503` und einem GraphQL-Fehler (`extensions.code` `INTERNAL`), Setup > GraphQL sagt, dass die Bibliothek nicht
installiert ist, und `exp:graphql:status` nennt den Grund und endet mit 3:

```text
library        not installed (webonyx/graphql-php 15 is not installed: composer require webonyx/graphql-php:^15.32.3, or set [GraphQLSettings] LibraryPath in graphql.ini)
...
FAIL GraphQL API unavailable: the library is missing
```

Mit Version 0.13 oder 14 einer Plattform lautet die Zeile `incompatible (the GraphQL\ classes loaded are not
webonyx/graphql-php 15 but ibexa/graphql-php 0.13.9 ...)`. Eine solche Installation kann Version 15 nicht zusätzlich
laden (beide verwenden den Namensraum `GraphQL\`); ihre GraphQL-API ist die der Plattform.

Eine Installation ohne die Bibliothek bekommt sie über ihre Composer-Einrichtung:

```bash
composer require webonyx/graphql-php:^15.32.3
```

Eine Installation, die die Bibliotheken des Kernels nicht mit Composer installiert, gibt der Bibliothek ein eigenes
Verzeichnis:

```bash
mkdir -p var/lib/graphql-vendor
cd var/lib/graphql-vendor && composer require webonyx/graphql-php:^15.32.3
```

```ini
[GraphQLSettings]
LibraryPath=var/lib/graphql-vendor
```

`LibraryPath` ist ein Verzeichnis mit `vendor/autoload.php` (ein Composer-Verzeichnis, das die Bibliothek verlangt) oder
das Paket selbst (das Verzeichnis mit `src/GraphQL.php`), relativ zum Wurzelverzeichnis der Installation oder absolut.
Die Umgebungsvariable `GRAPHQL_LIBRARY_PATH` wird genauso gelesen, wenn `LibraryPath` leer ist; beide werden nur
gelesen, wenn der eigene Composer-Autoload der Installation keine `GraphQL\`-Klassen hat.

Die API behält zwischen Anfragen keinen Zustand (nur die Tatsache, dass die Bibliothek geladen ist), daher läuft sie
unverändert in den dauerhaften Workern von [Velocity](velocity-webserver.md), die die Einstellungen jeder Anfrage neu
lesen.

## Einstellungen

`settings/graphql.ini`, jede Einstellung mit ihrem Standard: [[GraphQLSettings]](../../beispiele/ini-einstellungen/graphql/GraphQLSettings.md)
(`Enabled`, `SiteAccessList[]`, `LibraryPath`, `NamingStyle`, `ClassList[]`, `ExcludedClassList[]`,
`HiddenFieldList[]`, `HiddenDatatypeList[]`, `AnonymousHiddenDatatypeList[]`, `AnonymousAllowedFieldList[]`, `Introspection`, `MaxDepth`, `MaxComplexity`, `MaxListLimit`,
`DefaultListLimit`, `PersistedQueries`, `AutomaticPersistedQueries`, `MaxPersistedQueries`, `PersistedQueriesOnly`,
`PersistedQueryDirectoryList[]`, `MaxQueryLength`, `ResponseCache`, `ResponseCacheTtl`, `ResponseCacheSharedDirectory`, `ResponseCacheLayoutRuleTtl`, `CredentialCacheTtl`, `CacheTags`, `RateLimit`,
`RateLimitAnonymous`, `RateLimitWindow`, `RateLimitPublicKey`, `SchemaExtensionList[]`, `ImageAliasList[]`, `MutationsEnabled`,
`AnonymousMutations`, `DraftEditing`, `LayoutEditor`, `MaxUploadSize`, `UploadCheckList[]`, `FileDatatypeList[]`, `UploadFromUrlHostList[]`,
`PreviewTokenTtl`, `MaxPreviewTokenTtl`, `Subscriptions`, `AnonymousSubscriptions`, `MaxSubscriptions`,
`MaxSubscriptionsPerUser`, `MaxSubscriptionsPerAddress`, `SubscriptionHeartbeat`, `SubscriptionMaxDuration`,
`SubscriptionIdleTimeout`, `SubscriptionPollInterval`, `Debug`), [[GraphQLNaming]](../../beispiele/ini-einstellungen/graphql/GraphQLNaming.md)
(`TypeNames[]`, `FieldNames[]`), [[GraphQLEvents]](../../beispiele/ini-einstellungen/graphql/GraphQLEvents.md)
(`JournalMaxBytes`, `JournalKeep`) und [[GraphQLWebhooks]](../../beispiele/ini-einstellungen/graphql/GraphQLWebhooks.md)
(`EndpointList[]`, `Timeout`, `MaxAttempts`, `RetryBackoff`, `MaxBackoff`, `BatchSize`, `LogMaxBytes`; jeder Endpunkt
ein Block `[GraphQLWebhook_<name>]`). Ändern Sie nie die ausgelieferte Datei: Änderungen gehören in
`settings/override/graphql.ini.append.php` oder in die `graphql.ini.append.php` eines Siteaccess. Der Cronjob-Teil
`graphqlwebhooks` steht in `cronjob.ini` (`[CronjobPart-frequent]` und `[CronjobPart-graphqlwebhooks]`); der WebSocket
von Velocity ist `velocity.ini [ServerSettings] GraphQLWebSocketPaths[]` mit seinen Einstellungen `GraphQLWebSocket*`.

In `settings/rest.ini`: `[ApiProvider] ProviderClass[graphql]=expGraphQLRestProvider` (die Route `/api/graphql`; die
Adresse eines Providers funktioniert jetzt auch ohne Schrägstrich danach), `[ApiKeySettings] Scopes[graphql:read]`, `Scopes[graphql:write]` und
`RouteScopes[expGraphQLRestController_query]` und `RouteScopes[expGraphQLRestController_subscribe]`,
`[RouteSettings] OptionalAuthentication[]` und `[expGraphQLRestController_CacheSettings]`. Das Modul `graphql` steht in `module.ini [ModuleSettings] ModuleList[]`,
seine Ansichten und Richtlinien stehen unter [Modulansichten](../../beispiele/modulansichten/graphql/README.md) und
[Richtlinien](../../beispiele/richtlinien/graphql.md), und Setup > GraphQL ist `menu.ini [Leftmenu_setup] Links[graphql]`.

## Was als Nächstes kommt

Die API liest Inhalte (Abfragen, gespeicherte Abfragen mit ihrem Antwort-Cache, Suche, Tags, Layouts und die
Datentypen des Kernels und seiner Erweiterungen), ändert sie mit Mutationen und sagt anderen mit Webhooks und
Subscriptions, was sich ändert. Spätere Phasen sollen hinzufügen, noch ohne Termine:

- **Dynamische Sammlungen**: die Einträge der Abfrage eines Blocks, so wie die Seite sie rendert.

Das ist noch nicht Teil von 6.0.15. Die veröffentlichten Namen bleiben, wie sie sind; die späteren Phasen fügen nur
hinzu.

## Verwandte Seiten

- [Headless Exponential: Beginnen Sie hier](../../headless/README.md): der Überblick, die vollständige API-Referenz,
  jeder Datentyp, Authentifizierung, Purge-Tags, Ereignisse und Webhooks, CORS und der Request Shield, der Betrieb,
  die Kompatibilitätsregeln, ein Leitfaden für Maintainer und 30 Rezepte
- [Ein Frontend auf der GraphQL-API, Schritt für Schritt](../../anleitungen/graphql-schritt-fuer-schritt.md): von
  ausgeschaltet bis zum laufenden Starter-Projekt
- [GraphQL-Rezepte](../../anleitungen/graphql-rezepte.md): ein Blog, eine mobile App, ein statischer Build, ein KI-Agent
- [API-Schlüssel](../../anleitungen/api-schluessel.md): persönliche Schlüssel, ihre Bereiche und wie die REST-Schicht sie auflöst
- [REST-API v1 und v2](../../anleitungen/rest-api-v1-und-v2.md): die REST-Schnittstelle und ihre OAuth-Token
- [Entfernte Dienste: die ganze Administration als HTTP-API (expservices)](entfernte-dienste-expservices.md)
- [Rollen und Richtlinien](../../anleitungen/rollen-und-richtlinien.md)
- [Das Änderungsprotokoll von 6.0.15](../../../changelogs/6.0/6.0.15.md)
