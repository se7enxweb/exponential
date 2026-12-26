# Inhaltsverzeichnis (`table_of_contents`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Liste der Überschriften des Textes, im Browser erstellt, mit Links zu jeder. Ohne JavaScript zeigt das Tag seinen eigenen Inhalt; schreiben Sie also bei Bedarf eine Liste als Ersatz hinein. Eine `nav`-Landmarke namens „Inhalt“; die Liste ist eine geordnete Liste von Links. Das Modul `customtags/table_of_contents.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[table_of_contents]
Label=Table of contents
Description=A list of the headings of the text, built in the browser, with links to each.
Family=layout
Since=6.0.15
Icon=toc
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=depth
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
AttributeType[depth]=select
AttributeDefault[depth]=three
AttributeOptions[depth]=two;three;four
AttributeLabel[depth]=Deepest heading level
Contains=block
Interactive=true
JavaScript[]
JavaScript[]=customtags/table_of_contents.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="table_of_contents" custom:title="Title" custom:depth="three"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="table_of_contents" title="Title" depth="three"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="table_of_contents" depth="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'table_of_contents' at /section/paragraph[1]/custom[1]: The attribute 'depth' must be one of: two, three, four.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Inhaltsverzeichnis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | nein |
| `depth` | select | Auswahlliste: two, three, four (Standard three) | nein |

- `title`: Standard: „Inhalt“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/table_of_contents-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Title</p><div class="exp-tag-table-of-contents__body"><p>Text</p></div></nav>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="table_of_contents"><p class="exp-tag-fallback__title"><strong>Title</strong></p><p>Text</p>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="table_of_contents"><p class="exp-tag-fallback__title"><strong>Title</strong></p><p>Text</p>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "table_of_contents",
    "tag": "table_of_contents",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "depth",
        "type": "select",
        "value": "three"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
