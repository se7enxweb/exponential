# Custom Tags: die Entwickleranleitung

Diese Anleitung richtet sich an Site- und Erweiterungsentwickler, die Custom Tags für Rich Text definieren, die Tags
des Kernels für eine Site ändern oder Tags auf der Custom-Tag-Bibliothek des Kernels aufbauen (Exponential 6.0.15 und
später). Was die Bibliothek ist und was sie Redakteuren bietet, steht auf der
[Funktionsseite](../funktionen/6.0/custom-tag-bibliothek.md).

Ein Tag im gespeicherten Rich Text, von Hand geschrieben und mit dem Online-Editor eingefügt:
[die gespeicherte Form](../referenz/custom-tag-definition.md#12-die-gespeicherte-form-ezxml),
[einen Tag von Hand schreiben](../referenz/custom-tag-definition.md#13-einen-tag-von-hand-schreiben) (mit jeder Eingabemeldung) und
[der Online-Editor](../referenz/custom-tag-definition.md#14-einen-tag-mit-dem-online-editor-einfügen). Die drei Tags von 6.0.15 zeigen all das auf
[ihren Seiten](../customtags/README.md).

## Ein Tag in zwei Minuten

Ein Custom Tag ist ein Name in `AvailableCustomTags[]` von `content.ini` und ein Abschnitt mit demselben Namen. Ein
Abschnitt mit einem `Label` ist ein **Bibliothekstag**: Seine Attribute sind typisiert, seine Werte werden geprüft und
maskiert, und er hat ein Template für jede Ausgabe. Eine Erweiterung fügt einen in ihrer
`settings/content.ini.append.php` hinzu:

```ini
[CustomTagSettings]
# add to the list; a bare AvailableCustomTags[] would remove every other tag
AvailableCustomTags[]=promo_box

[promo_box]
Label=Promo box
Description=A highlighted offer with a title and a tone.
Family=commerce
Since=1.0.0
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=tone
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeType[tone]=select
AttributeOptions[tone]=calm;loud
AttributeDefault[tone]=calm
Contains=block
SearchText[]
SearchText[]=title
```

und sein Template `design/<design>/templates/content/datatype/view/ezxmltags/promo_box.tpl`:

```smarty
<aside class="exp-tag exp-tag-promo exp-tag-promo--{$customtag.attr.tone}" data-exp-tag="promo_box">
  <p class="exp-tag-promo__title">{$customtag.attr.title}</p>
  {$content}
</aside>{$customtag.assets}
```

Leeren Sie den INI-Cache (`php bin/php/ezcache.php --clear-tag=ini`; er leert auch den kompilierten Tag-Cache), und
der Tag steht im Online-Editor, mit einem Pflicht-Textfeld und einer Liste.

Am schnellsten schreiben Sie das alles mit dem Assistenten für Inhaltserweiterungen (Setup, RAD, Inhaltserweiterung),
mit einer Zeile pro Tag:

```
promo_box: title:text!, tone:select=calm|loud, family=commerce, label=Promo box, search=title, default=true
```

Die Zeilensyntax: `id: attribute[:type][!][=a|b, =min..max oder =default], ...` und die Wörter und Schlüssel `inline`,
`interactive`, `trusted`, `label=`, `family=`, `contains=`, `alias=a|b`, `consent=`, `schema=`, `search=a|b`,
`outputs=email|print|feed|api` und `default=true`. Der Assistent und das Konsolengerüst verwenden denselben Generator
(`expCustomTagScaffold`), sodass beide dieselben Einstellungen und Templates schreiben.

## Die Schlüssel eines Tag-Abschnitts

| Schlüssel | Bedeutung |
| --- | --- |
| `Label`, `Description` | Was der Editor anzeigt. Ein Abschnitt mit Label ist ein Bibliothekstag; ohne Label funktioniert der Tag genau wie vor 6.0.15. |
| `Family`, `Since`, `Icon` | Der Katalog: die Familie (layout, media, data, commerce ...), die Version, die den Tag hinzugefügt hat, ein Symbolname. |
| `InDefaultSet=true` | In der kuratierten Standardauswahl, die eine Site mit `LibraryTagSet=default` anbietet. |
| `CustomAttributes[]` | Die Attribute, wie immer. |
| `AttributeType[<a>]` | `text`, `textarea`, `number`, `url`, `color`, `node`, `image`, `select`, `boolean`, `date` oder `html`. Standard `text`. |
| `AttributeRequired[<a>]=true` | Der Wert ist Pflicht (es sei denn, ein Standardwert füllt ihn). |
| `AttributeDefault[<a>]` | Der Standardwert (auch `CustomAttributesDefaults[<a>]`, der Schlüssel, den der Online-Editor bereits liest). |
| `AttributeMin[<a>]`, `AttributeMax[<a>]` | Der Bereich einer Zahl, die Länge eines Textes, das früheste und späteste Datum (JJJJ-MM-TT). |
| `AttributeOptions[<a>]=a;b` | Die Werte eines select. |
| `AttributeValidation[<a>]` | Ein regulärer Ausdruck, dem ein Text- oder URL-Wert entsprechen muss. |
| `AttributeSchemes[<a>]=https;mailto` | Die URL-Schemata, die dieses Attribut annimmt (Standard: `SafeUrlSchemes[]`). |
| `AttributeLabel[<a>]` | Die Feldbeschriftung im Editor. |
| `Contains` | `any` (Standard), `block`, `inline`, `text` oder `none`. |
| `AllowedChildren[]` | Die einzigen Custom Tags, die er enthalten darf (nach Namen). |
| `Aliases[]` | Alte Kennungen, die über diesen Tag dargestellt werden (siehe unten). |
| `AttributeAliases[<old>]=<new>` | Alte Attributnamen gespeicherter Inhalte. |
| `Trusted=true` | Der Tag darf rohes HTML schreiben (`html`-Attribute); zum Speichern ist `customtag/trusted` nötig. |
| `Interactive=true`, `JavaScript[]`, `StyleSheets[]` | Ein Tag, der ein Skript braucht; die Dateien unter `javascript/` und `stylesheets/` eines Designs. |
| `Consent=<kind>` | Inhalt von Drittanbietern hinter der Einwilligungsfassade (`video` ist eingebaut). |
| `SchemaType`, `SchemaProperty[<property>]` | schema.org-JSON-LD: eine Eigenschaft aus einem Attributnamen, `@content` (der Text), `@link` oder `@frame` (die Adressen der Einwilligungsfassade). |
| `SearchText[]` | Attribute, deren Werte der Suchindex erhält. |
| `Outputs[]` | Die Ausgaben mit eigenem Template: `email`, `print`, `feed`, `api`. |

## Das Template: `$customtag`

Das Template eines Bibliothekstags erhält `$content` (das dargestellte Innere, wie immer) und `$customtag`:

| Variable | Inhalt |
| --- | --- |
| `$customtag.attr.<a>` | Der Wert, **für HTML maskiert** und bereit zur Ausgabe, auch in einem Attribut. Ein ungültiger gespeicherter Wert erscheint als Standardwert. Eine URL ist leer, wenn ihr Schema nicht erlaubt ist. |
| `$customtag.value.<a>` | Der typisierte Wert: eine Zahl, ein Boolean, `hash( iso, timestamp )` für ein Datum. Maskieren Sie ihn selbst (`|wash`), wenn Sie ihn ausgeben. |
| `$customtag.errors` | Was an den gespeicherten Werten falsch ist, in Worten. |
| `$customtag.id` | Eine auf der Seite eindeutige ID (`exp-tag-<tag>-<n>`), für `aria-labelledby`. |
| `$customtag.label`, `.family`, `.tag`, `.alias` | Die Definition; `alias` ist wahr, wenn der gespeicherte Name ein Alias war. |
| `$customtag.context` | `web`, `email`, `print`, `feed` oder `api`. |
| `$customtag.assets` | Die Stylesheet- und Skript-Links (nur Web, einmal pro Text). Geben Sie sie am Ende aus. |
| `$customtag.jsonld` | Der schema.org-JSON-LD-Block (nur Web). |
| `$customtag.consent` | Die Einwilligungsfassade: `provider`, `provider_name`, `frame`, `link`, maskiert; false, wenn es keine gibt. |

Die Variablen, die ein Custom-Tag-Template schon immer hatte (jedes gespeicherte Attribut unter seinem Namen, etwa
`$title`, und `$align`), werden weiterhin gesetzt, unmaskiert wie bisher, sodass ein vor 6.0.15 geschriebenes Template
weiter funktioniert, wenn sein Abschnitt ein Label erhält. Stellen Sie es auf `$customtag.attr` um, damit die Werte
maskiert und geprüft sind.

Geben Sie `$customtag.value` nie ohne `|wash` aus. Rohes HTML erreicht ein Template nur über ein `html`-Attribut eines
Tags mit `Trusted=true`, und nur Benutzer mit `customtag/trusted` können es speichern.

## Ausgaben und die gemeinsamen Basis-Templates

Der Ausgabekontext wählt das Template:

1. `<context>/<tag>.tpl`, wenn der Tag den Kontext in `Outputs[]` aufführt (zum Beispiel `email/promo_box.tpl`);
2. sonst, für einen interaktiven Tag in einem statischen Kontext (E-Mail, Druck), das gemeinsame
   `customtag/fallback.tpl`;
3. sonst `<tag>.tpl`.

Die gemeinsamen Basis-Templates liegen in `design/standard/templates/content/datatype/view/ezxmltags/customtag/`:

- `consent.tpl`: die Einwilligungsfassade eines Drittanbieter-Tags: ein Platzhalter mit Hinweis, eine Schaltfläche,
  die das Skript einblendet, ein Link, der ohne JavaScript funktioniert, die Bildunterschrift, die Assets und das
  JSON-LD. Das eigene Template eines Tags ist eine Zeile:
  `{include uri='design:content/datatype/view/ezxmltags/customtag/consent.tpl' content=$content customtag=$customtag}`.
- `fallback.tpl`: die statische Form eines interaktiven Tags: ein Link zum Inhalt (oder sein Titel) und der Text.

Ein Design, das ein Template mit demselben Pfad hat, ersetzt das Standard-Template für jeden Tag, der es verwendet.

Der Kontext kommt aus `[CustomTagSettings] OutputContext` (pro Siteaccess: `email` im Newsletter-Siteaccess, `feed`,
wo Feeds Rich Text darstellen) oder aus Code, der für einen anderen Leser darstellt:

```php
$html = expCustomTagContext::run( 'email', function () use ( $attribute ) {
    return $attribute->content()->attribute( 'output' )->attribute( 'output_text' );
} );
```

Der PDF-Export stellt mit `print` dar, das HTML von REST und GraphQL mit `api`.

## Skripte und Stylesheets

Ein interaktiver Tag nennt sein Skript in `JavaScript[]` (`customtags/<tag>.js` unter `javascript/` eines Designs).
Es wird als `<script type="module">` über den ezjscore-Packer nur dort eingebunden, wo der Tag dargestellt wird,
einmal pro Text; E-Mail, Druck, Feeds und die APIs erhalten es nie. Schreiben Sie es in reinem JavaScript, ohne
jQuery, und lassen Sie es seine Tags über `data-exp-tag` finden:

```js
document.querySelectorAll( '[data-exp-tag="promo_box"]' ).forEach( function ( element ) {
    // enhance; the tag must still read well without this
} );
```

Das gemeinsame Stylesheet `customtags.css` (`SharedStyleSheets[]`) enthält die Styles der Beispiel-Tags. Gestalten Sie
einen Tag mit den Tokens des Designs: `--exp-tag-*` greift auf `--exp-color-*` zurück, und der dunkle Modus folgt
`prefers-color-scheme` und `html[data-theme="dark"]`. Kein `<style>`-Block und kein `style=""` in Tag-Templates.

## Inhalte von Drittanbietern: die Einwilligungsfassade

Ein Tag mit `Consent=video` stellt einen Platzhalter dar; die Seite lädt nichts vom Anbieter, bis der Leser auf die
Schaltfläche klickt, und dann nur einen `https`-Frame auf einem Host aus `ConsentFrameHosts[]` (Standard
`www.youtube-nocookie.com` und `player.vimeo.com`). YouTube-Adressen werden zum youtube-nocookie-Player, Vimeo zum
Player mit `dnt=1`.

Eine neue Art ist eine Klasse, die `expCustomTagConsentHandler` implementiert:

```php
class myMapConsent implements expCustomTagConsentHandler
{
    public static function facade( array $values )
    {
        // from the tag's typed values: null when the address is not one of yours
        return array( 'kind' => 'map', 'provider' => 'osm', 'provider_name' => 'OpenStreetMap',
                      'frame' => 'https://www.openstreetmap.org/export/embed.html?...', 'link' => 'https://www.openstreetmap.org/...' );
    }
}
```

```ini
[CustomTagSettings]
ConsentHandlers[map]=myMapConsent
ConsentFrameHosts[]=www.openstreetmap.org
```

## Englische Kennungen und Aliase

Neue Tags haben englische Kennungen (`collapsible_section`); die Beschriftungen werden übersetzt. Ein Tag, der einen
alten ersetzt (eine deutsche Kennung der Erweiterung cjw Jumper, ein Tag eines früheren Projekts), führt die alte
Kennung in `Aliases[]` auf und ordnet alte Attributnamen mit `AttributeAliases[]` zu. Gespeicherte Inhalte behalten
ihren alten Namen: Sie werden über den neuen Tag dargestellt und nie umgeschrieben. Definiert eine Site die alte
Kennung noch selbst, gewinnt ihr eigener Tag, und der Alias wird ignoriert.

## Einen Kernel-Tag für eine Site ändern

- **Template**: Legen Sie `ezxmltags/<tag>.tpl` (oder `email/<tag>.tpl`) in ein Design der Site oder einer
  Erweiterung. Der übliche Design-Fallback findet es zuerst.
- **Einstellungen**: Überschreiben Sie Schlüssel des Abschnitts in einer `content.ini.append.php` eines Siteaccess
  oder einer Erweiterung, zum Beispiel `AttributeOptions[variant]=info;warning` oder `InDefaultSet=false`.
- **Tags ein- und ausschalten**: `LibraryTagSet`, `EnabledLibraryTags[]`, `DisabledLibraryTags[]` und
  `ClassAttributeLibraryTags[<class>/<attribute>]` pro Siteaccess; `LibraryRolePolicy=enabled` mit den
  Rollenrichtlinien `customtag/use` (begrenzt nach Tag) für Redakteure. Setup > Custom Tags schreibt dieselben
  Einstellungen aus dem Admin ([Setup > Custom Tags](../funktionen/6.0/custom-tag-verwaltung.md)).
- **Voreinstellungen (Presets)**: Eine Variante eines Tags ist ein Preset, ein Abschnitt `[CustomTagPreset_<id>]` mit
  `Tag=`, `Label=` und `AttributeValues[<attribut>]=<wert>`; `expCustomTagPresets::forTag( $tag )` liefert die
  brauchbaren. Das Erweitern eines Tags durch einen anderen folgt in einem späteren Release.

## Daten für die APIs und den Suchindex

- REST (`RichText.customTags`) und GraphQL (`RichText.customTags`) liefern jeden Custom Tag eines Feldes als Daten:
  den gespeicherten Namen, den Tag, für den er steht, `library`, `inline`, typisierte `attributes` (Name, Typ, Wert
  als Zeichenkette), `errors`, `text` und verschachtelte `children`, neben dem HTML.
- PHP: `expCustomTagRegistry::instance()->structure( $xml )` (typisierte Werte) und `->searchText( $xml )`.
- Der Suchindex erhält die Attribute aus `SearchText[]` jedes Tags zusätzlich zum Text.

## Die Registry in PHP

```php
$registry = expCustomTagRegistry::instance();          // the compiled cache of content.ini
$definition = $registry->resolve( 'Ausklappbarer_Textabschnitt' ); // follows an alias
$definition->isLibrary();                               // true for a section with a Label
$definition->attribute( 'title' )->validate( $value );  // null, or what is wrong in words
$registry->offeredLibraryTags();                        // what editors get for new content
$registry->isOffered( 'callout', 'article/body', $user, expCustomTagRegistry::contextOf( $object ) );
```

`customtag/use` und `customtag/trusted` nehmen die Einschränkungen Tag, Section und Subtree. Section und Subtree sind
die des bearbeiteten Inhalts (`contextOf()` liefert seine Section und die Pfade seiner Knoten); eine Richtlinie, die
durch sie begrenzt ist, erlaubt nichts, wo der Inhalt nicht bekannt ist.

Der Cache wird kompiliert, wenn sich eine Einstellungsdatei ändert, und liegt unter `var/cache/customtags/`. Er wird
mit dem INI-Cache geleert und allein mit `php bin/php/ezcache.php --clear-id=customtags`. Ein Test kann mit
`expCustomTagRegistry::fromBlocks()` eine Registry aus einem Array bauen.

## Attributtypen und Datenlieferanten aus Erweiterungen

Eine Erweiterung fügt einen Attributtyp mit einer Klasse hinzu, die `expCustomTagAttributeType` implementiert, und mit
einer Zeile `[CustomTagSettings] AttributeTypeHandlers[<type>]=<class>`; ein Tag schreibt dann
`AttributeType[<a>]=<type>`. Die Klasse hat fünf statische Methoden, die jeweils das `expCustomTagAttribute` erhalten:
`validate()` (null oder was falsch ist, in Worten), `normalize()` (der typisierte Wert für Templates), `canonical()`
(die Form, in der ein neuer Wert gespeichert wird), `printable()` (der maskierte Wert von `$customtag.attr`) und
`editorType()` (das Dialogfeld: `text`, `number`, `link`, `select`, `checkbox` oder `int`). Die eingebauten Typen
lassen sich nicht ersetzen.

`DataProvider=<class>` in einem Tag-Abschnitt nennt eine Klasse, die `expCustomTagDataProvider` implementiert; ihr
statisches `provide( $definition, $values, $context )` liefert reine Daten, die das Template als `$customtag.data`
erhält. Sie holt nur, was der aktuelle Benutzer lesen darf, und liefert nie Markup; das Ergebnis wird mit dem
dargestellten Text gecacht und darf daher über die Rechte des Benutzers hinaus nicht von der Anfrage abhängen.

### Ein Inhaltsverzeichnis der Überschriften des Textes

Der Datenlieferant `expCustomTagHeadings` des Kernels gibt einem Tag die Überschriften des Textes, in dem er steht,
auf dem Server; so funktioniert ein Inhaltsverzeichnis in jeder Ausgabe (Web, E-Mail, Druck und PDF, das HTML der APIs)
und ohne JavaScript:

```ini
[page_contents]
Label=Contents
CustomAttributes[]
CustomAttributes[]=depth
AttributeType[depth]=select
AttributeOptions[depth]=two;three;four
AttributeDefault[depth]=three
DataProvider=expCustomTagHeadings
Contains=none
```

```smarty
{if $customtag.data.count}<nav class="exp-tag exp-tag-page-contents" data-exp-tag="page_contents" aria-labelledby="{$customtag.id}"><p id="{$customtag.id}">{$customtag.label}</p>{$customtag.data.list}</nav>{/if}
```

- `$customtag.data.headings` nennt `level`, `text`, `anchor` und `number` jeder Überschrift bis `depth` (eine Zahl von
  Überschriftenebenen, oder `two` = die obersten Überschriften, `three`, `four`); `$customtag.data.list` ist die
  verschachtelte `<ol>`, maskiert; `$customtag.data.count` ist 0, wenn der Text keine Überschriften hat, und das
  Template gibt dann nichts aus.
- Jeder Link führt zu dem Anker, den die Ausgabe jeder Überschrift gibt (`id="eztoc<Attribut-ID>_<Nummer>"`, aus
  `header.tpl`); die Links funktionieren daher mit eingeschaltetem und ausgeschaltetem Seitenanker-Filter, ohne eine
  zweite Regel für IDs.
- Überschriften im Tag selbst werden ausgelassen. Gespeichert ist der Tag
  `<paragraph><custom name="page_contents" custom:depth="three"></custom></paragraph>`.

## Sicherheitsregeln

- **Standardmäßig maskiert.** `$customtag.attr` ist für HTML maskiert; `$customtag.value` geht durch `|wash`. Rohes
  HTML nur aus `html`-Attributen eines Tags mit `Trusted=true`, gespeichert von einem Benutzer mit `customtag/trusted`.
- **Gespeicherte Inhalte bleiben.** Beim Speichern eines Textes bleibt jeder Bibliothekstag, den er bereits enthielt,
  unverändert, mit unbekannten Attributen, auch ein vertrauenswürdiger Tag, den ein Redakteur ohne die Berechtigung
  speichert, und auch ein Tag, der nicht mehr angeboten wird. Die Prüfungen gelten nur für neue oder geänderte Tags,
  daher kann kein Speichern Inhalte verlieren.
- **Kanonische Werte.** Neue Werte werden als `true`/`false`, einfache Dezimalzahlen und `YYYY-MM-DD` gespeichert;
  alte Formen werden gelesen.
- **URLs.** Ein `url`-Attribut nimmt die Schemata aus `AttributeSchemes[]` oder `SafeUrlSchemes[]` an (ohne Beachtung
  der Groß- und Kleinschreibung verglichen: `HTTPS:` ist `https:`) und relative Adressen, die mit `/`, `#`, `?` oder
  einem Pfad beginnen; nie `javascript:`, `data:`, `vbscript:`, ein protokollrelatives `//host` oder Steuerzeichen.
  Die Einwilligungsfassade lädt Frames nur von `ConsentFrameHosts[]`.
- **Aliase** passen nur exakt, einschließlich Groß- und Kleinschreibung: `ausklappbarer_textabschnitt` ist nicht
  `Ausklappbarer_Textabschnitt`.
- **Beziehungen.** `node`- und `image`-Attribute fügen dem Objekt Einbettungsbeziehungen hinzu, sodass die
  Beziehungsliste und die Listen „verwendet von“ sie kennen.
- **XML.** Gespeicherte Texte werden mit `LIBXML_NONET` gelesen; ein Text mit DOCTYPE wird für die Speicherprüfungen
  nicht gelesen, und keine Entität wird je aufgelöst (kein XXE).
- **Editor.** Das Plugin des Online-Editors maskiert Tag-Namen, und ein Wert erreicht einen Style nur, wenn er zu einem
  strengen Muster passt (Ziffern, Buchstaben, `.`, `%`, `#`, `-`, Leerzeichen, höchstens 40 Zeichen).
- **Reservierte Namen.** `align` und `class` gehören zum Element; ein Tag deklariert sie nie als typisierte Attribute.

## Einen Tag übersetzen

Beschriftung, Beschreibung sowie Attribut- und Optionsbeschriftungen eines Tags werden in einem eigenen Katalog übersetzt,
`share/translations-customtags/<locale>/translation.ts` (eine Erweiterung: `translations-customtags/` neben ihrem
`translations/`), Kontext `content/customtags`. Sammeln Sie die Texte mit `./console exp:customtag:strings
--output=var/tmp/customtags/<family>.json` und übersetzen Sie sie mit `./console exp:i18n:draft translate -s admin
--input=... --catalogue=share/translations-customtags`; Einzelheiten stehen in der
[Referenz](../referenz/custom-tag-definition.md#9-übersetzungen). In PHP: `$definition->translatedLabel()`,
`$attribute->translatedLabel()`, `$attribute->optionLabel( $value )`, `expCustomTagTranslations::tr( $source )`.

## Herausfinden, was Inhalte verwenden

`./console exp:customtag:scan --siteaccess=<site>` liest jeden aktuellen Rich Text und listet jeden Custom Tag auf:
seine Vorkommen, die Objekte, die ihn enthalten, die gesehenen Attribute mit bis zu drei Beispielwerten und einem
vermuteten Typ, und seinen Status (`listed`, `library`, `alias`, `unknown`). `--unknown` listet nur Tags auf, die die
Site nicht definiert, und endet mit 1, wenn es welche gibt, für CI; `--json` gibt den Bericht als JSON aus. In PHP:
`expCustomTagScanner`.

## Einen Tag testen

- PHPUnit-Tests ohne Datenbank: Bauen Sie eine Registry mit `fromBlocks()`, prüfen Sie `validate()` und `normalize()`
  jedes Attributs und stellen Sie den Tag über `eZXHTMLXMLOutput` mit `expCustomTagContext::run()` für jede Ausgabe
  dar (die eigenen Tests des Kernels in `tests/tests/kernel/classes/customtags/` zeigen, wie).
- Prüfen Sie das Web-Template im hellen und dunklen Modus, bei 200 % Zoom, mit der Tastatur und mit abgeschaltetem
  JavaScript.

## Siehe auch

- [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md)
- [Die Custom Tags, eine Seite pro Tag](../customtags/README.md)
- [Die Custom-Tag-Bibliothek](../funktionen/6.0/custom-tag-bibliothek.md)
- [Upgrade-Hinweise: die Custom-Tag-Bibliothek](../bc/6.0/custom-tag-bibliothek.md)
- [Templates für Custom Tags](../hilfe/designer/vorlagen/templates-fuer-custom-tags.md)
- [Tutorial: ein Custom Tag von Hand](../hilfe/erweiterungsentwicklung/teil-3-erweiterungsentwickler/tutorials/von-hand-custom-tag.md)
- [Custom Tags auf Exponential Platform: die Plattform-Bibliothek und die Kernel-Bibliothek](custom-tags-plattform-bibliothek.md)
- [Galerie und Roadmap der Custom Tags](../funktionen/6.0/custom-tag-galerie.md): jedes Tag live dargestellt, und die geplanten Tags

## Was als Nächstes kommt

- Eine Knotenauswahl mit Vorschau für `node`- und `image`-Attribute im Dialog, der Dialog des admin4-Editors und
  Custom-Tag-Unterstützung im dritten Editor (`exp_oe_tiptap`): die Editor-Arbeiten von 6.0.15.
