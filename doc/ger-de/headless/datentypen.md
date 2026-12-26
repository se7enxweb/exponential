# Datentypen in GraphQL

**Worum es geht.** Für jeden Datentyp des Kernels und der mitgelieferten Erweiterungen: der GraphQL-Typ, den ein Feld
dieses Datentyps beim **Lesen** hat, eine Beispielabfrage und das String-Format, mit dem eine Mutation über
`FieldInput.value` **schreibt**.

**Wann Sie es brauchen.** Wenn Sie ein Feld eines Klassentyps auswählen, TypeScript-Typen erzeugen, ein Feld darstellen
oder `fields:` von `createContent`, `updateContent` oder `translateContent` füllen.

**Kurzes Beispiel**: ein Bild, ein Rich Text und eine Beziehungsliste eines Artikels.

```graphql
{
  node(urlAlias: "fitness/ten-minutes-a-day") {
    ... on ng_article {
      image { url(alias: "medium") width(alias: "medium") height(alias: "medium") alt }
      body { html excerpt(length: 120) }
      related_content { name url }
    }
  }
}
```

## Inhalt

1. [Wie ein Datentyp zum Feld wird](#wie-ein-datentyp-zum-feld-wird)
2. [Die Tabelle](#die-tabelle)
3. [Lesen, Datentyp für Datentyp](#lesen-datentyp-für-datentyp)
4. [Felder schreiben](#felder-schreiben)
5. [Datentypen ohne Abbildung](#datentypen-ohne-abbildung)
6. [Datentypen von Schema-Erweiterungen](#datentypen-von-schema-erweiterungen)
7. [Leere Werte und null](#leere-werte-und-null)

## Wie ein Datentyp zum Feld wird

Jedes Attribut einer Klasse, die im Schema erscheint, ist ein Feld des Klassentyps. Sein GraphQL-Typ ergibt sich aus
seinem Datentyp (`expGraphQLFieldMapper`):

1. Eine Schema-Erweiterung, die den Datentyp nennt (`expGraphQLSchemaExtension::datatypes()`), bildet ihn zuerst ab
   (eztags ergibt `[Tag!]!`).
2. Der Kernel bildet 39 Datentypen ab (die Tabelle unten).
3. Jeder andere Datentyp ist ein `String` mit der Textform des Felds (seinem `toString()`), sodass jedes Attribut im
   Schema steht. `./console exp:graphql:status` und `exp:graphql:schema --format=summary` listen die Datentypen auf, die so
   zurückfallen.

Die Beschreibung jedes Felds im Schema lautet `<attribute name>: <description> (<datatype>)`, sodass ein Schema-Browser
den Datentyp jedes Felds zeigt. `contentClasses { fields { datatype graphqlType mapped } }` liefert dasselbe als Daten.

Attribute aus `HiddenFieldList[]` und Datentypen aus `HiddenDatatypeList[]` (`ezuser`, `ezpassword`) stehen überhaupt
nicht im Schema: Sie können weder gelesen noch geschrieben werden.

## Die Tabelle

| Datentyp | GraphQL-Typ (Lesen) | Schreiben mit `value` (`FieldInput`) |
|---|---|---|
| `ezstring` | `String` | der Text |
| `eztext` | `String` | der Text (Zeilenumbrüche bleiben erhalten) |
| `ezemail` | `String` | die Adresse (ohne Steuerzeichen) |
| `ezisbn` | `String` | die ISBN |
| `ezidentifier` | `String` | der Bezeichner (normalerweise vom Kernel erzeugt) |
| `ezinteger` | `Int` | Ziffern, wahlweise mit Minuszeichen: `"42"`; `""` für keinen Wert |
| `ezfloat` | `Float` | eine endliche Zahl: `"3.5"`; `""` für keinen Wert |
| `ezboolean` | `Boolean` | `"1"` oder `"0"` (anderer Text wird auf 1 oder 0 abgebildet) |
| `ezdate` | `String` `2026-10-29` | ein Unix-Zeitstempel: `"1793232000"`; `""` für kein Datum |
| `ezdatetime` | `String` ISO 8601 `2026-10-29T09:15:00+01:00` | ein Unix-Zeitstempel; `""` für keinen |
| `eztime` | `String` `13:45:00` | `"13:45"` oder `"13:45:00"` |
| `ezxmltext` | `RichText` | das gespeicherte XML (`format: RAW`), reiner Text (`TEXT`) oder einfaches HTML (`HTML`) |
| `ezimage` | `Image` | ein `upload`; `value` ist dann der Alternativtext |
| `ezbinaryfile` | `BinaryFile` | ein `upload`; `value` der Dateiname |
| `ezmedia` | `BinaryFile` | ein `upload` |
| `ezprice` | `Price` | `"<price>\|<VAT type id>\|<1 VAT included, 0 excluded>"`: `"19.90\|1\|1"` |
| `ezurl` | `Link` | `"<url>"` oder `"<url>\|<text>"`; eine Skript-URL wird abgelehnt |
| `ezselection` | `[SelectionOption!]!` | die **Namen** der Optionen, durch `\|` getrennt: `"Red\|Blue"` |
| `ezcountry` | `[Country!]!` | der gespeicherte Länderwert, durch Kommas getrennt, wie der Datentyp ihn speichert (`"NO,DE"`) |
| `ezkeyword` | `[String!]!` | die Schlüsselwörter, durch Kommas getrennt: `"running, fitness"` |
| `ezauthor` | `[Author!]!` | `"<name>\|<email>\|<id>"` je Autor, Autoren durch `&` getrennt |
| `ezmatrix` | `Matrix` | Zeilen durch `&` getrennt, Zellen durch `\|`, Zeile für Zeile |
| `ezobjectrelation` | `Content` | die Objekt-Id: `"57"`; `""` entfernt die Beziehung |
| `ezobjectrelationlist` | `[Content!]!` | Objekt-Ids, durch `-` getrennt: `"57-58-59"` |
| `ezgmaplocation` | `GeoLocation` | `"1\|#<latitude>\|#<longitude>\|#<address>"` |
| `ezsrrating` | `Rating` | (Stimmen werden nicht über GraphQL geschrieben) |
| `xrowmetadata` | `Metadata` | die gespeicherte Textform des Datentyps |
| `ngenhancedlink` | `EnhancedLink` | das gespeicherte JSON des Links |
| `sckenhancedselection` | `[String!]!` | ein Bezeichner oder das serialisierte PHP-Array, das der Datentyp speichert |
| `ngclasslist` | `[String!]!` | Klassenbezeichner, durch Kommas getrennt: `"article,blog_post"` |
| `ezoption` | `OptionList` | `"<name>\|<value>\|<additional price>\|<value>\|<additional price>..."` |
| `ezmultioption` | `[OptionGroup!]!` | `"<name>&<group>\|..."`, wie der Datentyp es exportiert |
| `ezrangeoption` | `Range` | `"<name>\|<start>\|<stop>\|<step>"` |
| `ezmultiprice` | `[CurrencyPrice!]!` | `"<VAT type>\|<VAT ex/inc>\|<currency>\|<value>\|<type>\|..."` |
| `ezenum` | `[EnumValue!]!` | (so, wie der Import des Datentyps es liest) |
| `ezsubtreesubscription` | `Boolean` | `"1"` oder `"0"` |
| `ezinisetting` | `String` | die Textform |
| `ezpackage` | `String` | die Textform |
| `ezproductcategory` | `String` (der Name der Kategorie) | die Kategorie, wie der Datentyp sie liest |
| `eztags` (Erweiterung) | `[Tag!]!` | `"<ids>\|#<keywords>\|#<parent ids>\|#<locales>"`, jeder Teil listet jeden Tag, durch `\|#` getrennt |

Die Wert-Strings sind dieselben, die der CSV-Import des Kernels und `eZContentObjectAttribute::fromString()` lesen; der
Datentyp prüft sie und lehnt einen Wert ab, den er nicht speichern kann („The value of the field … could not be
stored.“, `BAD_USER_INPUT`). Lesen Sie im Zweifel das Feld eines bestehenden Objekts mit der Konsole, die die Textform
ausgibt:
`./console exp:graphql:query '{ content(id: 57) { ... on ng_article { title teaser_title } } }'`.

## Lesen, Datentyp für Datentyp

### Text: `ezstring`, `eztext`, `ezemail`, `ezisbn`, `ezidentifier`

`String`, `null`, wenn leer.

```graphql
{ content(id: 57) { ... on ng_article { title teaser_title } } }
```

### Zahlen und Wahrheitswerte: `ezinteger`, `ezfloat`, `ezboolean`, `ezsubtreesubscription`

`Int`, `Float` (`null`, wenn leer), `Boolean` (bei `ezboolean` nie `null`: ein leeres ist `false`).

### Datum und Uhrzeit: `ezdate`, `ezdatetime`, `eztime`

| Datentyp | Beispiel | Hinweise |
|---|---|---|
| `ezdate` | `"2026-10-29"` | nur das Datum, in der Zeitzone des Servers |
| `ezdatetime` | `"2026-10-29T09:15:00+01:00"` | PHPs `date('c')`: ISO 8601 mit dem Versatz des Servers |
| `eztime` | `"13:45:00"` | die Uhrzeit |

`Content.published` und `modified` haben das Format von `ezdatetime`. Lesen Sie sie in JavaScript mit `new Date(value)`
ein; der Versatz hält sie exakt. Ein nicht gesetztes Datum ist `null`.

### Rich Text: `ezxmltext` → `RichText`

```graphql
type RichText { html: String  text: String  xml: String  excerpt(length: Int = 200): String  links: [RichTextLink!]!
                customTags: [RichTextCustomTag!]! }
type RichTextLink { urlId: Int  url: String  nodeId: Int  objectId: Int  nodeRemoteId: String  objectRemoteId: String
                    href: String  anchor: String }
type RichTextCustomTag { name: String!  tag: String  library: Boolean!  inline: Boolean!
                         attributes: [RichTextCustomTagAttribute!]!  errors: [String!]!  text: String
                         children: [RichTextCustomTag!]! }
type RichTextCustomTagAttribute { name: String!  type: String!  value: String }
```

- `html`: so gerendert, wie die Site es rendert (die Templates des Siteaccess für eigene Tags und Einbettungen). Links
  auf Inhalte sind Site-Adressen des Siteaccess, der antwortet. Bibliothekstags werden für den API-Kontext
  dargestellt: ohne Skript- und Stylesheet-Links.
- `customTags` (6.0.15): jeder Custom Tag des gespeicherten XML als Daten, in der Reihenfolge des Dokuments,
  verschachtelte Tags als `children`: der gespeicherte `name` (ein Alias für eine alte Tag-Kennung), der `tag`, für den
  er steht (null für einen Tag, den die Site nicht definiert), ob er ein `library`-Tag ist, `inline`, seine
  `attributes` (für einen Bibliothekstag typisiert und geprüft: der `type` und der `value` als Zeichenkette,
  `true`/`false` für einen Boolean, das ISO-Datum für ein Datum, der Standardwert für einen ungültigen gespeicherten
  Wert), `errors` (was an den gespeicherten Werten falsch ist) und sein `text`. Die REST-Inhalts-API liefert dieselbe
  Liste (Schemas `RichTextCustomTag` und `RichTextCustomTagAttribute`). Siehe
  [Die Custom-Tag-Bibliothek](../funktionen/6.0/custom-tag-bibliothek.md).
- `text`: reiner Text, für Such-Snippets, Meta-Beschreibungen, Sprachausgabe.
- `xml`: das gespeicherte XML, für Ihren eigenen Renderer (`@exponentialcms/richtext` zerlegt es in einen typisierten
  Baum und rendert HTML, Text oder Markdown mit Ihren eigenen Links und Einbettungen).
- `excerpt(length:)`: der Anfang des reinen Texts, an einer Wortgrenze abgeschnitten, höchstens `length` Zeichen.
- `links`: jeder `<link>` des gespeicherten XML, in der Reihenfolge des Dokuments, mit der Adresse, auf die die Site
  selbst verlinkt. Das gespeicherte XML nennt eine externe Adresse über einen Eintrag der Tabelle `ezurl`
  (`<link url_id="12">`) und Inhalte über ihre Knoten- oder Objekt-ID; `xml` allein lässt sich daher nicht mit
  funktionierenden Links rendern. `links` löst sie mit den Rechten des Lesers auf:
  - `url`: die externe Adresse von `url_id` (oder eines `href`-Attributs) wie gespeichert, als Daten: `http`,
    `https`, `mailto`, `tel` oder relativ; jedes andere Schema (`javascript:`, `data:`, `ftp:` ...) und eine
    protokollrelative Adresse (`//host`, `\\host`: ein anderer Host) ergeben `null`. Entities, auch numerische ohne
    `;`, verbergen kein Schema. Verlinken Sie mit `href`, nicht mit `url`.
  - `href`: die Adresse für den Link: `url` (eine relative als Adresse des Siteaccess, wie `ezurl` der Site sie
    bildet), oder der URL-Alias des Knotens (des Hauptknotens eines Objekts) im antwortenden Siteaccess,
    `content/view/<view>/<node>`, wenn der Link eine Ansicht nennt; `#<anchor>` wird angehängt. `null`, wenn der
    Leser den Inhalt nicht lesen darf, er nicht existiert oder die Adresse unsicher ist.
  - `nodeId`, `objectId`, `nodeRemoteId`, `objectRemoteId`: wie gespeichert, ergänzt aus dem Inhalt, wenn der Leser
    ihn lesen darf; über Inhalte, die er nicht lesen darf, nichts weiter.
  - `anchor`: der `anchor_name` des Links (schon in `href`). Ein Link nur mit Anker hat `href: "#<anchor>"`.
  - Wie überall in der API wird ein versteckter oder unsichtbarer Knoten aufgelöst, wenn die Rechte des Lesers
    (`canRead()`) es erlauben.
  - Die Purge-Tags der verlinkten Orte gehören zu den Tags der Antwort: Wird eine verlinkte Seite umbenannt, wird die
    Antwort gelöscht. Eine ID im XML, die sich nicht auflösen lässt (fehlt oder ist nicht lesbar), fügt `l<node>` oder
    `c<object>` hinzu, sodass auch ihre spätere Veröffentlichung die Antwort löscht. Eine Änderung eines
    `ezurl`-Eintrags löscht nichts: Der Kernel hat dafür keinen Purge-Tag.
  - Kosten: eine feste Zahl von Abfragen je Feld (die Adressen, jede Art Remote-ID, die Hauptknoten der Objekte, die
    Knoten, die Objekte und die URL-Aliase), unabhängig von der Zahl der Links. Höchstens 500 Links eines Feldes werden
    aufgelöst; die übrigen stehen wie gespeichert mit `href: null` in der Liste. Für die Komplexität der Abfrage zählen
    die Felder von `links` so oft wie eine Liste ohne Limit (`DefaultListLimit`).

  Geben Sie die Liste an `@exponentialcms/richtext` (`toHtml(doc, { links })`), `@exponentialcms/react`
  (`<RichText links>`) oder `@exponentialcms/vue` (`<ExpRichText :links>`) weiter; sie nehmen die Adresse eines Links
  daraus.
  Die REST-Inhalts-API gibt einem Rich-Text-Feld dieselben `links` (Schema `RichTextLink` des OpenAPI-Dokuments),
  ebenso mit den Rechten des Aufrufers aufgelöst; dort trägt die Antwort die Purge-Tags der verlinkten Orte nicht.

```graphql
{ node(urlAlias: "about") { ... on ng_landing_page { full_intro { html text excerpt(length: 160) links { url nodeId href } } } } }
```

Verwenden Sie `html`, wenn Ihr Frontend das Markup der Site zeigen darf; verwenden Sie `xml` mit Ihrem eigenen
Renderer, wenn es jedes Element selbst bestimmen muss (eine native App, ein strenges Designsystem).

### Bilder: `ezimage` → `Image`

```graphql
type Image {
  url(alias: String = "original"): String
  width(alias: String = "original"): Int
  height(alias: String = "original"): Int
  mimeType(alias: String = "original"): String
  alt: String
  variations(aliases: [String!]): [ImageVariation!]!
}
type ImageVariation { alias: String!  url: String  width: Int  height: Int  mimeType: String }
```

- Ein Alias ist jeder Alias aus `image.ini [AliasSettings] AliasList[]`; `original` ist die hochgeladene Datei. Ein
  unbekannter Alias wird mit `BAD_USER_INPUT` beantwortet („There is no image alias …“).
- `variations` ohne `aliases` listet `graphql.ini ImageAliasList[]` auf (standardmäßig `small`, `medium`, `large`).
- Aliase werden erzeugt, wenn zum ersten Mal nach ihnen gefragt wird. Die Adresse kann eine signierte
  Bei-Bedarf-Adresse sein, `https://<host>/content/image/<payload>.<signature>/<name>_<alias>.<ext>`; verwenden Sie sie
  genau so, wie sie geliefert wird.
- Verwenden Sie `width` und `height` für die Attribute `width`/`height` von `<img>`, damit die Seite nicht springt.

```graphql
{
  node(urlAlias: "recipes/power-up-smoothie") {
    ... on ng_recipe {
      image {
        alt
        small: url(alias: "small")
        medium: url(alias: "medium")
        large: url(alias: "large")
        width(alias: "large") height(alias: "large")
        variations(aliases: ["small", "medium", "large"]) { alias url width height }
      }
    }
  }
}
```

Mit dem SDK erzeugt `imageAttributes(image, 'medium', { srcSetAliases: ['medium', 'large'], sizes: '50vw' })` die
Attribute eines `<img>` mit einem `srcset` aus `variations`; siehe das Rezept
[Responsive Bilder](rezepte.md#5-responsive-bilder-mit-bildaliasen).

### Dateien: `ezbinaryfile`, `ezmedia` → `BinaryFile`

```graphql
type BinaryFile { fileName: String  mimeType: String  size: Int  url: String }
```

`url` ist die Download-Adresse des Siteaccess (`/content/download/<object>/<attribute>/file/<name>`), die die Rechte
des Lesers beim Abruf erneut prüft: Ein anonymer Besucher kann eine Datei, die die Rolle *Anonymous* nicht lesen darf,
auch mit der Adresse nicht herunterladen.

### Preise: `ezprice` → `Price`, `ezmultiprice` → `[CurrencyPrice!]!`

```graphql
type Price { price: Float  incVat: Float  exVat: Float  vatPercent: Float }
type CurrencyPrice { currency: String!  value: Float  type: Int }
```

### Links: `ezurl` → `Link`, `ngenhancedlink` → `EnhancedLink`

```graphql
type Link { url: String  text: String }
type EnhancedLink { type: String  url: String  label: String  target: String  suffix: String  rel: String  content: Content }
```

`EnhancedLink.type` ist `internal` oder `external`; bei einem internen Link ist `content` der verlinkte Inhalt, wenn
der Benutzer ihn lesen darf, und `url` seine Adresse in diesem Siteaccess, mit angehängtem `suffix` (`#part`,
`?query`). `target` gibt an, wie sich der Link öffnet (`link`, `link_new_tab`, `modal`, `embed`).

### Auswahlen: `ezselection`, `ezcountry`, `sckenhancedselection`, `ngclasslist`, `ezenum`

```graphql
type SelectionOption { id: Int!  name: String }
type Country { code: String!  name: String }
type EnumValue { element: String  value: String }
```

`ezselection` ist die Liste der gewählten Optionen (`[SelectionOption!]!`, leer, wenn keine). Die Optionen, die eine
Klasse anbietet, stehen in `contentClasses { fields { options { id name } } }`. `sckenhancedselection` und
`ngclasslist` sind Listen von Bezeichnern.

### Schlüsselwörter und Autoren: `ezkeyword` → `[String!]!`, `ezauthor` → `[Author!]!`

`Author` hat nur `name`: E-Mail-Adressen sind personenbezogene Daten und werden nicht preisgegeben.

### Beziehungen: `ezobjectrelation` → `Content`, `ezobjectrelationlist` → `[Content!]!`

Verknüpfte Inhalte an ihrem Hauptort, **nur was der Benutzer lesen darf**: Ein verknüpftes Objekt, das der Benutzer
nicht lesen darf, ist `null` (einzeln) oder fehlt (Liste). Die verknüpften Objekte einer ganzen Seite werden zusammen
gelesen (ein Bündel je Ebene der Abfrage), sodass eine Liste von 50 Artikeln mit ihren Autoren einige wenige Abfragen
kostet, nicht 50.

```graphql
{
  children(parentId: 92, classes: ["ng_article"], limit: 20) {
    nodes { name ... on ng_article { authors { name url } related_content { name url classIdentifier } } }
  }
}
```

### Die Matrix: `ezmatrix` → `Matrix`

```graphql
type Matrix { columns: [String!]!  rows: [[String]!]! }
```

`columns` sind die Spaltennamen; jede Zeile ist eine Liste von Zelltexten in Spaltenreihenfolge.

### Karten, Bewertungen, Metadaten

```graphql
type GeoLocation { latitude: Float  longitude: Float  address: String }
type Rating { average: Float  count: Int! }
type Metadata { title: String  description: String  keywords: [String!]!  priority: String  change: String  sitemapUse: Boolean  canonicalUrl: String }
```

`Rating.average` ist auf zwei Nachkommastellen gerundet und ohne Stimmen `null`. `Metadata` (xrowmetadata) ist das,
was Suchmaschinen und Sitemaps lesen; siehe das Rezept [Eine XML-Sitemap](rezepte.md#16-eine-xml-sitemap).

### Shop-Optionen: `ezoption`, `ezmultioption`, `ezrangeoption`

```graphql
type OptionList { name: String  options: [Option!]! }
type OptionGroup { name: String  options: [Option!]! }
type Option { id: Int  value: String  additionalPrice: Float }
type Range { name: String  start: Float  stop: Float  step: Float }
```

## Felder schreiben

Felder werden mit `FieldInput` geschrieben:

```graphql
input FieldInput {
  identifier: String!          # the attribute identifier
  value: String                # the value in the datatype's string format (the table above)
  format: FieldFormat = RAW    # rich text only: RAW, TEXT, HTML
  upload: Upload               # a file of a multipart request, for file fields
}
```

Regeln, die geprüft werden, bevor irgendetwas geschrieben wird (sonst `BAD_USER_INPUT`):

1. Der Bezeichner ist ein Attribut der Klasse, die das Schema zeigt (ausgeblendete Felder und Datentypen können nicht
   geschrieben werden).
2. Jeder Bezeichner höchstens einmal.
3. Datei-Datentypen (`ezimage`, `ezbinaryfile`, `ezmedia` und die Datentypen aus `FileDatatypeList[]`) nehmen
   `upload`, nie einen Pfad in `value`: Ein Pfad würde es einem Client erlauben, jede beliebige Datei des Servers zu
   importieren.
4. Andere Datentypen nehmen `value` und kein `upload`.
5. Ein anderes `format` als `RAW` nur für Rich Text (`ezxmltext`).
6. `createContent` braucht jedes Pflichtattribut; `updateContent` schreibt nur die angegebenen Felder, die anderen
   behalten ihren Wert; `translateContent` kopiert die Hauptsprache und überschreibt die angegebenen Felder.

**Rich-Text-Formate:**

| `format` | `value` | Ergebnis |
|---|---|---|
| `RAW` | das gespeicherte XML des Kernels (`<?xml ...><section ...><paragraph>...</paragraph></section>`) | unverändert gespeichert (vom Datentyp geprüft) |
| `TEXT` | reiner Text; Blöcke durch eine Leerzeile getrennt | ein Absatz je Block, Leerraum innerhalb eines Blocks zusammengefasst, Sonderzeichen maskiert |
| `HTML` | einfaches HTML: `p`, `h1`-`h6`, `strong`, `em`, `a`, `ul`, `ol`, `li`, `table` ... | vom HTML-Eingabeparser des Kernels umgewandelt (wie beim Einfügen im Editor); nicht lesbares HTML: „The HTML could not be read.“ |

Beispiele:

```graphql
mutation {
  updateContent(id: 1504, fields: [
    { identifier: "title", value: "Power-up Smoothie" }
    { identifier: "servings", value: "2" }
    { identifier: "vegan", value: "1" }
    { identifier: "publish_date", value: "1793232000" }
    { identifier: "keywords", value: "smoothie, breakfast, vegan" }
    { identifier: "related_content", value: "1483-1490" }
    { identifier: "link", value: "https://www.example.org/smoothies|More smoothies" }
    { identifier: "intro", value: "A quick start.\n\nReady in five minutes.", format: TEXT }
    { identifier: "body", value: "<h2>Steps</h2><ol><li>Blend</li><li>Serve</li></ol>", format: HTML }
  ]) { status version }
}
```

Ersetzen Sie die Bezeichner durch die Ihrer Klasse: `contentClasses(identifiers: ["ng_recipe"]) { fields { identifier
datatype required } }` listet sie auf.

**Dateien** werden in einer Multipart-Anfrage übertragen; `value` desselben `FieldInput` ist der Alternativtext
(Bilder) oder der Dateiname. Siehe [GraphQL-API-Referenz, „Uploads“](graphql-referenz.md#uploads).

## Datentypen ohne Abbildung

Ein Datentyp, den weder der Kernel noch eine Schema-Erweiterung abbildet, ist ein `String` mit der Textform des Felds
(`toString()`) und wird mit derselben Textform geschrieben (`fromString()`). Das funktioniert, ist aber untypisiert:
Bilden Sie ihn in einer Schema-Erweiterung ab, wenn Clients seine Struktur brauchen (siehe den
[Leitfaden für Maintainer, „Einen Datentyp hinzufügen“](leitfaden-fuer-maintainer.md#einen-datentyp-hinzufügen)).

## Datentypen von Schema-Erweiterungen

| Erweiterung | Datentyp | Typ |
|---|---|---|
| eztags (`expGraphQLTagsExtension`) | `eztags` | `[Tag!]!` (Schlüsselwörter in der gelesenen Übersetzung, wenn sie eine haben) |

Eine eigene Erweiterung fügt ihre Datentypen auf dieselbe Weise hinzu; der Schema-Hash ändert sich, wenn sie
hinzukommt.

## Leere Werte und null

| Datentyp | Ein leeres Feld liest sich als |
|---|---|
| Text, Zahlen, Datumswerte, `RichText`, `Image`, `BinaryFile`, `Link`, `Matrix`, `GeoLocation`, `Metadata`, `Price`, `OptionList`, `Range`, `EnhancedLink`, einzelne Beziehung | `null` |
| `ezboolean`, `ezsubtreesubscription` | `false` |
| Listen (`ezselection`, `ezkeyword`, `ezauthor`, Beziehungslisten, `ezcountry`, `ezmultioption`, `ezmultiprice`, `ezenum`, `eztags`, `sckenhancedselection`, `ngclasslist`) | `[]` |
| `ezsrrating` | `{ average: null, count: 0 }` |

Schreiben Sie `""`, um die meisten Felder zu leeren (eine Ganzzahl, eine Gleitkommazahl, ein Datum, eine Beziehung).

## Verwandte Seiten

- [GraphQL-API-Referenz](graphql-referenz.md) · [Rezepte](rezepte.md) · [Leitfaden für Maintainer](leitfaden-fuer-maintainer.md)
- Die SDK-Typen der Feldwerte: [exponentialcms-datatypes](https://github.com/se7enxweb/exponentialcms-datatypes#readme);
  Rich Text: [exponentialcms-richtext](https://github.com/se7enxweb/exponentialcms-richtext#readme)
