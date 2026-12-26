# Referenz der Custom-Tag-Definition

Das genaue Format eines Bibliothekstags in Exponential 6.0.15: die Schlüssel in `content.ini`, die Werte, die jeder
annimmt, die Templates und ihre Variablen. Schreiben Sie Kernel-Tags und Site-Tags nach dieser Seite. Die Einführung
ist die [Entwickleranleitung](../anleitungen/custom-tags-entwickler.md); was die Bibliothek ist, beschreibt die
[Funktionsseite](../funktionen/6.0/custom-tag-bibliothek.md).

## 1. Wo ein Tag liegt

| Teil | Kernel-Tag | Tag einer Site oder Erweiterung |
| --- | --- | --- |
| Definition | `settings/content.ini`: die Kennung in `[CustomTagSettings] AvailableCustomTags[]` und ein Abschnitt `[<id>]` | `extension/<ext>/settings/content.ini.append.php` (globale Einstellungen, von jedem Siteaccess gelesen) |
| Web-Template | `design/standard/templates/content/datatype/view/ezxmltags/<id>.tpl` | `extension/<ext>/design/<design>/templates/content/datatype/view/ezxmltags/<id>.tpl` |
| Ausgabe-Template | `.../ezxmltags/<output>/<id>.tpl`, Ausgabe `email`, `print`, `feed` oder `api` | dasselbe unter dem Design der Erweiterung |
| PDF-Template | `design/standard/templates/content/datatype/pdf/ezxmltags/<id>.tpl` (sonst `customtag/fallback.tpl`) | dasselbe |
| Skript | `design/standard/javascript/customtags/<id>.js` | `extension/<ext>/design/<design>/javascript/customtags/<id>.js` |
| Stylesheet | das gemeinsame `design/standard/stylesheets/customtags.css`; eine Familiendatei `customtags/<family>.css`, wenn eine Familie eigene Regeln braucht | `.../stylesheets/customtags/<name>.css` |

Schreiben Sie nie ein leeres `AvailableCustomTags[]` (ohne Wert) in eine `.append.php`: Es entfernt jeden zuvor
deklarierten Tag.

## 2. Kennungen

- **Tag-Kennung**: `^[a-z][a-z0-9_]{1,63}$`, englisch, Wörter mit `_` verbunden, ein Substantiv für das, was der Tag
  ist (`price_table`, `video_player`, `collapsible_section`). Eindeutig im ganzen Kernel; eine Site stellt ihren
  eigenen ein Präfix voran (`acme_offer`).
- **Attributname**: `^[a-z][a-z0-9_]{0,63}$`, englisch (`title`, `url`, `start`, `variant`). Verwenden Sie die
  üblichen Namen, wo sie passen: `title`, `text`, `url`, `node`, `image`, `variant`, `size`, `align`, `start`, `date`,
  `label`.
- **Alte Kennungen**: Ein Tag, der einen vorhandenen Tag ablöst, führt die alte Kennung in `Aliases[]` auf (in jeder
  Schreibweise, zum Beispiel das deutsche `Ausklappbarer_Textabschnitt`); gespeicherte Inhalte behalten sie und werden
  über den neuen Tag dargestellt.

## 3. Die Schlüssel von `[CustomTagSettings]` (pro Siteaccess)

| Schlüssel | Werte | Standard |
| --- | --- | --- |
| `AvailableCustomTags[]` | Tag-Kennungen | die Liste des Kernels |
| `IsInline[<id>]` | `true` für einen Tag innerhalb eines Absatzes | Block |
| `LibraryTagSet` | `default` (Tags mit `InDefaultSet=true`), `all`, `none` | `default` |
| `EnabledLibraryTags[]` | Tag-Kennungen, die der Auswahl hinzugefügt werden | |
| `DisabledLibraryTags[]` | Tag-Kennungen, die aus der Auswahl entfernt werden | |
| `ClassAttributeLibraryTags[<class>/<attribute>]` | `id;id`: nur diese Bibliothekstags in diesem Feld | |
| `LibraryRolePolicy` | `enabled`: Redakteure brauchen `customtag/use` (Einschränkung Tag) | `disabled` |
| `OutputContext` | `web`, `email`, `print`, `feed`, `api` | `web` |
| `SafeUrlSchemes[]` | URL-Schemata, die ein `url`-Attribut annimmt | `https`, `http`, `mailto`, `tel` |
| `ColorTokens[]` | die Werte eines `color`-Attributs | `accent`, `neutral`, `info`, `success`, `warning`, `danger` |
| `SharedStyleSheets[]` | Stylesheets, die mit jedem Bibliothekstag im Web eingebunden werden | `customtags.css` |
| `AssetPackLevel` | Stufe des ezjscore-Packers für die Assets der Tags | `2` |
| `ConsentHandlers[<kind>]` | Klasse, die `expCustomTagConsentHandler` implementiert | `video=expCustomTagConsentVideo` |
| `ConsentFrameHosts[]` | die einzigen Hosts, von denen eine Einwilligungsfassade einen Frame lädt | `www.youtube-nocookie.com`, `player.vimeo.com` |

## 4. Die Schlüssel eines Tag-Abschnitts `[<id>]`

Ein Abschnitt **mit** `Label` ist ein Bibliothekstag. Ohne `Label` wird der Tag genau wie vor 6.0.15 kompiliert, und
keiner der folgenden Schlüssel gilt.

### 4.1 Katalog

| Schlüssel | Wert | Pflicht | Hinweise |
| --- | --- | --- | --- |
| `Label` | englischer Name, Satzschreibung, höchstens 60 Zeichen | ja | Der Quelltext der übersetzten Beschriftung (§9). |
| `Description` | ein englischer Satz, höchstens 200 Zeichen, endet mit einem Punkt | ja für Kernel-Tags | Im Katalog des Editors und in der Dokumentation angezeigt. |
| `Family` | Wort in Kleinbuchstaben: `layout`, `text`, `media`, `data`, `content`, `commerce`, `marketing`, `navigation`, `social`, `form` ... | ja für Kernel-Tags | Standard `general`. |
| `Since` | die Version, die den Tag hinzugefügt hat: `6.0.15` | ja für Kernel-Tags | |
| `Icon` | ein Symbolname aus dem Symbolsatz der Administration | nein | |
| `InDefaultSet` | `true` | nein | In der kuratierten Standardauswahl. |
| `Aliases[]` | alte Kennungen | nein | Ignoriert, wenn die Site selbst einen Tag mit dieser Kennung definiert. |
| `AttributeAliases[<stored>]` | `<attribute>` | nein | Ordnet einen Attributnamen gespeicherter Inhalte dem neuen zu. |

### 4.2 Attribute

`CustomAttributes[]` listet die Attribute (beginnen Sie mit einer leeren Zeile `CustomAttributes[]`). Ein Attribut,
das nur in `AttributeType[]` genannt ist, wird ebenfalls hinzugefügt.

| Schlüssel | Wert |
| --- | --- |
| `AttributeType[<a>]` | `text` (Standard), `textarea`, `number`, `url`, `color`, `node`, `image`, `select`, `boolean`, `date`, `html` |
| `AttributeRequired[<a>]` | `true` |
| `AttributeDefault[<a>]` | ein für den Typ gültiger Wert (`CustomAttributesDefaults[<a>]` wird ebenfalls gelesen) |
| `AttributeMin[<a>]`, `AttributeMax[<a>]` | number: der Bereich; text/textarea: die Länge in Zeichen; date: `YYYY-MM-DD` |
| `AttributeOptions[<a>]` | select: `value;value;value` (Wörter in Kleinbuchstaben) |
| `AttributeValidation[<a>]` | text/url: ein PCRE-Muster ohne Begrenzer, gegen den ganzen Wert geprüft |
| `AttributeSchemes[<a>]` | url: `https;mailto` (Standard `SafeUrlSchemes[]`) |
| `AttributeLabel[<a>]` | englische Feldbeschriftung (§9) |

Was jeder Typ annimmt und dem Template übergibt:

| Typ | Gültiger gespeicherter Wert | `$customtag.value.<a>` | `$customtag.attr.<a>` |
| --- | --- | --- | --- |
| `text`, `textarea` | beliebiger Text innerhalb der Länge min/max und des Musters | Zeichenkette | HTML-maskiert |
| `number` | eine Dezimalzahl innerhalb min/max | int oder float | die Zahl |
| `url` | ein erlaubtes Schema oder eine relative Adresse; nie `javascript:`, `data:`, `//host`, Steuerzeichen | Zeichenkette | maskiert, leer, wenn nicht erlaubt |
| `color` | einer der Werte aus `ColorTokens[]` | Zeichenkette | ein für CSS-Klassen sicheres Token |
| `node`, `image` | eine Knoten-ID (positive ganze Zahl) | int | die ID |
| `select` | eine der Optionen (exakt) | Zeichenkette | maskiert |
| `boolean` | `true`, `false`, `1`, `0`, `yes`, `no`, `on`, `off` | bool | `1` oder leer |
| `date` | `YYYY-MM-DD` innerhalb min/max | `hash( iso, timestamp )` | das ISO-Datum |
| `html` | beliebiges HTML (nur von Benutzern mit `customtag/trusted` gespeichert und nur in einem Tag mit `Trusted=true`) | Zeichenkette | roh in einem vertrauenswürdigen Tag, sonst maskiert |

Ein ungültiger gespeicherter Wert wird als Standardwert (oder leer) dargestellt und in `$customtag.errors` aufgeführt;
das Speichern von Inhalten mit einem ungültigen Wert wird mit einer Meldung abgelehnt, die Tag und Attribut nennt.

### 4.3 Struktur

| Schlüssel | Wert | Standard |
| --- | --- | --- |
| `Contains` | `any`, `block` (Absätze, Listen, Tabellen, Block-Tags), `inline` (Text und Inline-Tags), `text` (nur Text), `none` (leer) | `any` |
| `AllowedChildren[]` | die einzigen Kennungen von Custom Tags, die darin erlaubt sind | alle |
| `IsInline[<id>]` in `[CustomTagSettings]` | `true` für einen Inline-Tag | Block |

### 4.4 Verhalten und Assets

| Schlüssel | Wert | Hinweise |
| --- | --- | --- |
| `Trusted` | `true` | Nötig für `html`-Attribute; zum Speichern ist `customtag/trusted` nötig. Nur verwenden, wo es keinen anderen Weg gibt. |
| `Interactive` | `true` | Braucht JavaScript. E-Mail und Druck verwenden das Template unter `email/`/`print/` oder die gemeinsame Ersatzform. |
| `JavaScript[]` | `customtags/<id>.js` (unter `javascript/` eines Designs) | Vanilla, ohne jQuery, `<script type="module">`, einmal pro Text, nur im Web. |
| `StyleSheets[]` | `customtags/<name>.css` (unter `stylesheets/`) | Zusätzlich zu `SharedStyleSheets[]`, nur im Web. |
| `Consent` | eine Art aus `ConsentHandlers[]`: `video` | Der Tag stellt die Einwilligungsfassade dar; ergänzen Sie `JavaScript[]=customtags/exp-consent-facade.js`. |

### 4.5 Ausgaben, schema.org und Suche

| Schlüssel | Wert |
| --- | --- |
| `Outputs[]` | die Ausgaben mit eigenem Template: `email`, `print`, `feed`, `api` |
| `SchemaType` | ein schema.org-Typ, `^[A-Z][A-Za-z]+$`: `VideoObject`, `Product`, `Event`, `FAQPage` ... |
| `SchemaProperty[<property>]` | die Quelle: ein Attributname, `@content` (der Text des Tags), `@link` oder `@frame` (die Adressen der Einwilligungsfassade) |
| `SearchText[]` | Attribute, deren Werte der Suchindex zusätzlich zum Text erhält |

## 5. Die Wahl des Templates

Für einen Bibliothekstag im Ausgabekontext `c`:

1. `ezxmltags/<c>/<id>.tpl`, wenn `c` in `Outputs[]` steht;
2. sonst `ezxmltags/customtag/fallback.tpl`, wenn der Tag `Interactive=true` ist und `c` `email` oder `print` ist;
3. sonst `ezxmltags/<id>.tpl`.

Der PDF-Export (Kontext `print`) verwendet `pdf/ezxmltags/<id>.tpl` und für einen Bibliothekstag ohne eigenes
Template `pdf/ezxmltags/customtag/fallback.tpl`.

## 6. Template-Variablen

| Variable | Inhalt |
| --- | --- |
| `$content` | das dargestellte Innere des Tags |
| `$customtag.name` | der gespeicherte Name (maskiert) |
| `$customtag.tag` | die Tag-Kennung |
| `$customtag.alias` | wahr, wenn der gespeicherte Name ein Alias ist |
| `$customtag.label`, `$customtag.family` | aus der Definition |
| `$customtag.context` | `web`, `email`, `print`, `feed`, `api` |
| `$customtag.attr.<a>` | maskierte, ausgabefertige Werte (§4.2) |
| `$customtag.value.<a>` | typisierte Werte; mit `|wash` ausgeben |
| `$customtag.errors` | Liste der Probleme mit den gespeicherten Werten |
| `$customtag.id` | `exp-tag-<id>-<n>`, eindeutig im Text |
| `$customtag.assets` | Stylesheet- und Skript-Links, nur im Web, einmal pro Text: zuletzt ausgeben |
| `$customtag.jsonld` | der Block `<script type="application/ld+json">`, nur im Web |
| `$customtag.consent` | `provider`, `provider_name`, `frame`, `link` (maskiert) oder false |
| `$customtag.interactive` | wahr für einen interaktiven Tag |
| jedes gespeicherte Attribut unter seinem Namen, `$align` | wie vor 6.0.15, unmaskiert: in Bibliotheks-Templates nicht verwenden |

## 7. Die gemeinsamen Basis-Templates

| Template | Verwendung |
| --- | --- |
| `ezxmltags/customtag/consent.tpl` | Die Einwilligungsfassade. Das Web-Template eines Einwilligungs-Tags ist `{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' content=$content customtag=$customtag}`. |
| `ezxmltags/customtag/fallback.tpl` | Die statische Form eines interaktiven Tags (ein Link zum Inhalt oder sein Titel, dann der Text). |

## 8. Template-Regeln für jeden Tag

- Das Wurzelelement trägt `class="exp-tag exp-tag-<id-with-dashes>"` und `data-exp-tag="<id>"`; Modifikatoren als
  `exp-tag-<name>--<value>` nur aus Werten von `select` oder `color`.
- Native, barrierefreie Elemente (`<details>`, `<aside role="note">`, `<figure>`, `<table>` mit Kopfzellen); eine
  Überschrift oder ein Titel, verbunden mit `aria-labelledby="{$customtag.id}"`, wo ein Landmark einen Namen braucht;
  WCAG 2.2 AA.
- Geben Sie nur `$customtag.attr` aus; `$customtag.value` nur über `|wash`. Kein `<style>`, kein `style=""`, keine
  Inline-Event-Handler, kein `<script>` außer über `JavaScript[]`.
- Beenden Sie das Web-Template mit `{$customtag.assets}` (und `{$customtag.jsonld}`, wenn der Tag `SchemaType` hat).
- E-Mail-Templates: Tabellen oder einfache Blöcke, kein Skript, keine Bedeutung, die von CSS-Klassen abhängt.
- Styles verwenden die Design-Tokens (`--exp-tag-*` mit Rückgriff auf `--exp-color-*`), funktionieren im hellen und
  dunklen Modus und respektieren `prefers-reduced-motion`.
- Skripte finden ihre Tags über `data-exp-tag`, ergänzen nur, und der Tag ist auch ohne sie gut lesbar.

## 9. Übersetzungen

`Label`, `Description` und `AttributeLabel[]` sind englische Quelltexte. Ihre Übersetzungen kommen in die Kataloge
(`share/translations/<locale>/translation.ts`) im Kontext `content/customtags`, mit dem englischen Text als Quelle.
Schreiben Sie sie so, dass ein maschineller Entwurf und eine Glossarprüfung sie übersetzen können: kurz, wörtlich,
ohne Redewendungen.

## 10. Ein vollständiges Beispiel

```ini
[CustomTagSettings]
AvailableCustomTags[]=price_table

[price_table]
Label=Price table
Description=A table of plans with their prices and a call to action.
Family=commerce
Since=6.0.15
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=currency
CustomAttributes[]=highlight
CustomAttributes[]=url
AttributeType[title]=text
AttributeMax[title]=120
AttributeType[currency]=select
AttributeOptions[currency]=eur;usd;gbp;chf
AttributeDefault[currency]=eur
AttributeType[highlight]=number
AttributeMin[highlight]=1
AttributeMax[highlight]=6
AttributeType[url]=url
Contains=block
SchemaType=Offer
SchemaProperty[]
SchemaProperty[name]=title
SchemaProperty[url]=url
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

`ezxmltags/price_table.tpl`:

```smarty
<section class="exp-tag exp-tag-price-table" data-exp-tag="price_table"{if $customtag.attr.title} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title}<h3 id="{$customtag.id}" class="exp-tag-price-table__title">{$customtag.attr.title}</h3>{/if}
{$content}
{if $customtag.attr.url}<p><a class="exp-tag-price-table__action" href="{$customtag.attr.url}">{'Choose a plan'|i18n( 'design/standard/content/datatype/customtag' )}</a></p>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
```

## 11. Prüfungen, die ein Tag bestehen muss

- Der Abschnitt kompiliert (`expCustomTagRegistry::fromBlocks()` liefert `isLibrary() === true`), und der
  Standardwert jedes Attributs besteht dessen eigenes `validate()`.
- Der Tag wird mit seinen Standardwerten und mit feindlichen Werten (`<script>`, `"`, `javascript:`) im Web und in
  jeder Ausgabe aus `Outputs[]` (und in E-Mail, wenn er interaktiv ist) über `eZXHTMLXMLOutput` dargestellt, ohne
  unmaskierten Wert.
- Der generierte Darstellungstest des Kernels deckt jeden Bibliothekstag aus `settings/content.ini` ab:
  `tests/tests/kernel/classes/customtags/expCustomTagLibraryRenderTest.php`.
