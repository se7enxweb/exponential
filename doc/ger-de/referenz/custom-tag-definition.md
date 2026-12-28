# Referenz der Custom-Tag-Definition

Das genaue Format eines Bibliothekstags in Exponential 6.0.15: die Schlüssel in `content.ini`, die Werte, die jeder
annimmt, die Templates und ihre Variablen. Schreiben Sie Kernel-Tags und Site-Tags nach dieser Seite. Die Einführung
ist die [Entwickleranleitung](../anleitungen/custom-tags-entwickler.md); was die Bibliothek ist, beschreibt die
[Funktionsseite](../funktionen/6.0/custom-tag-bibliothek.md). Die Tags der Kernel-Bibliothek, Familie für Familie:
[Handel und Marketing](custom-tags/handel/README.md),
[Medien](custom-tags/medien/index.md).

Wie ein Tag im gespeicherten Rich Text aussieht, wie er von Hand geschrieben und wie er mit dem Online-Editor
eingefügt wird: [§12](#12-die-gespeicherte-form-ezxml), [§13](#13-einen-tag-von-hand-schreiben) und
[§14](#14-einen-tag-mit-dem-online-editor-einfügen). Jede Tag-Seite folgt [§15](#15-einen-tag-dokumentieren); die
drei Tags von 6.0.15 sind so in [den Custom Tags](../customtags/README.md) dokumentiert.

## 1. Wo ein Tag liegt

| Teil | Kernel-Tag | Tag einer Site oder Erweiterung |
| --- | --- | --- |
| Definition | `settings/content.ini`: die Kennung in `[CustomTagSettings] AvailableCustomTags[]` und ein Abschnitt `[<id>]` | `extension/<ext>/settings/content.ini.append.php` (globale Einstellungen, von jedem Siteaccess gelesen) |
| Web-Template | `design/standard/templates/content/datatype/view/ezxmltags/<id>.tpl` | `extension/<ext>/design/<design>/templates/content/datatype/view/ezxmltags/<id>.tpl` |
| Ausgabe-Template | `.../ezxmltags/<output>/<id>.tpl`, Ausgabe `email`, `print`, `feed` oder `api` | dasselbe unter dem Design der Erweiterung |
| PDF-Template | `design/standard/templates/content/datatype/pdf/ezxmltags/<id>.tpl` (sonst `customtag/fallback.tpl`) | dasselbe |
| Skript | `design/standard/javascript/customtags/<id>.js` | `extension/<ext>/design/<design>/javascript/customtags/<id>.js` |
| Stylesheet | das gemeinsame `design/standard/stylesheets/customtags.css`; eine Familiendatei `customtags/<family>.css`, wenn eine Familie eigene Regeln braucht | `.../stylesheets/customtags/<name>.css` |
| Übersetzungen | `share/translations-customtags/<locale>/translation.ts` (§9) | `extension/<ext>/translations-customtags/<locale>/translation.ts` |

Schreiben Sie nie ein leeres `AvailableCustomTags[]` (ohne Wert) in eine `.append.php`: Es entfernt jeden zuvor
deklarierten Tag.

## 2. Kennungen

- **Tag-Kennung**: `^[a-z][a-z0-9_]{1,63}$`, englisch, Wörter mit `_` verbunden, ein Substantiv für das, was der Tag
  ist (`price_table`, `video_player`, `collapsible_section`). Eindeutig im ganzen Kernel; eine Site stellt ihren
  eigenen ein Präfix voran (`acme_offer`).
- **Attributname**: `^[a-z][a-z0-9_]{0,63}$`, englisch (`title`, `url`, `start`, `variant`). Verwenden Sie die
  üblichen Namen, wo sie passen: `title`, `text`, `url`, `node`, `image`, `variant`, `size`, `start`, `date`, `label`.
- **Reservierte Namen**: `align` und `class` sind Attribute des `<custom>`-Elements selbst (ohne das Präfix `custom:`
  gespeichert) und nie typisierte Attribute eines Tags; der Compiler überspringt sie. Ein Tag, der eine Platzierung
  braucht, verwendet `position` oder `variant`. Die Umwandlung von Rich Text in andere Formate (darunter der
  DocBook-Rich-Text der Platform) behält oder ändert `align` nach eigenen Regeln, daher würde ein typisiertes Attribut
  dieses Namens eine Umwandlung nicht überstehen.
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
| `LibraryRolePolicy` | `enabled`: Redakteure brauchen `customtag/use` (Einschränkungen Tag, Section, Subtree) | `disabled` |
| `OutputContext` | `web`, `email`, `print`, `feed`, `api` | `web` |
| `SafeUrlSchemes[]` | URL-Schemata, die ein `url`-Attribut annimmt | `https`, `http`, `mailto`, `tel` |
| `ColorTokens[]` | die Werte eines `color`-Attributs | `accent`, `neutral`, `info`, `success`, `warning`, `danger` |
| `SharedStyleSheets[]` | Stylesheets, die mit jedem Bibliothekstag im Web eingebunden werden | `customtags.css` |
| `AssetPackLevel` | Stufe des ezjscore-Packers für die Assets der Tags | `2` |
| `ConsentHandlers[<kind>]` | Klasse, die `expCustomTagConsentHandler` implementiert | `video=expCustomTagConsentVideo`, `embed=expCustomTagConsentEmbed`, `frame=expCustomTagConsentFrame`, `map=expCustomTagConsentMap`, `route=expCustomTagConsentRoute`, `street_view=expCustomTagConsentStreetView`, `weather=expCustomTagConsentWeather` |
| `ConsentFrameHosts[]` | die einzigen Hosts, von denen eine Einwilligungsfassade einen Frame lädt | `www.youtube-nocookie.com`, `player.vimeo.com` und die Hosts der Anbieter der Familie Medien (auf der Seite jedes Tags genannt) |
| `AttributeTypeHandlers[<type>]` | Klasse, die `expCustomTagAttributeType` implementiert: ein Attributtyp aus einer Erweiterung (§4.2) | |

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
| `Icon` | der Name einer Datei in `share/icons/bootstrap-icons/svg/` ohne `.svg` (Bootstrap Icons); der Katalog des Editors zeigt das Symbol, bei einem Namen, den der Satz nicht hat, das neutrale `tag` | nein | `tag` |
| `InDefaultSet` | `true` | nein | In der kuratierten Standardauswahl. |
| `Aliases[]` | alte Kennungen | nein | Ignoriert, wenn die Site selbst einen Tag mit dieser Kennung definiert. |
| `AttributeAliases[<stored>]` | `<attribute>` | nein | Ordnet einen Attributnamen gespeicherter Inhalte dem neuen zu. |

### 4.2 Attribute

`CustomAttributes[]` listet die Attribute (beginnen Sie mit einer leeren Zeile `CustomAttributes[]`). Ein Attribut,
das nur in `AttributeType[]` genannt ist, wird ebenfalls hinzugefügt.

| Schlüssel | Wert |
| --- | --- |
| `AttributeType[<a>]` | `text` (Standard), `textarea`, `number`, `url`, `color`, `node`, `image`, `select`, `boolean`, `date`, `html` oder ein Typ aus `AttributeTypeHandlers[]` |
| `AttributeRequired[<a>]` | `true` |
| `AttributeDefault[<a>]` | ein für den Typ gültiger Wert (`CustomAttributesDefaults[<a>]` wird ebenfalls gelesen) |
| `AttributeMin[<a>]`, `AttributeMax[<a>]` | number: der Bereich; text/textarea: die Länge in Zeichen; date: `YYYY-MM-DD` |
| `AttributeOptions[<a>]` | select: `value;value;value` (Wörter in Kleinbuchstaben) |
| `AttributeValidation[<a>]` | text/url: ein PCRE-Muster ohne Begrenzer, gegen den ganzen Wert geprüft |
| `AttributeSchemes[<a>]` | url: `https;mailto` (Standard `SafeUrlSchemes[]`) |
| `AttributeLabel[<a>]` | englische Feldbeschriftung (§9) |
| `AttributeOptionLabel[<a>/<value>]` | select: die englische Beschriftung einer Option, übersetzt in der Auswahlliste des Editors gezeigt (§9); ohne sie der Wert |
| `AttributeExample[<a>]` | der Wert, den eine Vorschau zeigt, bis einer eingegeben ist (die Daten eines Diagramms, eine Adresse des passenden Dienstes); ohne ihn der Standardwert oder ein Beispiel des Typs. Bei einem Datum auch ein Abstand von heute wie `+30 days`. Ein leeres Beispiel lässt ein optionales Attribut weg. Wird nie gespeichert |

**Attributtypen aus Erweiterungen.** `[CustomTagSettings] AttributeTypeHandlers[<type>]=<class>` fügt einen Typ hinzu;
die Klasse implementiert `expCustomTagAttributeType` (`validate()`, `normalize()`, `canonical()`, `printable()` und
`editorType()`, jeweils mit dem Attribut samt Pflicht, Standardwert, Minimum, Maximum, Optionen, Muster und Schemata).
Ein Typname besteht aus Kleinbuchstaben, Ziffern und `_`; die elf eingebauten Typen lassen sich nicht ersetzen, und ein
unbekannter Typ ist `text`.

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
| `date` | `YYYY-MM-DD` innerhalb min/max | `hash( iso, timestamp )`; der Zeitstempel ist der Beginn des Tages in der Zeitzone der Site, `l10n` gibt also den eingegebenen Tag aus | das ISO-Datum |
| `html` | beliebiges HTML (nur von Benutzern mit `customtag/trusted` gespeichert und nur in einem Tag mit `Trusted=true`) | Zeichenkette | roh in einem vertrauenswürdigen Tag, sonst maskiert |

Ein ungültiger gespeicherter Wert wird als Standardwert (oder leer) dargestellt und in `$customtag.errors` aufgeführt;
das Speichern eines neuen oder geänderten Tags mit einem ungültigen Wert wird mit einer Meldung abgelehnt, die Tag,
Position und Attribut nennt (§13). Ein Tag, den der gespeicherte Text bereits unverändert enthält, bleibt, wie er ist
(§12).

**Kanonische Werte.** Ein neuer oder geänderter Wert wird in seiner kanonischen Form gespeichert: `boolean` als `true`
oder `false`, `number` als einfache Dezimalzahl (`30`, `2.5`), `date` als `YYYY-MM-DD`, `node` und `image` als reine
ID. Gespeicherte Texte behalten ihre Form; jede ältere Form (`yes`, `on`, `1`, `030`) wird weiter gelesen.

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
| `Consent` | eine Art aus `ConsentHandlers[]`: `video`, `embed` (Attribute `provider` und `url`, ein Anbieter aus `expCustomTagMediaProviders`), `frame` (`url`, eine beliebige Seite auf einem erlaubten Host), `map`, `route`, `street_view`, `weather` (`latitude`, `longitude` und die eigenen Attribute der Art) | Der Tag stellt die Einwilligungsfassade dar; ergänzen Sie `JavaScript[]=customtags/exp-consent-facade.js`. |
| `DataProvider` | eine Klasse, die `expCustomTagDataProvider` implementiert | Ihr `provide( $definition, $values, $context )` liefert `$customtag.data`: Daten über die Attribute des Tags hinaus (der Name eines Knotens, ein Preis). Sie holt nur, was der aktuelle Benutzer lesen darf, und liefert reine Daten, nie Markup; das Ergebnis wird mit dem dargestellten Text gecacht. |

### 4.5 Ausgaben, schema.org und Suche

| Schlüssel | Wert |
| --- | --- |
| `Outputs[]` | die Ausgaben mit eigenem Template: `email`, `print`, `feed`, `api` |
| `SchemaType` | ein schema.org-Typ, `^[A-Z][A-Za-z]+$`: `VideoObject`, `Product`, `Event`, `FAQPage` ... |
| `SchemaProperty[<property>]` | die Quelle: ein Attributname, `@content` (der Text des Tags), `@link` oder `@frame` (die Adressen der Einwilligungsfassade) |
| `SearchText[]` | Attribute, deren Werte der Suchindex zusätzlich zum Text erhält |

### 4.6 Formulare der Editoren

Nur vom [Custom-Tag-Katalog der Editoren](../funktionen/6.0/custom-tag-editoren.md) gelesen:

| Schlüssel | Wert |
| --- | --- |
| `AttributeHelp[<a>]` | ein englischer Satz unter dem Feld des Attributs (übersetzt, Kontext `content/customtags`) |

Der Katalog zeigt eine Option ohne `AttributeOptionLabel[]` als ihren Wert in Worten (`left_side`: „Left side“). Sein
Bedienelement für jeden Typ steht auf der [Seite des Katalogs](../funktionen/6.0/custom-tag-editoren.md#ein-bedienelement-je-attributtyp).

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
| `$customtag.label`, `$customtag.family` | aus der Definition; die Beschriftung übersetzt (§9) |
| `$customtag.context` | `web`, `email`, `print`, `feed`, `api` |
| `$customtag.attr.<a>` | maskierte, ausgabefertige Werte (§4.2) |
| `$customtag.value.<a>` | typisierte Werte; mit `|wash` ausgeben |
| `$customtag.errors` | Liste der Probleme mit den gespeicherten Werten |
| `$customtag.id` | `exp-tag-<id>-<n>`, eindeutig im Text |
| `$customtag.assets` | Stylesheet- und Skript-Links, nur im Web, einmal pro Text: zuletzt ausgeben |
| `$customtag.jsonld` | der Block `<script type="application/ld+json">`, nur im Web |
| `$customtag.consent` | `provider`, `provider_name`, `frame`, `link` (maskiert) oder false |
| `$customtag.interactive` | wahr für einen interaktiven Tag |
| `$customtag.consent_unavailable` | der übersetzte Text, wenn der Inhalt eines Einwilligungs-Tags nicht gezeigt werden kann |
| `$customtag.data` | die Daten des `DataProvider` des Tags (ohne einen ein leerer Hash); mit `|wash` ausgeben |
| jedes gespeicherte Attribut unter seinem Namen, `$align` | wie vor 6.0.15, unmaskiert: in Bibliotheks-Templates nicht verwenden |

## 7. Die gemeinsamen Basis-Templates

| Template | Verwendung |
| --- | --- |
| `ezxmltags/customtag/consent.tpl` | Die Einwilligungsfassade. Das Web-Template eines Einwilligungs-Tags ist `{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' content=$content customtag=$customtag}`. |
| `ezxmltags/customtag/fallback.tpl` | Die statische Form eines interaktiven Tags (ein Link zum Inhalt oder sein Titel, dann der Text). |
| `ezxmltags/customtag/media_email_link.tpl` | Die E-Mail-Form eines Einwilligungs- oder Player-Tags der Familie Medien: Vorschaubild (Attribut `poster`) und Titel als Links. |
| `ezxmltags/customtag/media_email_images.tpl`, `media_email_files.tpl` | Die E-Mail-Form von Bildsammlungen (das erste Bild und die Anzahl) und von Playern (jede Datei als Link). |
| `ezxmltags/customtag/media_license.tpl`, `media_file_row.tpl`, `media_labels.tpl` | Eine Lizenz mit Link; eine Datei mit Typ und Größe; die Beschriftungen, die die Medien-Skripte lesen. |

Medien aus der Mediathek werden mit den Fetch-Funktionen des Moduls `customtag` gelesen, nie mit
`fetch( 'content', ... )`: Sie liefern nur, was die aktuelle Leserin oder der aktuelle Leser sehen darf, und ohne
Datenbankverbindung false oder eine leere Liste (der Render-Test hat keine).

| Fetch | Parameter | Ergebnis |
| --- | --- | --- |
| `fetch( 'customtag', 'media_image', hash( 'node_id', $id, 'alias', 'large' ) )` | ein Bildknoten; Alias `reference`, `small`, `tiny`, `medium`, `large` oder `original` | `url`, `width`, `height`, `full_url`, `alt`, `name`, `node_url` oder false |
| `fetch( 'customtag', 'media_images', hash( 'parent_node_id', $id, 'alias', 'medium', 'limit', 24 ) )` | der Ordner; höchstens 100 | eine Liste davon, in der Sortierung des Ordners |
| `fetch( 'customtag', 'media_file', hash( 'node_id', $id ) )` | ein Datei-, Video- oder Audioknoten | `url` (der Download), `name`, `filename`, `mime`, `size`, `node_url`, `poster` oder false |
| `fetch( 'customtag', 'media_files', hash( 'parent_node_id', $id, 'kind', 'audio', 'limit', 50 ) )` | Art `audio`, `video`, `image`, `pdf` oder leer für alle | eine Liste davon |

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

`Label`, `Description`, `AttributeLabel[]` und `AttributeOptionLabel[]` sind englische Quelltexte im Kontext
`content/customtags`. Schreiben Sie sie so, dass ein maschineller Entwurf und eine Glossarprüfung sie übersetzen
können: kurz, wörtlich, ohne Redewendungen. Derselbe Text in vielen Tags (`Title`, `Heading`) ist eine Meldung und wird
einmal übersetzt.

Eine Option ohne `AttributeOptionLabel[]` erscheint als ihr Wert in Worten (`not_print`: `Not print`), und dieser Text
wird im selben Kontext nachgeschlagen. `exp:customtag:strings` sammelt ihn wie eine Beschriftung. Ein Name, der in
Worten schlecht lesbar ist (`rss_com`: `Rss com`), bekommt besser ein `AttributeOptionLabel[]`.

**Ein Text, zwei Bedeutungen.** `To` beendet in einem Tag einen Zeitraum und nennt in einem anderen, an wen ein Memo
geht. Eine Sprache, die dafür zwei Wörter braucht, fügt eine zweite Meldung mit einem `<comment>` hinzu, der die Stelle
nennt: `<tag>` für die Bezeichnung eines Tags, `<tag>/<attribut>` für die eines Attributs und
`<tag>/<attribut>/<option>` für die einer Option. Sie gilt dort; überall sonst gilt die Meldung ohne Kommentar.

```xml
<message>
    <source>To</source>
    <comment>memo_header/to</comment>
    <translation>An</translation>
</message>
```

**Sie haben einen eigenen Katalog.** Die Übersetzungen stehen in `share/translations-customtags/<locale>/translation.ts`,
eine Datei je Sprache der Administration (dieselben Locale-Codes wie in `share/translations/`), nie im Katalog der
Administration `share/translations/<locale>/translation.ts`: Eine Bibliothek aus Zehntausenden Tags würde diesen Katalog
zehnmal so groß machen, und `ezlupdate` würde die Texte als veraltet markieren, weil kein Template sie enthält. Eine
Erweiterung liefert die Übersetzungen ihrer Tags in `extension/<ext>/translations-customtags/<locale>/translation.ts`
mit (gelesen, wenn die Erweiterung in `site.ini [RegionalSettings] TranslationExtensions[]` steht).
`expCustomTagTranslations` liest den Katalog der aktuellen Sprache nur dort, wo ein Tag angeboten oder dargestellt wird,
übersetzt ihn in ein PHP-Array unter `var/cache/customtags/translations/` (neu, wenn sich eine Katalogdatei ändert) und
greift sonst auf die normalen Kataloge zurück, sodass eine Übersetzung, die eine Site dort führt, weiter gilt.

**Die Texte der Templates stehen im selben Katalog.** Ein Text, den das Template eines Tags selbst schreibt, verwendet
den Kontext `design/standard/content/datatype/customtag`:

```smarty
{'Choose a plan'|i18n( 'design/standard/content/datatype/customtag' )}
{'%1 left in stock'|i18n( 'design/standard/content/datatype/customtag', , array( $customtag.attr.count ) )}
```

Der Operator `i18n` und `ezpI18n::tr()` suchen einen solchen Text in dieser Reihenfolge, in jeder Ausgabe (Web, E-Mail,
Druck, API):

1. im Tag-Katalog der aktuellen Sprache: dem des Kernels, dann denen der Erweiterungen, deren Text gewinnt. Eine Locale
   ohne Tag-Katalog folgt den Ausweichsprachen (`i18n.ini [TranslationSettings]`), wie in der Administration;
2. in den normalen Katalogen (`share/translations/`, `translations/` einer Erweiterung);
3. sonst gilt der englische Text des Templates.

Gesammelt werden nur wörtliche Texte: Schreiben Sie Text und Kontext in einfachen Anführungszeichen, nicht in Variablen.
Die Texte gehören nie nach `share/translations/`: Ein Test schlägt fehl, wenn dort einer steht, denn jeder würde alle
Sprachen der Administration unvollständig machen. Vor dem Merge braucht ein Text Englisch (`eng-US`, `untranslated`) und
Deutsch (`ger-DE`) im Tag-Katalog; die anderen Sprachen dürfen folgen und zeigen bis dahin den englischen Text.

Die Namen von Optionen ohne `AttributeOptionLabel[]` sind in 101 Sprachen übersetzt; in den anderen 54, darunter
Obersorbisch, Yoruba, Zulu und Tibetisch, bleiben sie bis auf Namen von Diensten und Formaten englisch, und eine
Übersetzung von jemandem, der die Sprache spricht, ist als Pull Request willkommen (die Arbeitslisten von `export`
weiter unten sind der Anfang).

**Übersetzungen neuer Tags hinzufügen.** `exp:customtag:strings` sammelt alle Texte der Bibliothekstags aus
`content.ini` und alle Texte ihrer Templates, jeden mit seinem Kontext; `exp:i18n:draft` übersetzt sie in jeden Katalog und prüft jede Übersetzung mit den Regeln der
ausgelieferten Kataloge:

```bash
./console exp:customtag:strings --family=media --output=var/tmp/customtags/media.json
./console exp:i18n:draft translate -s admin --input=var/tmp/customtags/media.json --catalogue=share/translations-customtags
./console exp:i18n:draft status --input=var/tmp/customtags/media.json --catalogue=share/translations-customtags --check
```

- Die Eingabedatei (`var/tmp/customtags/<family>.json`) wird bei jedem Lauf aus `content.ini` und den Templates
  erzeugt und nie committet; diese sind die Quelle.
- Die Kataloge (`share/translations-customtags/*/translation.ts`) werden mit den Tags im selben Pull Request
  committet, mindestens Englisch und Deutsch: `status --check --locale=eng-US,ger-DE` muss vor dem Push mit 0 enden.
- Ohne maschinelle Engine schreibt `export --out=var/tmp/customtags/drafts` Arbeitslisten für Übersetzer, und `import`
  liest sie nach denselben Prüfungen wieder ein.

Kompilierte Templates enthalten ihre übersetzten Texte: Leeren Sie nach einer Änderung an einem Katalog auch den
Template-Cache (`php bin/php/ezcache.php --clear-tag=template --allow-root-user`).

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
- Die Eingabeprüfungen aus §13 gelten: Ein fehlender Pflichtwert, ein Wert des falschen Typs und ein unbekanntes
  Attribut werden für einen neuen Tag abgelehnt, und ein gespeicherter Tag bleibt unverändert.
- Die Galerieseite seiner Familie besteht die WCAG-2.2-AA-Regeln von axe-core hell und dunkel, `Label`,
  `Description` und `AttributeLabel[]` sind in jeder geforderten Sprache übersetzt, und die Bibliothek besteht
  weiterhin den 45.000-Tag-Rauchtest. Die CI führt all das in einem eigenen Workflow aus, bei einem Pull Request für
  die geänderten Familien und jede Nacht für die ganze Bibliothek: siehe
  [Die Custom-Tag-Bibliothek in der CI](../funktionen/6.0/custom-tag-bibliothek-ci.md).

## 12. Die gespeicherte Form (ezxml)

Rich Text (der Datentyp `ezxmltext`) speichert einen Custom Tag als `<custom>`-Element. Sein Name steht in `name`;
seine Attribute stehen im Namensraum `http://ez.no/namespaces/ezpublish3/custom/` mit dem Präfix `custom:`. `align` und
`class` sind Attribute des Elements selbst, ohne Präfix. Das Wurzelelement deklariert den Namensraum:

```xml
<?xml version="1.0" encoding="utf-8"?>
<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">
  <paragraph><custom name="callout" custom:variant="warning" custom:title="Before you start"><paragraph>Back up the database first.</paragraph></custom></paragraph>
</section>
```

- **Block-Tag** (ohne `IsInline`): Das Element steht in einem eigenen Absatz und enthält Absätze, Listen, Tabellen und
  andere Block-Tags.
- **Inline-Tag** (`IsInline[<id>]=true`): Das Element steht innerhalb eines Absatzes, um Text herum:
  `<paragraph>H<custom name="sub">2</custom>O</paragraph>`.
- **Verschachtelte Tags**: Ein Block-Tag enthält einen weiteren Custom Tag in seinem eigenen Absatz:

  ```xml
  <paragraph><custom name="collapsible_section" custom:title="Details"><paragraph><custom name="callout" custom:variant="tip"><paragraph>Use the search.</paragraph></custom></paragraph></custom></paragraph>
  ```

- **Aliase**: Eine gespeicherte alte Kennung bleibt, wie sie ist; sie wird über ihren Bibliothekstag dargestellt, mit
  ihren alten Attributnamen (`AttributeAliases[]`). `<custom name="Ausklappbarer_Textabschnitt" custom:Name="Öffnungszeiten">`
  wird als `collapsible_section` mit dem Titel „Öffnungszeiten“ dargestellt. Die API liefert `name` (gespeichert) und
  `tag` (kanonisch). Ein Alias passt nur exakt, einschließlich Groß- und Kleinschreibung; eine Site, die die alte
  Kennung selbst definiert, behält ihren eigenen Tag.
- **Gespeicherte Inhalte werden nie umgeschrieben.** Das Lesen eines Textes ändert nichts. Wird er erneut gespeichert,
  bleibt jeder Bibliothekstag, den er bereits enthielt, unverändert, mit jedem Attribut, auch einem, das die Definition
  nicht mehr führt, auch ein vertrauenswürdiger Tag, den ein Redakteur ohne `customtag/trusted` speichert, auch ein Tag,
  der nicht mehr angeboten wird. Nur neue oder geänderte Tags werden geprüft.

## 13. Einen Tag von Hand schreiben

Die vereinfachte XML-Eingabe nimmt Rich Text als geschriebenes XML an: in Importen und Paketen, in den REST- und
GraphQL-Content-APIs, in `exp:content`-Skripten und in `eZContentObjectAttribute::fromString()`. Schreiben Sie die
Attribute **ohne** das Präfix `custom:`; der Eingabeparser prüft sie gegen die Definition und speichert sie mit Präfix:

```xml
<custom name="callout" variant="warning" title="Before you start"><paragraph>Back up the database first.</paragraph></custom>
```

wird gespeichert als

```xml
<paragraph><custom name="callout" custom:title="Before you start" custom:variant="warning"><paragraph>Back up the database first.</paragraph></custom></paragraph>
```

Werte sind XML-Text: Schreiben Sie `&` als `&amp;`, `<` als `&lt;` und `"` als `&quot;`
(`title="Fish &amp; &lt;chips&gt;"`). Die Templates maskieren jeden Wert bei der Ausgabe noch einmal. Ein DOCTYPE oder
eine Entität in der Eingabe wird nie aufgelöst.

Wofür ein neuer oder geänderter Tag abgelehnt wird, mit der Meldung (die Position ist der Pfad des Elements im Text).
Die Meldungen erscheinen in der Sprache der Oberfläche; auf Deutsch zum Beispiel „Custom Tag 'callout' an
/section/paragraph[1]/custom[1]: Das Attribut „variant“ muss einer dieser Werte sein: info, tip, warning, danger,
success.“

| Eingabe | Meldung |
| --- | --- |
| `<custom name="callout" variant="purple">` | `Custom tag 'callout' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: info, tip, warning, danger, success.` |
| `<custom name="video_player" url="https://youtu.be/dQw4w9WgXcQ">` | `Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'title' is required.` |
| `url="javascript:alert(1)"` | `... The attribute 'url' is not an allowed address.` |
| `start="ten"` | `... The attribute 'start' must be a number.` |
| `open="maybe"` | `... The attribute 'open' must be true or false.` |
| ein Titel mit 130 Zeichen (`AttributeMax=120`) | `... The attribute 'title' must be at most 120 characters long.` |
| `colour="red"` (kein Attribut des Tags) | `Attribute 'custom:colour' is not allowed in <custom> element.` |
| ein Custom Tag in einem Tag, dessen `AllowedChildren[]` ihn nicht aufführt | `Custom tag 'callout' at /section/paragraph[1]/custom[1] may not contain 'custom:video_player'.` |
| ein Tag mit `Trusted=true` ohne `customtag/trusted` | `Custom tag 'raw_box' at /section/paragraph[1]/custom[1] may only be used with the permission for trusted custom tags.` |
| ein Bibliothekstag, der dem Redakteur nicht angeboten wird (Siteaccess, Klassenattribut, Rolle) | `Custom tag 'callout' at /section/paragraph[1]/custom[1] is not offered here.` |
| ein Tag, den die Site nicht definiert | `Custom tag 'no_such_tag' is not allowed.` |

Tags, die keine Bibliothekstags sind (ohne `Label`), werden genau wie vor 6.0.15 angenommen, mit denselben Meldungen.

## 14. Einen Tag mit dem Online-Editor einfügen

Im Online-Editor (ezoe auf TinyMCE 3 oder TinyMCE 8, und exp_oe_tiptap), mit dem
[Custom-Tag-Katalog](../funktionen/6.0/custom-tag-editoren.md) (`ezoe.ini [EditorSettings] CustomTagCatalog=enabled`,
der Standard):

1. Setzen Sie den Cursor an die Stelle des Tags; für einen Inline-Tag markieren Sie den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Schaltfläche **Custom Tag** (oder tippen Sie `/` am Anfang eines leeren
   Absatzes). Der Katalog listet die hier angebotenen Tags (Siteaccess, Klassenattribut, Rolle, Section und Subtree),
   nach Familien, mit Favoriten, den zuletzt verwendeten Tags und einer Live-Vorschau; suchen Sie und wählen Sie einen.
3. Das Formular zeigt ein Bedienelement pro Attribut, nach seinem Typ:

   | Attributtyp | Bedienelement |
   | --- | --- |
   | `text` | Textfeld mit der Höchstlänge |
   | `textarea`, `html` | Textbereich |
   | `number` | Zahlenfeld mit Minimum und Maximum |
   | `url` | Adressfeld, geprüft gegen die erlaubten Schemata |
   | `select` | Auswahlliste der Optionen, beschriftet nach `AttributeOptionLabel[]` (sonst der Wert in Worten) |
   | `color` | Farbfelder aus `ColorTokens[]` |
   | `boolean` | Kontrollkästchen |
   | `date` | Datumsfeld mit Minimum und Maximum |
   | `node`, `image` | Suche nach Name oder Knoten-ID, Treffer mit Vorschaubild, Klasse und Pfad, und eine Karte des gewählten Knotens |

   Ein Pflichtattribut ist markiert und muss vor **Einfügen** ausgefüllt sein; der Standardwert ist vorausgefüllt,
   `AttributeHelp[]` steht unter dem Feld, und die Vorschau folgt jeder Änderung.
4. Wählen Sie **Einfügen**. Der Editor sendet den Tag als `<div type="custom" class="ezoeItemCustomTag callout"
   customattributes="variant|warningattribute_separationtitle|Before you start">`; beim Speichern wird er in der Form
   aus §12 gespeichert, nach den Prüfungen aus §13.

Um einen Tag zu ändern, doppelklicken Sie ihn (oder setzen den Cursor hinein und wählen die Schaltfläche erneut): Das
Formular öffnet sich mit seinen Werten; wählen Sie **Übernehmen**. Ein gespeicherter Alias öffnet sich als sein
Bibliothekstag, die alten Attributnamen den neuen Feldern zugeordnet; Attribute, die der Tag nicht deklariert, bleiben
erhalten. Ein Tag, der für neue Inhalte nicht mehr angeboten wird, lässt sich dort, wo er schon steht, weiter öffnen.
Innerhalb eines Custom Tags bietet das Einfügen mit Schrägstrich nur die Tags an, die `Contains=` und
`AllowedChildren[]` erlauben.

Mit `CustomTagCatalog=disabled`, und wann immer sich der Katalog nicht laden lässt, öffnet sich der klassische Dialog:
eine Liste der Tags, ein Feld pro Attribut (Text, Zahl, Link, Auswahlliste, Kontrollkästchen, ein ID-Feld für `node`
und `image`) und **OK**.

## 15. Einen Tag dokumentieren

Jede Tag-Seite hat diese Abschnitte in dieser Reihenfolge; `expCustomTagScaffold::docPage()` (vom Konsolengerüst und vom
RAD-Assistenten verwendet) schreibt sie für einen neuen Tag als `doc/customtags/<id>.md`:

1. **Was er ist**: das Label, die Familie, inline oder Block, und ein Absatz.
2. **Definition**: der Abschnitt in `content.ini`.
3. **Gespeicherte Form (ezxml)**: ein gespeichertes Beispiel mit jedem Attribut, und ein verschachteltes oder
   Inline-Beispiel, wo es passt.
4. **Von Hand schreiben**: die vereinfachte XML-Eingabe und die Meldung eines ungültigen Werts.
5. **Mit dem Online-Editor einfügen**: die Schritte, die Dialogfelder seiner Attribute und ein Screenshot des Dialogs
   (`images/<id>-dialog.png`, 1440 px breit, heller Modus).
6. **Ausgaben**: das HTML von Web, E-Mail und Druck und die API-Struktur (`customTags`).

## 16. Exponential Platform

Exponential Platform hat eine eigene Custom-Tag-Bibliothek mit eigenen Definitionen
(`se7enxweb/exponential-platform-custom-tags-bundle`). `./console exp:customtag:export` schreibt die Definitionen dieser
Referenz als Manifest (`share/customtags/manifest.json` für die Tags des Kernels), aus dem die Plattform-Seite ihre
Einträge entwirft, und `./console exp:customtag:parity` vergleicht beide Bibliotheken. Schlüssel, Typzuordnung und
Reihenfolge der Veröffentlichungen: [Custom Tags auf Exponential Platform](../anleitungen/custom-tags-plattform-bibliothek.md).

## 17. Die Tag-Familien des Kernels

Jede Familie der Kernel-Bibliothek hat eine eigene Seite mit jedem Tag, seinen Attributen und einem Beispiel:

- [Daten und Inhalte](custom-tags/daten/README.md) (`Family=data`): Diagramme und Tabellen aus typisierten Daten oder
  aus einer externen Quelle (`[CustomTagDataSettings]`, `fetch( 'customtag', 'data' )`), Kennzahlen und Fortschritt,
  strukturierte Inhalte mit schema.org, Datum und Zeit sowie Listen der eigenen Inhalte der Website.
