# Der Custom-Tag-Katalog in den Editoren

Seit Exponential 6.0.15 fügt der Online-Editor Custom Tags über einen Katalog ein und bearbeitet sie dort, gleich in
TinyMCE 3, TinyMCE 8 und im Tiptap-Editor (exp_oe_tiptap), in jedem Admin-Design (admin, admin4) und im hellen wie im
dunklen Modus: eine durchsuchbare Liste der Tags, die ein Feld anbietet, nach Familien geordnet, mit Favoriten, den
zuletzt verwendeten Tags und einer Live-Vorschau, und ein Formular mit einem Bedienelement für jedes Attribut des
gewählten Tags. Hinzugefügt am 26. Dezember 2026.

Was Custom Tags sind und wie ein Tag definiert wird, steht in [Die Custom-Tag-Bibliothek](custom-tag-bibliothek.md)
und in der [Referenz der Custom-Tag-Definition](../../referenz/custom-tag-definition.md). Schritt für Schritt für
Redakteure: [Wie füge ich ein benutzerdefiniertes Tag ein?](../../hilfe/handbuch/wie-fuege-ich-ein-benutzerdefiniertes-tag-ein.md)

## Was Redakteure bekommen

![Der Custom-Tag-Katalog: Suche, Familien, Favoriten und Live-Vorschau](../../../eng-us/images/customtags/editor-catalog-light-960x2.png)

- **Custom Tag einfügen** (die Schaltfläche, das Menü, das Kontextmenü) öffnet den Katalog. Tippen durchsucht Namen,
  Beschreibungen und Familien; die Pfeiltasten bewegen sich durch die Liste, die Eingabetaste wählt. Die Schaltflächen
  über der Liste zeigen eine Familie, Ihre **Favoriten** (der Stern an jedem Tag) oder die **zuletzt verwendeten**
  Tags. Favoriten und die Liste der zuletzt verwendeten bleiben im Browser gespeichert.
- **Einfügen mit Schrägstrich**: `/` am Anfang eines leeren Absatzes öffnet den Katalog. In einem Absatz mit Text ist
  der Schrägstrich ein Schrägstrich.
- Die **Vorschau** rechts zeigt das markierte Tag so, wie die Website es darstellt, mit seinen Standardwerten; im
  Formular folgt sie jeder Änderung. Der Server rendert sie mit den Templates der Website, angezeigt wird sie in einem
  abgeschotteten Rahmen ohne Skripte.
- Die Wahl eines Tags öffnet sein **Formular**. Ein Tag ohne Attribute wird sofort eingefügt.
- **Bearbeiten** eines Tags (die Schaltfläche am Tag, der Pfad in der Statusleiste, ein Doppelklick) öffnet sein
  Formular mit den Werten, die es hat; **Übernehmen** schreibt sie zurück.
- Bezeichnungen, Beschreibungen, Hilfetexte und die Bezeichnungen von Auswahlwerten sind übersetzt (Kontext
  `content/customtags`).

![Das Formular eines Tags: ein Bedienelement je Attribut, mit Live-Vorschau](../../../eng-us/images/customtags/editor-form-light-960x2.png)

### Ein Bedienelement je Attributtyp

| Typ (`AttributeType[]`) | Bedienelement |
| --- | --- |
| `text` | ein Textfeld (mit der Höchstlänge) |
| `textarea`, `html` | ein Textbereich; `html` mit dem Hinweis, dass nur vertrauenswürdige Benutzer es speichern können |
| `number` | ein Zahlenfeld mit Minimum und Maximum |
| `url` | ein Adressfeld; die erlaubten Schemata (`AttributeSchemes[]`, sonst `SafeUrlSchemes[]`) werden geprüft, eine relative Adresse ist erlaubt |
| `color` | die Farbtokens des Designs (`ColorTokens[]`) als Farbfelder |
| `node`, `image` | eine Suche nach Name oder Knoten-ID (`image`: nur die Bildklassen aus `[RelationGroupSettings] ImagesClassList[]`), die Treffer mit Vorschaubild, Klasse und Pfad, und eine Karte des gewählten Inhalts; gefunden wird nur, was der Redakteur lesen darf |
| `select` | eine Liste der Optionen mit ihren übersetzten Bezeichnungen (`AttributeOptionLabel[]`); „(keine Auswahl)“, wenn das Attribut kein Pflichtfeld ist |
| `boolean` | ein Kontrollkästchen |
| `date` | ein Datumsfeld mit Minimum und Maximum |

Ein Tag, das kein Bibliotheks-Tag ist, behält die Typen aus `ezoe_attributes.ini` (eine Zahl, ein Kontrollkästchen,
eine Liste) und sonst einfachen Text. Pflichtfelder tragen einen Stern; ein unpassender Wert wird unter dem Feld
gemeldet, bevor das Tag geschrieben wird, und der Server prüft ihn beim Speichern noch einmal.

### Verschachtelung

Einfügen mit Schrägstrich innerhalb eines Custom Tags bietet nur die Tags an, die dieses Tag enthalten darf: keine bei
`Contains=none` oder `text`, Inline-Tags bei `Contains=inline`, und nur die Tags aus `AllowedChildren[]`, wenn das Tag
sie aufzählt. In einem Inline-Tag werden nur Inline-Tags angeboten.

## Einstellungen

`ezoe.ini [EditorSettings]`:

| Schlüssel | Werte | Standard |
| --- | --- | --- |
| `CustomTagCatalog` | `enabled`: der Katalog; `disabled`: der klassische Custom-Tag-Dialog | `enabled` |
| `CustomTagSlashInsert` | `enabled`: `/` in einem leeren Absatz öffnet den Katalog; `disabled` | `enabled` |

Welche Tags ein Feld anbietet, entscheiden wie bisher die Freigaberegeln der Bibliothek (`LibraryTagSet`,
`ClassAttributeLibraryTags[]`, die Richtlinie `customtag/use`) und `IsHidden[]`. Der Katalog fragt nach den Tags des
Felds, in dem er geöffnet ist, eine Liste je Klassenattribut gilt also.

Die Formulare lesen die Feldbezeichnungen (`AttributeLabel[]`) und die Optionsbezeichnungen
(`AttributeOptionLabel[<attribute>/<value>]`) der Tag-Definition; eine Option ohne Bezeichnung erscheint als ihr Wert in
Worten (`left_side` wird „Left side“). Ein weiterer optionaler Schlüssel gibt einem Feld einen Hilfetext:

```ini
[callout]
AttributeHelp[title]=Shown above the text.
```

`AttributeHelp[<attribute>]` ist ein englischer Satz unter dem Feld. Jeder Text wird im Kontext `content/customtags`
übersetzt, zuerst aus den Custom-Tag-Katalogen (`share/translations-customtags/`).

## Wie es funktioniert

- `extension/ezoe/classes/expcustomtageditorcatalog.php` (`expCustomTagEditorCatalog`) baut den Katalog eines Felds
  aus `eZOEXMLInput::getCustomTagDefinitions()` und der Registry (`expCustomTagRegistry`), rendert Vorschauen über
  `eZXHTMLXMLOutput` in der Web-Ausgabe und findet Knoten für die Knoten- und Bild-Bedienelemente.
- `extension/ezoe/classes/expcustomtagserverfunctions.php` liefert ihn über ezjscore (POST, Formular-Token), nur an
  angemeldete Benutzer, die Inhalte bearbeiten dürfen:

  | Aufruf | Antwort |
  | --- | --- |
  | `expcustomtag::catalog[::<class>::<attribute>]` | `{ tags, families, color_tokens }` |
  | `expcustomtag::preview[::<class>::<attribute>]`, POST `tag`, `values` (JSON-Objekt), `text` | `{ html, errors, stylesheets }` |
  | `expcustomtag::node::<node id>` | `[ node ]` |
  | `expcustomtag::nodes[::images]`, POST `query` | `[ node ]`, höchstens 12 |

  Ein Knoten ist `{ node_id, name, class_name, class_identifier, path, thumbnail }`.
- `extension/ezoe/design/standard/javascript/customtags/exp-customtag-catalog.js` ist der Dialog
  (`window.ExpCustomTagCatalog`), Vanilla-JavaScript auf einem nativen `<dialog>`: jeder Name, jede Bezeichnung und
  jeder Wert kommt als Text oder als Attribut in die Seite, nie als HTML. Sein Stylesheet
  `stylesheets/customtags/exp-customtag-catalog.css` verwendet die admin4-Tokens (`--a4-*`) und sonst die
  CSS-Systemfarben.
- Die Editoren: TinyMCE 3 lädt das Plugin `exp_customtag_catalog` (es übernimmt den Befehl `mceCustom`; sub und sup
  behalten ihren Dialog), TinyMCE 8 den Katalog in seinem Plugin `ezcustomtag`, exp_oe_tiptap sein Modul
  `customtag-catalog`. Jeder schreibt das Markup, das er immer geschrieben hat
  (`<div class="ezoeItemCustomTag …" type="custom" customattributes="…">`), das gespeicherte XML bleibt also gleich.
  Lässt sich der Katalog nicht laden, öffnet sich der klassische Dialog.

### Den Katalog in einem anderen Editor verwenden

```js
var client = ExpCustomTagCatalog.create( {
    ezjscoreUrl: '/ezjscore/',             // ezurl von /ezjscore/
    formToken: '…',                         // das Token von ezformtoken
    classAttribute: 'article/body',         // das Feld, für ClassAttributeLibraryTags[]
    previewStylesheet: '/…/exp-customtag-preview.css'
} );
client.insert( { parent: null, inlineOnly: false, onSubmit: function ( tag, values ) { /* das Tag schreiben */ } } );
client.edit( { name: 'callout', values: { variant: 'tip' }, onSubmit: function ( tag, values ) { /* es ändern */ } } );
```

`ExpCustomTagCatalog.parseCustomAttributes()` und `serializeCustomAttributes()` lesen und schreiben ezoes
`customattributes`-Format.

## Tests

`tests/tests/extension/ezoe/expOECustomTagCatalogTest.php` (ohne Datenbank): der Katalog von Bibliotheks- und anderen
Tags, übersetzte Bezeichnungen und Optionsbezeichnungen, das gespeicherte XML einer Vorschau mit feindlichen Werten,
die Prüfung der Werte, die Skripte (kein HTML aus Namen oder Werten, die abgeschottete Vorschau), das Escaping der
Plugins, die ezjscore-Registrierung und die Rechteprüfung, das Stylesheet und die Templates. exp_oe_tiptap:
`tests/js/ui/customtag-catalog.test.mjs`.

## Verwandte Seiten

- [Die Custom-Tag-Bibliothek](custom-tag-bibliothek.md)
- [Referenz der Custom-Tag-Definition](../../referenz/custom-tag-definition.md)
- [ezoe in Exponential 6](erweiterungen/ezoe.md)
- [Wie füge ich ein benutzerdefiniertes Tag ein?](../../hilfe/handbuch/wie-fuege-ich-ein-benutzerdefiniertes-tag-ein.md)
