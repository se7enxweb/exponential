# Referenz der GraphQL-API

**Was das ist.** Die vollständige Referenz der GraphQL-API des Exponential-Kernels: die Endpunkte, die Formate von
Anfrage und Antwort, jede Abfrage der Wurzel, jede Mutation und jede Subscription mit ihren Argumenten, die Typen, die
Paginierung, das Filtern, das Sortieren, die Sprachen, die gespeicherten Abfragen und jeder Fehlercode. Die
GraphQL-Gestalt jedes Datentyps steht auf einer eigenen Seite, [Datentypen in GraphQL](datentypen.md).

**Wann Sie sie brauchen.** Immer, wenn Sie eine Abfrage oder eine Mutation schreiben, einen Fehler behandeln oder genau
wissen müssen, was ein Argument bewirkt.

**Kurzes Beispiel** (curl, schlichtes `fetch`, das SDK):

```bash
EXP=https://www.example.com
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' \
  -d '{"query":"query Page($alias: String!) { node(urlAlias: $alias) { name url } }","variables":{"alias":"recipes"}}'
```

```js
const res = await fetch('https://www.example.com/api/graphql', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    query: 'query Page($alias: String!) { node(urlAlias: $alias) { name url } }',
    variables: { alias: 'recipes' },
  }),
});
const { data, errors } = await res.json();
```

```ts
import { createClient, gql } from '@exponentialcms/client';

const client = createClient({ url: 'https://www.example.com' });
const Page = gql<{ node: { name: string; url: string | null } | null }, { alias: string }>`
  query Page($alias: String!) { node(urlAlias: $alias) { name url } }
`;
const { node } = await client.request(Page, { alias: 'recipes' });
```

Jedes Beispiel auf dieser Seite läuft gegen jede Installation, in der die API eingeschaltet ist; klassenspezifische
Felder verwenden die Klassen der Media-Site (`ng_article`, `ng_recipe` ...): Setzen Sie dort Ihre eigenen
Klassenbezeichner ein.

## Inhalt

1. [Endpunkte und HTTP](#endpunkte-und-http)
2. [Die Antwort](#die-antwort)
3. [Ihre erste Abfrage, auf drei Wegen](#ihre-erste-abfrage-auf-drei-wegen)
4. [Variablen, Operationsnamen, Aliase und Fragmente](#variablen-operationsnamen-aliase-und-fragmente)
5. [Abfragen der Wurzel](#abfragen-der-wurzel)
6. [Das Interface Content und die Klassentypen](#das-interface-content-und-die-klassentypen)
7. [Der Typ Location](#der-typ-location)
8. [Listen und Paginierung](#listen-und-paginierung)
9. [Filtern und Sortieren](#filtern-und-sortieren)
10. [Suche](#suche)
11. [Sprachen und Übersetzungen](#sprachen-und-übersetzungen)
12. [Bilder und Rich Text](#bilder-und-rich-text)
13. [Tags, Layouts, Migrationen und die Website-Seitenleiste](#tags-layouts-migrationen-und-die-website-seitenleiste)
14. [Mutationen](#mutationen)
15. [Uploads](#uploads)
16. [Entwürfe und Vorschau-Token](#entwürfe-und-vorschau-token)
17. [Subscriptions](#subscriptions)
18. [Gespeicherte Abfragen](#gespeicherte-abfragen)
19. [Introspektion, der Schema-Hash und Codegenerierung](#introspektion-der-schema-hash-und-codegenerierung)
20. [Fehler](#fehler)
21. [Grenzen](#grenzen)
22. [Das vollständige Kernschema](#das-vollständige-kernschema)

## Endpunkte und HTTP

| Endpunkt | Methode | Verwendung |
|---|---|---|
| `/api/graphql` | `POST`, `GET` | Abfragen und Mutationen (Mutationen: nur `POST`) |
| `/api/graphql/subscribe` | `POST`, `GET` | Subscriptions als Server-Sent Events (graphql-sse); WebSocket über Velocity |
| `/api/graphql/schema.graphql` | `GET` | die SDL des Siteaccess, mit `ETag` und `X-GraphQL-Schema` (ihrem Hash); lesbar, wie `rest.ini [ContentApiSettings] SchemaAccess` es sagt (standardmäßig wie die Introspection: jede Anfrage, jede sieht die Klassen, die sie lesen darf) |
| `/api/graphql/playground` | `GET` | leitet zum Playground der Administration weiter (`/graphql/playground`) |
| `/graphql/query` | `POST` | der Sitzungs-Endpunkt: die angemeldete Browsersitzung der Administration (Richtlinie `graphql/query`; Mutationen brauchen den Header `X-CSRF-Token`) |

Der Endpunkt besteht in jedem Siteaccess, in dem die API eingeschaltet ist. Ein Siteaccess wird gewählt wie bei jeder
anderen REST-Anfrage: durch den Host oder das Pfadpräfix der Anfrage, oder durch den Header `X-Siteaccess: <name>`,
wenn dieser Siteaccess existiert (ein unbekannter Name wird ignoriert, und der Host entscheidet).

**Der Body einer Anfrage** kann sein:

| `Content-Type` | Body |
|---|---|
| `application/json` (oder kein Typ und ein Body, der mit `{` beginnt) | `{"query": "...", "variables": {...}, "operationName": "...", "extensions": {...}}` |
| `application/graphql` | nur der Abfragetext |
| `multipart/form-data` mit einem Feld `operations` | der [GraphQL-Multipart-Request](#uploads) (Dateien) |
| `application/x-www-form-urlencoded` | die Felder `query`, `variables` (JSON-Text), `operationName`, `id` |

**Ein `GET`** sendet dieselben Felder im Query-String: `query`, `variables` (JSON-Text), `operationName` und `id`
für eine gespeicherte Abfrage. `extensions` (JSON-Text) trägt Apollos `persistedQuery.sha256Hash`. Eine Mutation per
`GET` wird abgelehnt.

**Anfrage-Header**, die die API liest:

| Header | Bedeutung |
|---|---|
| `Authorization: Bearer <token>` | ein persönlicher API-Schlüssel (`expk_...`) oder ein OAuth-Token; keiner: der anonyme Benutzer. Siehe [Authentifizierung](authentifizierung.md). |
| `X-Siteaccess` | der Siteaccess, in dem geantwortet wird |
| `Accept-Language` | die Sprache der Fehlermeldungen (`de-DE,de;q=0.9`), nie die der Inhalte |
| `If-None-Match` | das `ETag` einer Antwort, die Sie haben: `304`, wenn sie noch aktuell ist |
| `X-CSRF-Token` | das Formular-Token einer Sitzung (Sitzungs-Endpunkt, Mutationen) |
| `Last-Event-ID` | die Position, ab der eine Subscription fortgesetzt wird |
| `Origin` | der Ursprung eines Browsers: CORS-Header, wenn er erlaubt ist ([CORS](cors-ratenlimits-und-request-shield.md)) |

## Die Antwort

```json
{
  "data": { "node": { "name": "Recipes", "url": "https://www.example.com/recipes" } },
  "extensions": { "requestId": "9ec7706373d6dfc4", "schemaHash": "19deb36636de" }
}
```

- `data`: was die Abfrage verlangt hat. Ein Feld, das der Benutzer nicht lesen darf oder das nicht vorhanden ist, ist
  `null` (eine Liste lässt es weg).
- `errors`: vorhanden, wenn etwas schiefging; siehe [Fehler](#fehler). `data` kann unvollständig sein: Felder ohne
  Fehler behalten ihre Werte.
- `extensions.requestId`: die Id dieser Anfrage (auch `X-Request-Id`). Eine Antwort aus dem Antwort-Cache hat keine
  `requestId` im Body; der Header hat trotzdem eine.
- `extensions.schemaHash`: der Hash des Schemas (auch `X-GraphQL-Schema`).

**Statuscodes:**

| Status | Wann |
|---|---|
| `200` | jede Antwort, die GraphQL erzeugt hat, Fehler eingeschlossen |
| `304` | `If-None-Match` passte zum aktuellen `ETag` |
| `400` | die Anfrage ließ sich nicht lesen: Der Body ist kein JSON-Objekt, `variables` oder `extensions` ist kein JSON-Objekt, eine Multipart-Anfrage ist fehlerhaft |
| `401` | eine Anmeldeinformation wurde gesendet und abgelehnt (`{"error":"invalid_token"}`, Header `WWW-Authenticate`); kein GraphQL lief |
| `404` | die API ist in diesem Siteaccess ausgeschaltet (`DISABLED`), oder Subscriptions sind aus |
| `429` | über einem Ratenlimit (`RATE_LIMITED`, `Retry-After`), einem Subscription-Limit (`SUBSCRIPTION_LIMIT`) oder eine Browserprüfung des Request Shield (Header `Request-Shield-Challenge`) |
| `503` | die Bibliothek webonyx/graphql-php ist nicht installiert |

**Antwort-Header:**

| Header | Bedeutung |
|---|---|
| `X-Request-Id` | die Id der Anfrage |
| `X-GraphQL-Schema` | der Schema-Hash |
| `ETag` | das Tag der Antwort; schwach (`W/"..."`) für Ad-hoc-Abfragen, stark für gespeicherte Abfragen |
| `Cache-Control` | `private, no-store` für Ad-hoc-Abfragen; `public, max-age=0, must-revalidate` (anonym) oder `private, no-cache` (angemeldet) für gespeicherte Abfragen |
| `X-GraphQL-Cache` | `HIT`, `MISS` (gespeicherte Abfragen) oder `BYPASS` (eine Ad-hoc-Abfrage, während der Cache eingeschaltet ist) |
| `X-Exponential-Cache-Tags` | die Purge-Tags dessen, was eine Abfrage gezeigt hat ([Cache-Tags](caching-und-invalidierung.md)); nie bei Mutationen |
| `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `X-RateLimit-Reset` | das Ratenlimit, was davon übrig ist, Sekunden bis zum Ende des Zeitfensters |
| `Retry-After` | Sekunden, die zu warten sind, bei einem `429` |
| `Vary` | `Origin, Authorization` bei Antworten auf gespeicherte Abfragen |

## Ihre erste Abfrage, auf drei Wegen

Der Name der Startseite und die erste Seite ihrer Kinder:

```graphql
query FrontPage {
  node(urlAlias: "") {
    name
    url
    children(limit: 5) {
      totalCount
      nodes { name classIdentifier urlAlias }
      pageInfo { hasNextPage endCursor }
    }
  }
}
```

**curl**

```bash
EXP=https://www.example.com
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' \
  -d '{"query":"query FrontPage { node(urlAlias: \"\") { name url children(limit: 5) { totalCount nodes { name classIdentifier urlAlias } pageInfo { hasNextPage endCursor } } } }"}'
```

**fetch** (Node.js 20+, Deno, Bun, Browser)

```js
const query = `query FrontPage {
  node(urlAlias: "") {
    name url
    children(limit: 5) { totalCount nodes { name classIdentifier urlAlias } pageInfo { hasNextPage endCursor } }
  }
}`;
const res = await fetch('https://www.example.com/api/graphql', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ query }),
});
if (!res.ok && res.status !== 200) throw new Error(`HTTP ${res.status}`);
const { data, errors } = await res.json();
if (errors) throw new Error(errors.map((e) => `${e.extensions?.code}: ${e.message}`).join('\n'));
console.log(data.node.children.totalCount, res.headers.get('X-Exponential-Cache-Tags'));
```

**SDK**

```ts
import { createClient, gql } from '@exponentialcms/client';

const client = createClient({ url: 'https://www.example.com', siteaccess: 'site' });
const FrontPage = gql<{
  node: { name: string; url: string | null; children: { totalCount: number; nodes: { name: string; classIdentifier: string; urlAlias: string | null }[] } } | null;
}>`
  query FrontPage {
    node(urlAlias: "") { name url children(limit: 5) { totalCount nodes { name classIdentifier urlAlias } } }
  }
`;
const result = await client.execute(FrontPage);
console.log(result.data.node?.children.totalCount, result.cacheTags, result.schemaHash, result.requestId);
```

## Variablen, Operationsnamen, Aliase und Fragmente

Die API folgt der GraphQL-Spezifikation: Variablen, mehrere Operationen in einem Dokument mit `operationName`, Aliase
(zwei `node`-Felder in einer Abfrage), Fragmente und Inline-Fragmente sowie die Direktiven `@include` und `@skip`.

```graphql
query TwoPages($a: String!, $b: String!, $withChildren: Boolean = false) {
  first: node(urlAlias: $a) { ...Card children(limit: 3) @include(if: $withChildren) { nodes { name } } }
  second: node(urlAlias: $b) { ...Card }
}
fragment Card on Content { id name url classIdentifier }
```

```bash
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' -d '{
  "query": "query TwoPages($a: String!, $b: String!, $withChildren: Boolean = false) { first: node(urlAlias: $a) { ...Card children(limit: 3) @include(if: $withChildren) { nodes { name } } } second: node(urlAlias: $b) { ...Card } } fragment Card on Content { id name url classIdentifier }",
  "variables": {"a": "recipes", "b": "fitness", "withChildren": true},
  "operationName": "TwoPages"
}'
```

Ein Dokument mit mehreren Operationen braucht `operationName`, sonst ist die Antwort ein Fehler (`BAD_USER_INPUT`, "The
request names no operation of the document."). Die Komplexität einer Abfrage wird mit den Werten ihrer Variablen
berechnet: Ein `limit: $n` zählt als `$n`.

## Abfragen der Wurzel

| Feld | Argumente | Liefert | Hinweise |
|---|---|---|---|
| `node` | genau eines von `id: Int`, `remoteId: String`, `path: String`, `urlAlias: String`; `language: String` | `Content` | der Inhalt an einem Ort. `id` ist eine **Knoten-Id**; `remoteId` die Remote-Id des Ortes; `path` die Pfadzeichenkette `/1/2/58/`; `urlAlias` der URL-Alias in diesem Siteaccess (`""` die Startseite). `null`, wenn es keinen gibt oder der Benutzer ihn nicht lesen darf. |
| `content` | genau eines von `id: Int`, `remoteId: String`; `version: Int` (nur mit `id`); `language: String` | `Content` | ein Inhaltsobjekt an seinem Hauptort. `id` ist eine **Objekt-Id**. Mit `version`: diese Version (ein Entwurf) für einen Benutzer, der sie lesen darf (`content/versionread`, oder der eigene Entwurf des Benutzers). |
| `preview` | `token: String!` | `Content` | die Version, die ein [Vorschau-Token](#entwürfe-und-vorschau-token) nennt, bis es abläuft; keine Anmeldung nötig |
| `children` | `parentId: Int!`, `classes`, `sortField`, `sortOrder`, `depth = 1`, `limit`, `offset`, `first`, `after`, `language` | `ContentConnection!` | die Inhalte unter einem Ort, die der Benutzer lesen darf; siehe [Listen](#listen-und-paginierung) |
| `search` | `text`, `classes`, `subtree: [Int!]`, `sections: [Int!]`, `publishedAfter`, `publishedBefore`, `facets: [String!]`, `limit`, `offset`, `first`, `after`, `language` | `SearchResult!` | siehe [Suche](#suche) |
| `currentUser` | | `User!` | der Benutzer, als der die Anfrage läuft: `id`, `login`, `name`, `anonymous`, `signedInBy` (`anonymous`, `token`, `apikey`, `session`, `console`) |
| `siteaccess` | | `SiteAccess!` | `name`, `languages` (nach Priorität), `rootNodeId`, `schemaHash` |
| `translations` | | `[Language!]!` | jede Inhaltssprache der Installation: `code`, `name` |
| `contentClasses` | `identifiers: [String!]` | `[ContentClass!]!` | die Klassen des Schemas für Codegeneratoren; nur erlaubt, wo Introspektion erlaubt ist (sonst `INTROSPECTION_DISABLED`) |
| `tag` | genau eines von `id`, `remoteId`, `path` (Schlüsselwörter von oben, `food/pasta`); `language` | `Tag` | eztags, solange die Erweiterung aktiv ist |
| `tags` | `parentId = 0`, `keyword`, `limit`, `offset`, `language` | `[Tag!]!` | eztags: die Tags unter einem Tag, oder jedes Tag mit einem Schlüsselwort |
| `layout` | genau eines von `id`, `identifier`, `urlAlias` (ein ausdrückliches `null` ist keines: `BAD_USER_INPUT`) | `Layout` | Exponential Layouts (explayouts): ein veröffentlichtes Layout, oder das Layout, das seine Regeln einer Seite geben |
| `layoutDraft` | genau eines von `id`, `identifier` | `LayoutDraft` | mit `LayoutEditor=enabled` (standardmäßig aus, wie der ganze Layout-Editor): der Entwurf eines Layouts (die Felder von `Layout` und `publishedId`), mit `explayouts_ui_api/edit` |
| `layoutPreview` | `token: String!`, `language` | `Layout` | mit `LayoutEditor=enabled`: der Entwurf (sonst das veröffentlichte Layout), den ein Layout-Vorschau-Token nennt, mit den Inhaltsversionen, die es nennt; ohne Anmeldung |
| `migrationStatus`, `migrations`, `migrationRuns`, `migrationRun` | siehe [unten](#tags-layouts-migrationen-und-die-website-seitenleiste) | | die Migrationen, für Benutzer mit `migration/read` |
| `expwtRead` | `action: String!`, `input: String` | `ExpwtAnswer!` | eine lesende Aktion der Website-Seitenleiste (expwt) |
| die Operationen der Funktionsbereiche | wie die Eingabe jeder Operation | der Ausgabetyp jeder Operation | ein Root-Feld je lesender Operation jedes Bereichs, der in `rest.ini [ApiOperationSettings] EnabledSetList[]` eingeschaltet ist (`searchQuery`, `healthReady`, `formsDefinition`, `commerceProducts` ...); Schreibvorgänge sind Mutationen mit derselben Benennung. Siehe [Funktionsbereiche](funktionsbereiche.md) |

Eine Abfrage der Wurzel, die die falsche Kombination von Argumenten erhält, antwortet mit `BAD_USER_INPUT` und einer
Meldung, die die Regel nennt, zum Beispiel `node needs exactly one of id, remoteId, path and urlAlias.`

**`node` gegenüber `content`.** `node(id:)` nimmt eine Knoten-Id und liest den Inhalt so, wie er über diesen Ort
erreicht wird (seine `url`, sein `parent` und seine `children` sind die dieses Ortes). `content(id:)` nimmt eine
Objekt-Id und liest das Objekt an seinem Hauptort. Auf der Media-Site ist die Startseite das Objekt `87` am Knoten `89`:

```graphql
{
  byNode: node(id: 89) { id name location { id } }
  byObject: content(id: 87) { id name location { id } }
}
```

Beide antworten `{"id": 87, "name": "Fit & Healthy", "location": {"id": 89}}`.

## Das Interface Content und die Klassentypen

Jede Inhaltsklasse, die das Schema zeigt, ist ein Objekttyp, der das Interface `Content` implementiert. Eine Abfrage auf
`node`, `content`, `children` oder `search` liefert `Content`; die Felder einer bestimmten Klasse werden mit einem
Inline-Fragment auf ihrem Typ gelesen:

```graphql
{
  node(urlAlias: "recipes/power-up-smoothie") {
    name
    ... on ng_recipe {
      title
      image { url(alias: "medium") width(alias: "medium") height(alias: "medium") alt }
    }
  }
}
```

**Die Felder, die jeder Inhalt hat** (`Content`):

| Feld | Typ | Bedeutung |
|---|---|---|
| `id` | `Int!` | die Id des Inhaltsobjekts |
| `remoteId` | `String!` | die Remote-Id des Objekts |
| `name` | `String!` | der Name in der gelesenen Übersetzung |
| `classIdentifier` | `String!` | der Klassenbezeichner (`ng_article`) |
| `currentVersion` | `Int!` | die jetzt veröffentlichte Version; senden Sie sie als `publishDraft(expectedVersion:)`, um mit `CONFLICT` abgewiesen zu werden, wenn jemand dazwischen veröffentlicht hat |
| `className` | `String!` | der Klassenname |
| `published`, `modified` | `String` | ISO 8601 mit dem Zeitzonenversatz des Servers (`2023-01-25T09:51:01-08:00`) |
| `language` | `String!` | die Übersetzung, in der die Felder gelesen werden |
| `languages` | `[String!]!` | seine Übersetzungen |
| `mainLanguage` | `String!` | die Sprache, in der er zuerst geschrieben wurde |
| `ownerId`, `ownerName` | `Int`, `String` | die Objekt-Id und der Name des Eigentümers |
| `sectionId` | `Int` | seine Sektion |
| `url` | `String` | die absolute Adresse des Ortes, über den er erreicht wurde, in diesem Siteaccess |
| `urlAlias` | `String` | der URL-Alias dieses Ortes (`about/company`; `""` für die Startseite) |
| `location` | `Location` | der Ort, über den er erreicht wurde (der Knoten, den eine Abfrage oder Liste genannt hat, sonst der Hauptort) |
| `mainLocation` | `Location` | der Hauptort |
| `locations` | `[Location!]!` | jeder Ort, den der Benutzer lesen darf |
| `parent` | `Content` | der Inhalt des Elternortes des Ortes, über den er erreicht wurde |
| `children(...)` | `ContentConnection!` | die Inhalte unter diesem Ort (dieselben Argumente wie das `children` der Wurzel, ohne `parentId` und `language`) |
| `formFields(all:)` | `[FormField!]!` | seine Felder zum Sammeln von Informationen (ein Kontaktformular, eine Umfrage) in der Reihenfolge der Klasse; `[]` bei Inhalten, die nichts sammeln; `all: true` liefert alle Felder (siehe „Formularfelder“ unten) |

**Formularfelder.** Eine Formularansicht (das Kontaktformular des media-Designs, eine Umfrage) sendet an
`content/action` des Kernels, mit `ActionCollectInformation=1`, `ContentNodeID`, `ContentObjectID`, `ViewMode` und
einem Eingabefeld je Informationssammler, benannt nach der Attribut-ID des Feldes. `formFields` liefert, was ein
solches Formular braucht: Ein Headless-Frontend sendet genau das, was das PHP-Template sendet, und der Kernel prüft,
speichert und verschickt die Sammlung wie gewohnt.

| Feld von `FormField` | Typ | Bedeutung |
|---|---|---|
| `identifier` | `String!` | der Bezeichner des Klassenattributs (`sender_email`) |
| `attributeId` | `Int!` | die ID des Objektattributs: die `<id>` im Namen des Eingabefelds |
| `name`, `description` | `String!` | Name und Beschreibung des Klassenattributs, für die Beschriftung |
| `datatype` | `String!` | `ezstring`, `eztext`, `ezemail`, `ezboolean` ... |
| `required` | `Boolean!` | das Klassenattribut ist ein Pflichtfeld |
| `collector` | `Boolean!` | es sammelt Informationen (ohne `all: true` immer `true`) |
| `rows` | `Int` | die Zeilen eines Textblocks `eztext` (seine Klasseneinstellung), sonst `null` |
| `value` | `String` | der gespeicherte Text eines Textfelds (der Vorgabewert des Formulars), sonst `null` |
| `checked` | `Boolean` | der gespeicherte Zustand einer Checkbox `ezboolean`, sonst `null` |

Die Namen der Eingabefelder sind die der Datentypen: `ContentObjectAttribute_ezstring_data_text_<id>` (`ezstring`),
`ContentObjectAttribute_data_text_<id>` (`eztext`, `ezemail`) und `ContentObjectAttribute_data_boolean_<id>`
(`ezboolean`). Ein Template kann ein Eingabefeld auch nach einem Feld benennen, das nichts sammelt (der Honeypot des
media-Designs nutzt die ID von `honeypot_field_name`): `formFields(all: true)` liefert alle Felder mit ihrem Merkmal
`collector`. `formFields` liest keine gesammelten Daten: Was Besucher gesendet haben, bleibt im Kernel.

```graphql
{
  node(urlAlias: "contact") {
    id
    location { id }
    formFields { identifier attributeId name datatype required rows }
  }
}
```

**Feldnamen.** Mit `NamingStyle=identifier` (der Standard) ist eine Klasse `ng_article` der Typ `ng_article` und ihr
Attribut `teaser_title` das Feld `teaser_title`. `NamingStyle=pascal` ergibt `NgArticle` und `teaserTitle`;
`NamingStyle=map` nimmt die Namen aus `[GraphQLNaming] TypeNames[]` und `FieldNames[]`. In einem Namen, der kein
gültiger GraphQL-Name ist, wird jedes ungültige Zeichen durch `_` ersetzt (und ein `_` vorangestellt, wenn er mit einer
Ziffer beginnt). Ein Attribut, das so heißt wie ein Feld, das jeder Inhalt hat (`name`, `id`, `children` ...), erhält
das Suffix `_field`: Das Attribut `name` ist `name_field`. Eine Klasse, deren Typname ein Name wäre, den der Kernel
verwendet (`Image`, `Tag`, `Location` ...), erhält das Suffix `Content` (`ImageContent`). Eine Änderung des
Benennungsstils ändert den Schema-Hash und bricht jede Abfrage, die die alten Namen verwendet hat: Entscheiden Sie ihn
einmal, vor dem ersten Client.

**Was das Schema zeigt.** `ClassList[]` (leer: jede Klasse) abzüglich `ExcludedClassList[]` (standardmäßig `user`,
`user_group`, `common_ini_settings`, `template_look`); ohne die Attribute aus `HiddenFieldList[]`
(`<class>/<attribute>` oder `*/<attribute>`) und die der Datentypen aus `HiddenDatatypeList[]` (`ezuser`,
`ezpassword`). Inhalte einer Klasse, die das Schema nicht zeigt, werden nie geliefert, nicht einmal als `Content`.

## Der Typ Location

| Feld | Typ | Bedeutung |
|---|---|---|
| `id` | `Int!` | die Knoten-Id |
| `remoteId` | `String` | die Remote-Id des Ortes |
| `parentId` | `Int` | die Knoten-Id des Elternknotens |
| `depth` | `Int!` | die Tiefe im Baum (die Wurzel ist 1) |
| `pathString` | `String!` | `/1/2/58/` |
| `priority` | `Int` | seine Priorität unter seinen Geschwistern |
| `hidden` | `Boolean!` | selbst verborgen |
| `invisible` | `Boolean!` | verborgen, oder unter einem verborgenen Ort |
| `urlAlias`, `url` | `String` | wie bei `Content` |
| `content` | `Content` | der Inhalt an diesem Ort |
| `parent` | `Content` | der Inhalt des Elternortes |
| `children(...)` | `ContentConnection!` | die Inhalte darunter |
| `layout` | `Layout` | das Layout, das die Regeln von Exponential Layouts dieser Seite geben (wenn explayouts aktiv ist) |

## Listen und Paginierung

`children`, `Content.children`, `Location.children`, `Tag.content` und `search` liefern eine Connection:

```graphql
type ContentConnection { totalCount: Int!  nodes: [Content!]!  edges: [ContentEdge!]!  pageInfo: PageInfo! }
type ContentEdge { cursor: String!  node: Content! }
type PageInfo { hasNextPage: Boolean!  hasPreviousPage: Boolean!  startCursor: String  endCursor: String }
```

- `totalCount` ist eine Zählabfrage: wie viele Einträge der Benutzer insgesamt lesen darf.
- `nodes` und `edges` sind dieselben Einträge; fragen Sie `edges` nur ab, wenn Sie die Cursor brauchen.
- Ohne `limit` oder `first` liefert eine Liste `DefaultListLimit` Einträge (25). Ein `limit` oder `first`, das größer
  ist als `MaxListLimit` (100), wird stillschweigend darauf abgesenkt.

**Paginierung mit Offset**: `limit` und `offset`. Seite 3 von 10:

```graphql
{ children(parentId: 2, depth: 4, classes: ["ng_article"], limit: 10, offset: 20, sortField: PUBLISHED, sortOrder: DESC) {
    totalCount nodes { name url published } } }
```

**Paginierung mit Cursor**: `first` und `after`. Ein Cursor ist die Position eines Eintrags in der ganzen Liste
(`base64("exp:<position>")`, z. B. `ZXhwOjQ=`); nach einem Cursor setzt sich die Liste mit der nächsten Position fort.
Behandeln Sie Cursor als undurchsichtig: Ein Cursor, den diese API nicht ausgegeben hat, antwortet mit `BAD_USER_INPUT`
("The cursor of after is not one this API gave.").

```graphql
query Articles($after: String) {
  children(parentId: 2, depth: 4, classes: ["ng_article"], first: 50, after: $after, sortField: PUBLISHED, sortOrder: DESC) {
    totalCount
    edges { cursor node { id name url } }
    pageInfo { hasNextPage endCursor }
  }
}
```

Ein vollständiger Durchlauf über alle Einträge mit dem SDK:

```ts
let after: string | null = null;
const all: { id: number; name: string }[] = [];
do {
  const { children } = await client.request<{ children: { nodes: { id: number; name: string }[]; pageInfo: { hasNextPage: boolean; endCursor: string | null } } }>(
    `query Walk($after: String) { children(parentId: 2, depth: 10, first: 100, after: $after, sortField: NODE_ID) {
       nodes { id name } pageInfo { hasNextPage endCursor } } }`,
    { after },
  );
  all.push(...children.nodes);
  after = children.pageInfo.hasNextPage ? children.pageInfo.endCursor : null;
} while (after);
```

**Stabile Durchläufe.** Positionen sind Offsets in der Liste, wie sie im Moment jeder Anfrage ist. Inhalte, die während
eines Durchlaufs veröffentlicht oder entfernt werden, verschieben spätere Positionen: Ein Eintrag kann doppelt gesehen
oder verpasst werden. Für einen vollständigen Export sortieren Sie nach `NODE_ID` (neue Inhalte erhalten höhere
Knoten-Ids und landen am Ende), entfernen Duplikate anhand der `id` und wiederholen Änderungen, die in der Zwischenzeit
per Webhook eintreffen.

**Komplexität von Listen.** Ein Listenfeld zählt sein `limit` (oder `first`) mal die Felder darunter, plus eins.
Verschachtelte Listen multiplizieren sich: `children(limit: 100) { nodes { children(limit: 100) { nodes { name } } } }`
hat eine Komplexität von 20201 und wird abgelehnt (`COMPLEXITY_LIMIT`, standardmäßig höchstens 1000). Holen Sie die
zweite Ebene in einer eigenen Anfrage, senken Sie die Limits, oder erhöhen Sie `MaxComplexity` für einen angemeldeten
Siteaccess.

## Filtern und Sortieren

| Argument | Typ | Bedeutung |
|---|---|---|
| `classes` | `[String!]` | nur Inhalte dieser Klassenbezeichner; ein Bezeichner, den das Schema nicht zeigt, passt auf nichts |
| `depth` | `Int = 1` | wie tief unter dem Ort: `1` die Kinder, `2` Kinder und Enkel, eine große Zahl der ganze Teilbaum |
| `sortField` | `ContentSortField` | `PATH`, `PUBLISHED`, `MODIFIED`, `SECTION`, `DEPTH`, `CLASS_IDENTIFIER`, `CLASS_NAME`, `PRIORITY`, `NAME`, `NODE_ID` |
| `sortOrder` | `SortOrder` | `ASC` (der Standard) oder `DESC`, mit `sortField` |
| `language` | `String` | die Übersetzung, in der die Einträge gelesen werden (nur `children` der Wurzel) |

Ohne `sortField` wird eine Liste so sortiert, wie der Elternort in der Administration sortiert ist (seine Einstellung
"Sortieren nach"). Verborgene und unsichtbare Inhalte folgen den Richtlinien und den Sichtbarkeitseinstellungen des
Siteaccess, wie auf der klassischen Website.

Für Filter jenseits von Klassen und Baum (Sektionen, Daten, Text) verwenden Sie die [Suche](#suche). Für Inhalte, die
mit einem Tag versehen sind, verwenden Sie `Tag.content`. Ein Filtern nach dem Wert eines Attributs bieten die
Listenfelder nicht an; wählen Sie das Attribut aus und filtern Sie in Ihrem Code, oder indizieren Sie die Inhalte mit
Solr (ezfind) und verwenden Sie `search(text:)` mit der Syntax der Suchmaschine.

## Suche

```graphql
query Search($q: String!, $after: String) {
  search(text: $q, classes: ["ng_article", "ng_recipe"], subtree: [89], first: 10, after: $after) {
    totalCount
    engine
    nodes { name url classIdentifier ... on ng_article { teaser_title } }
    pageInfo { hasNextPage endCursor }
  }
}
```

| Argument | Bedeutung |
|---|---|
| `text` | die Wörter, in der Syntax der Suchmaschine der Installation |
| `classes` | Klassenbezeichner |
| `subtree` | nur Inhalte unter diesen Knoten-Ids |
| `sections` | nur diese Sektions-Ids |
| `publishedAfter`, `publishedBefore` | Daten; ISO 8601 (`2026-10-30`) ist das zu verwendende Format. Jeder Text, den PHPs `strtotime()` liest, wird akzeptiert; ein anderer antwortet mit `BAD_USER_INPUT`. |
| `facets` | zu zählende Facetten (`class`, `section`, `author`, `keywords`, `year` ...), mit einer Suchmaschine, die sie hat |
| `limit`, `offset`, `first`, `after` | wie bei Listen |
| `language` | nur Inhalte in dieser Sprache (der Sprachfilter der Suchmaschine) und in ihr gelesen |

- Eine Suche braucht `text` oder mindestens einen Filter; sonst `BAD_USER_INPUT` ("search needs a text or a filter ...").
- `SearchResult` hat `totalCount` (was der Benutzer lesen darf), `nodes`, `edges`, `pageInfo`, `engine` (`eZSearchEngine`
  oder `eZSolr`) und `facets` (`[SearchFacet!]!`: `field`, `values { value name count }`). Mit der eigenen
  Suchmaschine des Kernels ist `facets` leer.
- Die Ergebnisse kommen nach bester Übereinstimmung zuerst. Die Antwort einer Suche trägt das Cache-Tag `dq`; jede
  Veröffentlichung leert es.

## Sprachen und Übersetzungen

- `siteaccess { languages }` ist die nach Priorität geordnete Sprachliste des Siteaccess; `translations` führt jede
  Sprache der Installation auf.
- Ohne `language` wird ein Inhalt in der ersten Sprache aus der Liste des Siteaccess gelesen, die er hat.
- Mit `language` (bei `node`, `content`, `children`, `search`, `ContentEvent.content`) wird der Inhalt in dieser
  Übersetzung gelesen, **wo er eine hat**; sonst in der Übersetzung, in der er ohne das Argument gelesen worden wäre.
  `Content.language` sagt immer, welche Übersetzung Sie erhalten haben.
- Listen werden **nicht** nach Sprache gefiltert (`children(language: "ger-DE")` führt weiterhin Einträge auf, die
  keine deutsche Übersetzung haben). Filtern Sie in Ihrem Code nach `languages`, oder verwenden Sie
  `search(language:)`, das nur Inhalte in dieser Sprache findet.
- `url` und `urlAlias` sind die Adressen in dem Siteaccess, der antwortet. Für die deutschen Adressen eines deutschen
  Siteaccess fragen Sie diesen Siteaccess (`X-Siteaccess: <german siteaccess>`).

```graphql
{
  en: node(urlAlias: "about") { name language languages url }
  de: node(urlAlias: "about", language: "ger-DE") { name language }
}
```

Fehlermeldungen folgen `Accept-Language` (oder dem Gebietsschema des Siteaccess); Inhalte nie.

## Bilder und Rich Text

Die Kurzform; die vollständigen Gestalten stehen unter [Datentypen in GraphQL](datentypen.md).

```graphql
{
  node(urlAlias: "recipes/power-up-smoothie") {
    ... on ng_recipe {
      image {
        url(alias: "medium") width(alias: "medium") height(alias: "medium") mimeType(alias: "medium") alt
        variations(aliases: ["small", "large"]) { alias url width height }
      }
    }
  }
}
```

- `url(alias:)` nimmt jeden Alias aus `image.ini`; `"original"` ist der Standard. Ein Alias, der nicht existiert,
  antwortet mit `BAD_USER_INPUT` ("There is no image alias ..."). `variations` ohne `aliases` führt
  `ImageAliasList[]` auf (`small`, `medium`, `large`).
- Ein Alias wird erzeugt, wenn er zum ersten Mal verlangt wird. Seine Adresse kann eine signierte Adresse der Form
  `/content/image/<payload>.<signature>/<file name>` sein: Verwenden Sie sie, wie sie ist; bauen Sie Bildadressen nie
  selbst.
- `RichText` hat `html` (gerendert, wie die Website es rendert), `text` (reiner Text), `xml` (gespeichert),
  `excerpt(length: 200)` (reiner Text, an einer Wortgrenze gekürzt) und `links: [RichTextLink!]!` (jeder Link des XML
  mit `urlId`, `url`, `nodeId`, `objectId`, `nodeRemoteId`, `objectRemoteId`, `href` und `anchor`; `href` ist die
  Adresse, auf die die Website verlinkt, mit den Rechten des Lesers aufgelöst, `null` für Inhalte, die er nicht lesen
  darf) und `customTags: [RichTextCustomTag!]!` (jeder Custom Tag des XML als Daten: Name, Tag, typisierte Attribute,
  Fehler, Text und verschachtelte Kinder; 6.0.15). Siehe [Datentypen in GraphQL](datentypen.md#rich-text-ezxmltext--richtext).

## Tags, Layouts, Migrationen und die Website-Seitenleiste

Diese Abfragen der Wurzel stammen aus **Schema-Erweiterungen**, die der Kernel mitliefert und die nur antworten, wo ihre
Erweiterung aktiv ist (`graphql.ini SchemaExtensionList[]`).

**Tags (eztags).** `tag(id | remoteId | path, language)`, `tags(parentId, keyword, limit, offset, language)`. Ein
`Tag` hat `id`, `keyword`, `remoteId`, `parentId`, `mainTagId`, `isSynonym`, `depth`, `pathString`, `modified`,
`languages`, `url`, `parent`, `mainTag`, `path`, `children(limit, offset)`, `childrenCount`, `synonyms` und
`content(...)`: die Inhalte, die mit ihm oder einem Synonym versehen sind, unterhalb der Wurzel des Siteaccess (eine
Connection; `depth` wird ignoriert). Felder des Datentyps `eztags` sind `[Tag!]!`.

```graphql
{ tag(path: "food/pasta") { keyword synonyms { keyword } content(first: 10, classes: ["ng_recipe"]) { totalCount nodes { name url } } } }
```

**Layouts (Exponential Layouts).** `layout(id | identifier | urlAlias)` und `Location.layout`: das veröffentlichte
Layout, seine `zones` (`identifier`, `linkedLayoutId`, `linkedZone`, `sourceLayoutId`, `sourceZone`, `blocks`),
`zone(identifier:)` sowie von jedem Block `uuid`, `definition`, `viewType`, `itemViewType`, `name`, `position`,
`placeholder`, `parameters { name value }`, `parameter(name:)`, `collectionType` (`manual`, `dynamic` oder `null`),
`totalCount` (alle Einträge der Sammlung, zum Blättern), `items` (die von Hand platzierten Inhalte oder das Ergebnis der Abfrage einer dynamischen Sammlung, wie die Seite sie rendert, ausgeführt für die Seite von `urlAlias` oder des Orts) und `children` (Blöcke in einem Container). Eine Zone, die mit einer Zone
eines geteilten Layouts verknüpft ist, zeigt die Blöcke dieser Zone; `sourceLayoutId` und `sourceZone` nennen das Ende
der Verknüpfungskette (eine Zone mit eigenen Blöcken: ihr eigenes Layout und sich selbst). Die `uuid` eines Blocks ist
im Entwurf und nach dem Veröffentlichen dieselbe, seine `id` ändert sich mit jeder Kopie. Eine Antwort mit einem
veröffentlichten Layout nennt die Purge-Tags `lay<id>` des Layouts und der geteilten Layouts, die es zeigt. Den Entwurf
eines Layouts, seine Blöcke, das Veröffentlichen und Layout-Vorschauen beschreibt
[die GraphQL-Seite](../funktionen/6.0/graphql.md#layouts-ändern-entwürfe-blöcke-veröffentlichen).

```graphql
{ layout(urlAlias: "") { name zones { identifier blocks { definition viewType items { name url } } } } }
```

**Migrationen** (Richtlinie `migration/read`; ohne sie `null` oder eine leere Liste): `migrationStatus` (ausstehende,
fehlgeschlagene, verwaiste, gesamt, bereit, Umgebung, Engine, Sperre, Warnungen, Fehler), `migrations(state, source)`,
`migrationRuns(limit = 20, offset = 0)`, `migrationRun(id:)`.

**Die Website-Seitenleiste (expwt).** `expwtRead(action, input)` und die Mutation `expwtWrite(action, input)` führen
die Aktionen der Bearbeitungsseitenleiste aus; die Eingabe und die Daten sind JSON-Text. Sie bestehen für diese
Seitenleiste und sind hier der Vollständigkeit halber aufgeführt.

## Mutationen

Mutationen ändern Inhalte mit den Rechten des Benutzers, über dieselben Kernel-Operationen wie die Administration: Die
Workflows von `content/publish`, `content/move` und den anderen laufen, jede Mutation wird im Audit festgehalten
(`content.graphql.mutation`; eine Ablehnung oder ein Fehler als `content.graphql.mutation.failed`), und der
Antwort-Cache wird als abgelaufen markiert.

**Wer eine senden darf** (geprüft, bevor irgendetwas läuft, in dieser Reihenfolge):

| Regel | Ablehnung |
|---|---|
| Mutationen sind im Siteaccess eingeschaltet (`MutationsEnabled=enabled`, der Standard) | `DISABLED` "Mutations are switched off in this siteaccess ..." |
| die Anfrage ist ein `POST` | `BAD_USER_INPUT` "Send a mutation with POST." |
| die Anfrage ist angemeldet (oder `AnonymousMutations=enabled`, oder jedes Wurzelfeld ist eines, das eine Schema-Erweiterung für anonyme Aufrufer öffnet) | `FORBIDDEN` "Sign in to change content." |
| ein persönlicher API-Schlüssel hat den Bereich `graphql:write` | `FORBIDDEN` "The API key has no scope graphql:write." |
| eine Sitzung hat ihr Formular-Token gesendet (`X-CSRF-Token`) | `FORBIDDEN` "A mutation with a session needs the form token ..." |

Dann prüft jede Mutation die Richtlinien des Benutzers für den Inhalt, den sie ändert; eine Ablehnung ist `FORBIDDEN`
"You may not do this to this content.", ein Inhalt, der nicht vorhanden oder nicht lesbar ist, ist `NOT_FOUND`.

**Die Antwort** jeder Inhaltsmutation ist `ContentPayload`:

| Feld | Bedeutung |
|---|---|
| `status` | `PUBLISHED`, `DRAFT` (mit `publish: false`), `PENDING` (ein Workflow hält ihn an, eine Freigabe), `CANCELLED` (ein Workflow hat ihn abgebrochen; nichts hat sich geändert), `DONE` (verschoben, verborgen, sichtbar gemacht, ein Ort hinzugefügt, eine Sektion oder ein Status gesetzt), `TRASHED`, `DELETED` |
| `contentId` | die Objekt-Id |
| `nodeId` | der geänderte oder erzeugte Ort (der Hauptort eines neuen Inhalts) |
| `version` | die geschriebene Version |
| `content` | der Inhalt jetzt, so wie der Benutzer ihn lesen darf (ein Entwurf: diese Version); `null`, wenn er weg ist oder von einem Workflow angehalten wird |

### Die Mutationen

| Mutation | Argumente | Richtlinien |
|---|---|---|
| `createContent` | `parentId: Int!`, `classIdentifier: String!`, `fields: [FieldInput!]!`, `language`, `remoteId`, `publish = true` | `content/create` der Klasse unter dem Elternknoten, in der Sprache |
| `updateContent` | `id: Int!`, `fields: [FieldInput!]!`, `language`, `publish = true` | `content/edit` |
| `translateContent` | `id: Int!`, `language: String!`, `fields: [FieldInput!]`, `publish = true` | `content/edit` in der neuen Sprache (eine auf Sprachen beschränkte Rolle muss sie einschließen) |
| `publishDraft` | `id: Int!`, `version: Int!`, `expectedVersion: Int` | der eigene Entwurf des Benutzers, oder einer, den der Benutzer lesen und bearbeiten darf; `CONFLICT`, wenn `expectedVersion` angegeben ist und jetzt eine andere Version veröffentlicht ist |
| `updateDraft` | `id: Int!`, `version: Int!`, `fields: [FieldInput!]!`, `language` | mit `DraftEditing=enabled` (standardmäßig aus; `./console exp:graphql:enable --draft-editing --apply`): der eigene Entwurf des Benutzers (dieselbe Version wird geschrieben, keine neue), `content/edit` in der Sprache |
| `discardDraft` | `id: Int!`, `version: Int!` | mit `DraftEditing=enabled` (standardmäßig aus): der eigene Entwurf des Benutzers, oder einer, den der Benutzer bearbeiten darf; Status `DELETED` |
| `deleteContent` | genau eines von `id: Int` (jeder Ort) und `nodeId: Int` (einer); `trash = true` | `content/remove` |
| `moveContent` | `nodeId: Int!`, `newParentId: Int!` | `content/edit` und `content/remove` hier, `content/create` dort |
| `hideContent` / `revealContent` | `nodeId: Int!` | `content/hide` |
| `addLocation` | `id: Int!`, `parentId: Int!` | `content/edit` des Objekts, `content/create` unter dem neuen Elternknoten |
| `assignSection` | `nodeId: Int!`, `sectionId: Int!`, `scope = "subtree"` (`subtree` oder `object`) | `section/assign` dieser Sektion für diesen Inhalt; mit `subtree` behalten Objekte darunter, die der Benutzer nicht zuweisen darf, ihre Sektion |
| `setObjectStates` | `id: Int!`, `states: [String!]!` (`group/state` nach Bezeichner, `review/approved`) | `state/assign` für jeden Status; als Ganzes abgelehnt, wenn einer unbekannt (`BAD_USER_INPUT`) oder nicht erlaubt (`FORBIDDEN`) ist; die eigenen Gruppen des Kernels (`ez...`) lassen sich hier nicht setzen |
| `restoreContent` | `id: Int!`, `parentId: Int` | `content/restore` und `content/create` unter dem Elternknoten (standardmäßig dem ursprünglichen) |
| `uploadImage` | `file: Upload!`, `parentId: Int!`, `name`, `alt`, `classIdentifier = "image"`, `fieldIdentifier = "image"`, `nameIdentifier = "name"`, `language`, `publish = true` | wie `createContent` |
| `uploadFromUrl` | `url: String!` und die Argumente von `uploadImage` ohne `file` | wie `createContent`; nur Hosts aus `UploadFromUrlHostList[]` |
| `createPreviewToken` | `id: Int!`, `version`, `language`, `ttl` | Lesen dieser Version |
| `createLayoutDraft` | genau eines von `id`, `identifier` | mit `LayoutEditor=enabled` (`exp:graphql:enable --layout-editor`) und explayouts_core: `explayouts_ui_api/edit`; antwortet mit `LayoutDraftPayload` (`status`, `layoutId`, `publishedId`, `layout`, `published`) |
| `updateLayoutBlock` | `layoutId: Int!`, genau eines von `blockId: Int`, `uuid: String`; `parameters: [LayoutBlockParameterInput!]`, `viewType`, `itemViewType`, `name` | mit `LayoutEditor=enabled`: `explayouts_ui_api/edit`; ein Block des Entwurfs (ein Block, den eine verknüpfte Zone zeigt, ist `FORBIDDEN`); antwortet mit `LayoutBlockPayload` (`status`, `block`, `layout`) |
| `publishLayout`, `discardLayoutDraft` | `id: Int!` | mit `LayoutEditor=enabled` (`exp:graphql:enable --layout-editor`) und explayouts_core: `explayouts_ui_api/edit`; `LayoutDraftPayload` |
| `createLayoutPreviewToken` | `layoutId: Int!`, `contents: [PreviewVersionInput!]` (höchstens 50), `ttl` | mit `LayoutEditor=enabled`: `explayouts_ui_api/edit` und Lesen jeder Version; antwortet mit `LayoutPreviewToken` (`token`, `expires`, `layoutId`, `contents`) |

**Zu schreibende Felder** sind eine Liste von `FieldInput`:

```graphql
input FieldInput {
  identifier: String!          # the attribute identifier (title, image)
  value: String                # the value in the string format of the datatype
  format: FieldFormat = RAW    # rich text only: TEXT or HTML
  upload: Upload               # a file of the request, for file fields
}
```

Der `value` ist das Zeichenkettenformat des Datentyps, das Format des CSV-Imports des Kernels (eine Ganzzahl `"42"`, ein
Boolescher Wert `"1"`, ein Datum als Unix-Zeitstempel, eine Relationsliste als `"57-58-59"` ...). Das Format jedes
Datentyps steht unter [Datentypen in GraphQL, "Schreiben"](datentypen.md#felder-schreiben). Rich Text nimmt das
gespeicherte XML (`RAW`), reinen Text (`TEXT`: ein Absatz je Block, getrennt durch eine Leerzeile) oder einfaches HTML
(`HTML`: `p`, `h1`-`h6`, `strong`, `em`, `a`, `ul`, `ol`, `li`, `table` ...). Dateifelder (`ezimage`,
`ezbinaryfile`, `ezmedia` und `FileDatatypeList[]`) nehmen `upload`, nie einen `value`.

Prüfungen, bevor irgendetwas geschrieben wird (`BAD_USER_INPUT`): Das Attribut muss im Schema sein ("The class ... has
no field ... that may be written."), einmal angegeben sein, ein Dateifeld braucht einen Upload und andere Felder keinen
Upload, `format` nur bei Rich Text, und ein neues Objekt braucht jedes Pflichtattribut ("The field ... is required.").

### Beispiele

Einen Artikel anlegen und veröffentlichen (ein Schlüssel mit `graphql:write`):

```bash
KEY=expk_xxxxxxxxxxxx_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
curl -s "$EXP/api/graphql" -H 'Content-Type: application/json' -H "Authorization: Bearer $KEY" -d '{
  "query": "mutation Create($parent: Int!, $fields: [FieldInput!]!) { createContent(parentId: $parent, classIdentifier: \"ng_article\", fields: $fields) { status contentId nodeId version content { url } } }",
  "variables": {
    "parent": 92,
    "fields": [
      {"identifier": "title", "value": "Ten minutes a day"},
      {"identifier": "full_intro", "value": "Short sessions, every day.", "format": "TEXT"},
      {"identifier": "body", "value": "<p>Start <strong>small</strong>.</p><ul><li>Walk</li><li>Stretch</li></ul>", "format": "HTML"}
    ]
  }
}'
```

```ts
import { apiKey, createClient } from '@exponentialcms/client';

const writer = createClient({ url: 'https://www.example.com', auth: apiKey(process.env.EXPONENTIAL_WRITE_KEY!) });
const { createContent } = await writer.request<{ createContent: { status: string; contentId: number; nodeId: number } }>(
  `mutation Create($parent: Int!, $fields: [FieldInput!]!) {
     createContent(parentId: $parent, classIdentifier: "ng_article", fields: $fields) { status contentId nodeId }
   }`,
  { parent: 92, fields: [{ identifier: 'title', value: 'Ten minutes a day' }] },
);
```

Ein Feld ändern und die neue Version als Entwurf belassen, dann veröffentlichen:

```graphql
mutation { updateContent(id: 1504, fields: [{ identifier: "title", value: "Power-up Smoothie (new)" }], publish: false) { status version } }
mutation { publishDraft(id: 1504, version: 3) { status content { name } } }
```

Übersetzen, verschieben, verbergen, zweimal platzieren, Sektion, Status, in den Papierkorb legen und wiederherstellen:

```graphql
mutation { translateContent(id: 1504, language: "ger-DE", fields: [{ identifier: "title", value: "Power-Smoothie" }]) { status content { language name } } }
mutation { moveContent(nodeId: 1520, newParentId: 144) { status nodeId } }
mutation { hideContent(nodeId: 1520) { status } }
mutation { revealContent(nodeId: 1520) { status } }
mutation { addLocation(id: 1504, parentId: 92) { status nodeId } }
mutation { assignSection(nodeId: 1520, sectionId: 3, scope: "object") { status } }
mutation { setObjectStates(id: 1504, states: ["review/approved"]) { status } }
mutation { deleteContent(nodeId: 1520) { status } }
mutation { restoreContent(id: 1504) { status nodeId } }
```

Mehrere Mutationen in einem Dokument laufen nacheinander, in der geschriebenen Reihenfolge; eine, die fehlschlägt,
macht die anderen nicht rückgängig (jede ist ihre eigene Transaktion). Senden Sie eine Mutation je Anfrage, wenn das
Ergebnis jeder einzelnen zählt.

**Workflows.** Wenn ein Workflow eine Veröffentlichung anhält (eine Freigabe), ist die Antwort `PENDING` und `content`
ist `null`; der Inhalt wird veröffentlicht, wenn der Workflow weitergeht, und dann folgt ein `publish`-Ereignis.
`CANCELLED` bedeutet, dass ein Workflow sie gestoppt hat und sich nichts geändert hat.

**Idempotenz.** Mutationen sind nicht idempotent: Ein wiederholtes `createContent` erzeugt ein zweites Objekt. Geben
Sie neuen Inhalten eine `remoteId`, die Sie aus Ihrer Quelle ableiten (`remoteId: "shop-product-4711"`): Ein zweites
Anlegen mit derselben Remote-Id wird abgelehnt (`BAD_USER_INPUT` "The remote id ... is taken."), sodass eine
Wiederholung nichts verdoppeln kann. Das SDK wiederholt eine Mutation nie, es sei denn, Sie setzen
`retryMutations: true`.

## Uploads

Dateien reisen in einer Multipart-Anfrage nach der GraphQL-Multipart-Request-Spezifikation: ein Feld `operations` (die
JSON-Anfrage mit `null` dort, wo die Datei hingehört), ein Feld `map` (welches Formularfeld welche Variable füllt) und
die Dateien.

```bash
curl -s "$EXP/api/graphql" -H "Authorization: Bearer $KEY" \
  -F operations='{"query":"mutation($file: Upload!) { uploadImage(file: $file, parentId: 51, alt: \"A green smoothie\") { status contentId nodeId content { ... on image { image { url(alias: \"medium\") } } } } }","variables":{"file":null}}' \
  -F map='{"0":["variables.file"]}' \
  -F 0=@smoothie.jpg
```

Eine Datei für ein Feld von `createContent` oder `updateContent` kommt in `FieldInput.upload`:

```bash
curl -s "$EXP/api/graphql" -H "Authorization: Bearer $KEY" \
  -F operations='{"query":"mutation($f: [FieldInput!]!) { createContent(parentId: 51, classIdentifier: \"file\", fields: $f) { status contentId } }","variables":{"f":[{"identifier":"name","value":"Price list"},{"identifier":"file","upload":null}]}}' \
  -F map='{"0":["variables.f.1.upload"]}' \
  -F 0=@prices.pdf
```

Mit dem SDK legen Sie einen `Blob` oder eine `File` in die Variablen; der Client sendet von selbst eine
Multipart-Anfrage:

```ts
const file = new Blob([await fs.promises.readFile('smoothie.jpg')], { type: 'image/jpeg' });
await writer.request(
  `mutation($file: Upload!) { uploadImage(file: $file, parentId: 51) { status contentId } }`,
  { file },
);
```

- Höchstens `MaxUploadSize` Bytes (standardmäßig 32 MB; PHPs `upload_max_filesize` und `post_max_size` greifen zuerst).
- Jede Datei durchläuft die Prüfungen aus `UploadCheckList[]` (Klassen, die `expGraphQLUploadCheck` implementieren:
  ein Virenscanner, ein Typfilter); die erste, die einen Grund angibt, lehnt sie ab.
- `uploadFromUrl(url:)` holt eine `https`-Adresse eines Hosts aus `UploadFromUrlHostList[]` (keine Weiterleitungen,
  höchstens `MaxUploadSize`); ist die Liste leer (der Standard), ist es ausgeschaltet.

Upload-Fehler (`BAD_USER_INPUT`): "The file ... is larger than ... bytes.", "The file ... did not arrive whole (upload
error ...).", "The multipart request has no file ...", "The field map of a multipart request is not a JSON object.",
"A variable of type Upload takes a file of a multipart request.", "The file could not be fetched." (`uploadFromUrl`).

## Entwürfe und Vorschau-Token

Ein Frontend zeigt einem Redakteur einen Entwurf, bevor er veröffentlicht wird:

1. Der Client des Redakteurs (oder Ihr Server, mit einem Schlüssel eines Benutzers, der den Entwurf lesen darf) fordert
   ein Token an:

   ```graphql
   mutation { createPreviewToken(id: 1504, version: 3, language: "eng-US", ttl: 1800) { token expires contentId version language } }
   ```

   Ohne `version` nennt das Token den neuesten Entwurf des Benutzers, sonst die veröffentlichte Version. `ttl` ist
   standardmäßig `PreviewTokenTtl` (3600 s) und wird bei `MaxPreviewTokenTtl` (86400 s) gedeckelt.

2. Jeder, der das Token hat, liest diese Version, ohne sich anzumelden, bis es abläuft:

   ```graphql
   query Preview($token: String!) { preview(token: $token) { name language ... on ng_article { title body { html } } } }
   ```

Ein Token sieht aus wie `exp1.<base64url payload>.<base64url HMAC>`; es nennt das Objekt, die Version, die Sprache, den
Benutzer, der es erzeugt hat, und den Ablauf, und es ist mit dem geheimen Schlüssel der Installation signiert
(`EXP_SECRET_KEY` oder `var/secrets/exp_secret.key`). Ein Wechsel dieses Schlüssels beendet jedes Token. Ein
ungültiges oder abgelaufenes Token antwortet mit `FORBIDDEN` ("The preview token is not valid or has expired."). Der
`createPreviewHandler` des SDK hält das Token in einem HttpOnly-Cookie; siehe das Rezept
[Entwurfsvorschau](rezepte.md#9-entwurfsvorschau-im-frontend).

## Subscriptions

```graphql
subscription { contentPublished(classes: ["ng_article"], subtreeId: 89) { id event objectId time content { name url } } }
```

Wurzelfelder: `contentEvents(events, classes, parentId, subtreeId)`, `contentPublished`, `contentUpdated`,
`contentDeleted`, `contentMoved`, `contentHidden` (jeweils mit `classes`, `parentId`, `subtreeId`). Sie werden an
`/api/graphql/subscribe` gesendet, nie an `/api/graphql` ("Send subscriptions to /api/graphql/subscribe ..."). Eine
Subscription fragt genau ein Wurzelfeld ab. Die Transportwege, die Ereignisfelder, die Limits und das Fortsetzen stehen
unter [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md#subscriptions).

## Gespeicherte Abfragen

Eine gespeicherte Abfrage liegt auf dem Server und wird über ihren Namen oder ihren SHA-256 aufgerufen. Sie ist die
einzige Art von Abfrage, die der Antwort-Cache aufbewahrt, und die schnellste: Ein anonymes `GET` einer
zwischengespeicherten wird beantwortet, bevor der Kernel startet.

**Speichern** (auf dem Server, in Ihrem Deployment):

```bash
./console exp:graphql:persist queries/                 # jede .graphql-Datei gegen das Schema prüfen, nichts speichern
./console exp:graphql:persist queries/ --apply         # jede unter ihrem SHA-256 und ihrem Dateinamen ohne .graphql speichern
./console exp:graphql:persist menu.graphql --name=main-menu --apply
./console exp:graphql:persist --list
./console exp:graphql:persist --remove=main-menu --apply
```

Jede Abfrage wird gegen das Schema und die Grenzen mit den ungünstigsten Werten ihrer Variablen geprüft (ein `Int` als
`MaxListLimit`), sodass eine gespeicherte Abfrage beim Aufruf nie an einer Grenze scheitert. Eine Erweiterung liefert
nur lesende Abfragen in einem Verzeichnis aus `PersistedQueryDirectoryList[]` mit (`<name>.graphql`). Der Speicher ist
`var/<site>/graphql/persisted/`.

**Aufrufen** nach Namen mit `GET` (Variablen als JSON im Query-String):

```bash
curl -s -G "$EXP/api/graphql" --data-urlencode 'id=articles' --data-urlencode 'variables={"limit":10}'
```

```js
const url = new URL('https://www.example.com/api/graphql');
url.searchParams.set('id', 'articles');
url.searchParams.set('variables', JSON.stringify({ limit: 10 }));
const { data } = await (await fetch(url)).json();
```

```ts
const result = await client.persisted('articles', { limit: 10 });   // GET; result.cacheState: HIT, MISS oder BYPASS
```

Nach Hash (Apollo): `{"extensions":{"persistedQuery":{"version":1,"sha256Hash":"<sha256>"}}}` in einem JSON-Body oder
als `extensions=` im Query-String.

**Automatisch gespeicherte Abfragen.** Ein Client, der den Text zusammen mit seinem SHA-256 sendet, speichert ihn, wenn
er darf (`AutomaticPersistedQueries`: standardmäßig `signed-in`, `enabled` für jeden, `disabled` nur für die
Konsole), bis zu `MaxPersistedQueries` (1000). Eine Abfrage, die nicht gespeichert werden darf, läuft trotzdem, ad hoc.

| Einstellung | Werte | Wirkung |
|---|---|---|
| `PersistedQueries` | `enabled` (Standard), `disabled` | aus: eine `id` oder ein Hash antwortet mit `PERSISTED_QUERY_NOT_SUPPORTED` |
| `AutomaticPersistedQueries` | `signed-in` (Standard), `enabled`, `disabled` | wer durch Senden von Text und Hash speichern darf |
| `PersistedQueriesOnly` | `disabled` (Standard), `anonymous`, `enabled` | nur gespeicherte Abfragen unter `/api/graphql`: für anonyme Anfragen oder für alle; eine Ad-hoc-Abfrage antwortet mit `PERSISTED_QUERY_REQUIRED`. Der Sitzungs-Endpunkt und die Konsole führen immer alles aus. |

Fehler: `PERSISTED_QUERY_NOT_FOUND` (Meldung `PersistedQueryNotFound`, wie Apollo Client es erwartet: Er sendet dann
den Text), `PERSISTED_QUERY_NOT_SUPPORTED` (`PersistedQueryNotSupported`), `BAD_USER_INPUT` für einen Hash, der kein
SHA-256 ist oder nicht zum Text passt.

## Introspektion, der Schema-Hash und Codegenerierung

- **Introspektion** (`__schema`, `__type`) wird durch `Introspection` erlaubt: `enabled` (der Standard: jeder, jede Anfrage sieht die
  Klassen, die sie lesen darf), `signed-in` (ein Schlüssel, ein Token, eine Sitzung) oder `disabled` (nur die Konsole). Abgelehnt:
  `INTROSPECTION_DISABLED`.
- `contentClasses(identifiers:)` führt die Klassen des Schemas auf, mit `identifier`, `fieldName`, `datatype`,
  `graphqlType`, `mapped` (der Datentyp hat eine eigene Abbildung), `required`, `translatable`, `searchable` und
  `options` (Auswahloptionen) jedes Feldes: das, was `@exponentialcms/codegen` liest. Erlaubt, wo Introspektion erlaubt
  ist.
- **Der Schema-Hash** (12 hexadezimale Zeichen) ändert sich, wenn sich eine Klasse, ein Attribut, die Benennung, die
  Einstellungen, die das Schema formen, oder die Schema-Erweiterungen ändern. Erzeugen Sie Ihre Typen für einen Hash
  und prüfen Sie `X-GraphQL-Schema` in Ihrem Build.
- Die Konsole gibt das Schema aus, ohne dass die API eingeschaltet sein muss:
  `./console exp:graphql:schema --siteaccess=site` (`--format=sdl` Standard, `json` das Ergebnis der Introspektion,
  `summary` die Klassen und die Datentypen, die auf `String` zurückfallen), `--output=schema.graphql`.

```bash
# die SDL für Ihren Codegenerator, aus einer angemeldeten Anfrage
curl -s "$EXP/api/graphql" -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"query":"{ contentClasses(identifiers: [\"ng_article\"]) { identifier typeName fields { identifier fieldName datatype graphqlType required } } }"}'
```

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
  "extensions": { "requestId": "029c3f6310f931ef", "schemaHash": "19deb36636de" }
}
```

**Die Codes.** Ein Code behält, einmal veröffentlicht, seinen Namen und seine Bedeutung; neue Codes kommen nur hinzu.
Entscheiden Sie nach dem Code; zeigen Sie die Meldung an.

| `extensions.code` | HTTP | Bedeutung | Was zu tun ist |
|---|---|---|---|
| `PARSE` | 200 | keine gültige GraphQL-Syntax | die Abfrage korrigieren (die Meldung nennt Zeile und Spalte) |
| `VALIDATION` | 200 | passt nicht zum Schema: ein unbekanntes Feld, ein falscher Argumenttyp, ein fehlendes Fragment | das Schema prüfen; die Klasse oder das Attribut kann verborgen sein, oder der Benennungsstil weicht ab |
| `BAD_USER_INPUT` | 200 (400 für eine unlesbare Anfrage) | ein Argument ist falsch, oder die Anfrage lässt sich nicht lesen | die Meldung lesen; sie nennt das Argument |
| `DEPTH_LIMIT` | 200 | tiefer als `MaxDepth` | die Abfrage abflachen |
| `COMPLEXITY_LIMIT` | 200 | komplexer als `MaxComplexity` | `limit`/`first` senken, verschachtelte Listen aufteilen |
| `INTROSPECTION_DISABLED` | 200 | diese Anfrage darf das Schema nicht lesen | anmelden, oder die Konsole verwenden |
| `DISABLED` | 404 (200 für Mutationen) | die API ist in diesem Siteaccess aus, Mutationen oder Subscriptions sind aus | einschalten, oder den richtigen Siteaccess verwenden |
| `FORBIDDEN` | 200 | eine Mutation, die die Anfrage nicht senden darf, eine Änderung, die die Richtlinien nicht erlauben, ein ungültiges Vorschau-Token, eine Subscription ohne Anmeldung | anmelden, dem Schlüssel `graphql:write` geben, der Rolle die Richtlinie geben |
| `NOT_FOUND` | 200 | eine Mutation auf einen Inhalt, der nicht vorhanden oder nicht lesbar ist (eine Abfrage antwortet stattdessen mit `null`) | die Id und die Leserechte des Benutzers prüfen |
| `CONFLICT` | 200 | `publishDraft` mit einer `expectedVersion`, die nicht mehr die veröffentlichte Version ist: Jemand hat dazwischen veröffentlicht; nichts wurde veröffentlicht | den Inhalt neu lesen, zusammenführen, mit der neuen `currentVersion` veröffentlichen |
| `INTERNAL` | 200 (503 ohne die Bibliothek) | ein Fehler im Code | die Request-Id angeben; das Server-Log hat die Einzelheiten |
| `PERSISTED_QUERY_NOT_FOUND` | 200 | keine gespeicherte Abfrage hat diese Id oder diesen Hash | sie speichern, oder den Text senden |
| `PERSISTED_QUERY_NOT_SUPPORTED` | 200 | gespeicherte Abfragen sind aus | den Text senden |
| `PERSISTED_QUERY_REQUIRED` | 200 | eine Ad-hoc-Abfrage, wo nur gespeicherte Abfragen angenommen werden | die Abfrage speichern und ihre `id` senden |
| `RATE_LIMITED` | 429 | über dem Ratenlimit | `Retry-After` Sekunden warten |
| `SUBSCRIPTION_LIMIT` | 429 | zu viele offene Subscriptions | eine schließen; später erneut versuchen |

**Meldungen, denen Sie begegnen werden**, mit ihrem Code:

| Meldung | Code |
|---|---|
| The GraphQL API is switched off in this siteaccess. | `DISABLED` |
| The GraphQL library is not installed. | `INTERNAL` (503) |
| The request has no query. | `BAD_USER_INPUT` |
| The query is longer than … bytes. | `BAD_USER_INPUT` |
| The query is … levels deep; at most … are allowed. | `DEPTH_LIMIT` |
| The query has a complexity of …; at most … is allowed. | `COMPLEXITY_LIMIT` |
| This request may not read the schema (introspection). | `INTROSPECTION_DISABLED` |
| node needs exactly one of id, remoteId, path and urlAlias. | `BAD_USER_INPUT` |
| content needs exactly one of id and remoteId. / content takes version with id only. | `BAD_USER_INPUT` |
| tag needs exactly one of id, remoteId and path. / layout needs exactly one of id, identifier and urlAlias. | `BAD_USER_INPUT` |
| search needs a text or a filter (classes, subtree, sections, publishedAfter, publishedBefore). | `BAD_USER_INPUT` |
| … is not a date (ISO 8601, 2026-10-30). | `BAD_USER_INPUT` |
| The cursor of after is not one this API gave. | `BAD_USER_INPUT` |
| There is no image alias … (image.ini [AliasSettings] AliasList[]). | `BAD_USER_INPUT` |
| Send subscriptions to /api/graphql/subscribe (an event stream or a WebSocket). | `BAD_USER_INPUT` |
| Send a mutation with POST. | `BAD_USER_INPUT` |
| Sign in to change content. | `FORBIDDEN` |
| The API key has no scope graphql:write. | `FORBIDDEN` |
| A mutation with a session needs the form token of the session (header X-CSRF-Token). | `FORBIDDEN` |
| You may not do this to this content. | `FORBIDDEN` |
| The content is not there, or you may not read it. | `NOT_FOUND` |
| The class … has no field … that may be written. / The field … is given twice. / The field … is required. / The field … needs a value. | `BAD_USER_INPUT` |
| The field … takes a file: send it as upload (a multipart request). / The field … takes no file. | `BAD_USER_INPUT` |
| The format … is only for rich text fields; … takes its value as it is (RAW). / The HTML could not be read. | `BAD_USER_INPUT` |
| The value of the field … could not be stored. | `BAD_USER_INPUT` |
| There is no content class … in the schema. / There is no content language …. | `BAD_USER_INPUT` |
| The remote id … is taken. | `BAD_USER_INPUT` |
| deleteContent needs exactly one of id and nodeId. / Give at least one field. | `BAD_USER_INPUT` |
| Version … is not a draft. / No new version could be made (the content has too many drafts). | `BAD_USER_INPUT` |
| The content has a translation in … already: use updateContent. | `BAD_USER_INPUT` |
| The content has a location below … already. / A location cannot be moved below itself. | `BAD_USER_INPUT` |
| scope is subtree or object. / There is no such section. | `BAD_USER_INPUT` |
| states names at least one group/state. / There is no object state …. | `BAD_USER_INPUT` |
| The original location is gone: name the parentId to restore it below. | `BAD_USER_INPUT` |
| The preview token is not valid or has expired. | `FORBIDDEN` |
| Too many requests: at most … in … seconds. Try again in … seconds. | `RATE_LIMITED` |
| Internal server error | `INTERNAL` |

**Die Sprache der Meldungen.** Eine Meldung wird in der Sprache von `Accept-Language` geschrieben (der ersten Sprache,
für die es eine Übersetzung der Administration gibt), sonst im Gebietsschema des Siteaccess. Validierungs- und
Syntaxmeldungen der GraphQL-Spezifikation bleiben englisch, und `PersistedQueryNotFound`/`PersistedQueryNotSupported`
bleiben, wie sie sind.

```bash
curl -s "$EXP/api/graphql" -H 'Accept-Language: de' -H 'Content-Type: application/json' \
  -d '{"query":"{ node(id: 1, urlAlias: \"x\") { id } }"}'
# {"errors":[{"message":"node braucht genau eines von id, remoteId, path und urlAlias.", ... "code":"BAD_USER_INPUT" ...
```

**Debug.** `Debug=enabled` fügt die PHP-Exception und ihren Trace zu `extensions.debug` hinzu und schaltet den
Antwort-Cache aus. Nur auf einem Entwicklungs-Siteaccess: Ein Trace verrät jedem, der fragt, Pfade und Code.

**Fehler mit dem SDK behandeln:**

```ts
import { ExponentialGraphQLError, ExponentialRateLimitError, ExponentialShieldChallengeError, ExponentialHttpError } from '@exponentialcms/client';

try {
  await client.request(query, variables);
} catch (error) {
  if (error instanceof ExponentialGraphQLError) {
    if (error.hasCode('NOT_FOUND')) return notFound();
    console.error(error.codes, error.message);            // codes: der extensions.code jedes Fehlers
  } else if (error instanceof ExponentialRateLimitError) {
    await new Promise((r) => setTimeout(r, error.retryAfterMs ?? 1000));
  } else if (error instanceof ExponentialShieldChallengeError) {
    // der Request Shield will eine Browserprüfung: /api/** für Programme ausnehmen, oder einen Schlüssel senden
  } else if (error instanceof ExponentialHttpError) {
    console.error(error.status);                           // 401, 404, 503 ...
  }
  throw error;
}
```

Übergeben Sie `allowPartial: true`, um `data` und `errors` zusammen zu erhalten statt einer Exception.

## Grenzen

| Einstellung | Standard | Fehler |
|---|---|---|
| `MaxQueryLength` | 100000 Bytes | `BAD_USER_INPUT` |
| `MaxDepth` | 12 | `DEPTH_LIMIT` |
| `MaxComplexity` | 1000 | `COMPLEXITY_LIMIT` |
| `MaxListLimit` | 100 | (stillschweigend abgesenkt) |
| `DefaultListLimit` | 25 | |
| `RateLimit` / `RateLimitAnonymous` / `RateLimitPublicKey` je `RateLimitWindow` | 600 / 120 / 3000 je 60 s | `RATE_LIMITED` |
| `MaxUploadSize` | 32M | `BAD_USER_INPUT` |
| `MaxPersistedQueries` | 1000 | (nicht gespeichert; läuft ad hoc) |
| `MaxSubscriptions`, `MaxSubscriptionsPerUser`, `MaxSubscriptionsPerAddress` | 200, 5, 10 | `SUBSCRIPTION_LIMIT` |
| Purge-Tags je Antwort | 500 (mehr: nur `ez-all`) | |

Alle stehen in `settings/graphql.ini [GraphQLSettings]`; ändern Sie sie je Siteaccess in
`settings/siteaccess/<name>/graphql.ini.append.php` oder für jeden Siteaccess in
`settings/override/graphql.ini.append.php`.

## Das vollständige Kernschema

Die Typen, die jede Installation hat (Klassentypen und die Typen der Schema-Erweiterungen kommen hinzu). Geben Sie Ihr
eigenes mit `./console exp:graphql:schema` aus.

```graphql
interface Content {
  id: Int!  remoteId: String!  name: String!  classIdentifier: String!  className: String!
  published: String  modified: String  currentVersion: Int!  language: String!  languages: [String!]!  mainLanguage: String!
  ownerId: Int  ownerName: String  sectionId: Int  url: String  urlAlias: String
  location: Location  mainLocation: Location  locations: [Location!]!  parent: Content
  children(classes: [String!], sortField: ContentSortField, sortOrder: SortOrder, depth: Int = 1,
           limit: Int, offset: Int, first: Int, after: String): ContentConnection!
  formFields(all: Boolean = false): [FormField!]!
}
type FormField {
  identifier: String!  attributeId: Int!  name: String!  description: String!  datatype: String!  required: Boolean!
  collector: Boolean!  rows: Int  value: String  checked: Boolean
}
type Location {
  id: Int!  remoteId: String  parentId: Int  depth: Int!  pathString: String!  priority: Int
  hidden: Boolean!  invisible: Boolean!  urlAlias: String  url: String  content: Content  parent: Content
  children(classes: [String!], sortField: ContentSortField, sortOrder: SortOrder, depth: Int = 1,
           limit: Int, offset: Int, first: Int, after: String): ContentConnection!
  layout: Layout
}
enum ContentSortField { PATH PUBLISHED MODIFIED SECTION DEPTH CLASS_IDENTIFIER CLASS_NAME PRIORITY NAME NODE_ID }
enum SortOrder { ASC DESC }
type ContentConnection { totalCount: Int!  nodes: [Content!]!  edges: [ContentEdge!]!  pageInfo: PageInfo! }
type ContentEdge { cursor: String!  node: Content! }
type PageInfo { hasNextPage: Boolean!  hasPreviousPage: Boolean!  startCursor: String  endCursor: String }
type SearchResult { totalCount: Int!  nodes: [Content!]!  edges: [ContentEdge!]!  pageInfo: PageInfo!  engine: String!  facets: [SearchFacet!]! }
type SearchFacet { field: String!  values: [SearchFacetValue!]! }
type SearchFacetValue { value: String!  name: String  count: Int! }
type User { id: Int!  login: String  name: String  anonymous: Boolean!  signedInBy: String! }
type SiteAccess { name: String!  languages: [String!]!  rootNodeId: Int  schemaHash: String! }
type Language { code: String!  name: String }
type ContentClass { identifier: String!  typeName: String!  name: String!  description: String!  container: Boolean!  fields: [ContentClassField!]! }
type ContentClassField { identifier: String!  fieldName: String!  name: String!  description: String!  datatype: String!
  graphqlType: String  mapped: Boolean!  required: Boolean!  translatable: Boolean!  searchable: Boolean!  options: [SelectionOption!]! }
input FieldInput { identifier: String!  value: String  format: FieldFormat = RAW  upload: Upload }
enum FieldFormat { RAW TEXT HTML }
scalar Upload
type ContentPayload { status: MutationStatus!  contentId: Int  nodeId: Int  version: Int  content: Content }
enum MutationStatus { PUBLISHED DRAFT PENDING CANCELLED DONE TRASHED DELETED }
type PreviewToken { token: String!  expires: String!  contentId: Int!  version: Int!  language: String! }
enum ContentEventKind { publish update trash delete move hide reveal mutation clear }
type ContentEvent {
  id: ID!  event: ContentEventKind!  time: String!  objectId: Int  remoteId: String  version: Int
  classIdentifier: String  name: String  language: String  languages: [String!]!  nodeIds: [Int!]!
  mainNodeId: Int  parentNodeIds: [Int!]!  oldParentNodeId: Int  newParentNodeId: Int
  mutation: String  migration: String  objectIds: [Int!]!  purgeTags: [String!]!  data: [ContentEventDatum!]!
  content(language: String): Content
}
type ContentEventDatum { name: String!  value: String  values: [String!] }
```

Die Werttypen der Datentypen (`Image`, `RichText`, `Price` ...) stehen unter [Datentypen in GraphQL](datentypen.md).

## Verwandte Seiten

- [Hier beginnen und Glossar](README.md) · [Datentypen in GraphQL](datentypen.md) · [Authentifizierung](authentifizierung.md) ·
  [Cache-Tags und Invalidierung](caching-und-invalidierung.md) · [Ereignisse, Webhooks und Subscriptions](ereignisse-und-webhooks.md) ·
  [Rezepte](rezepte.md)
- Die Funktionsseite: [Die GraphQL-API](../funktionen/6.0/graphql.md)
