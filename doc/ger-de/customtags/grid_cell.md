# Rasterzelle (`grid_cell`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Zelle eines Rasters, die mehrere Spalten oder Zeilen überspannen kann.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[grid_cell]
Label=Grid cell
Description=A cell of a grid that can span several columns or rows.
Family=layout
Since=6.0.15
Icon=grid-cell
CustomAttributes[]
CustomAttributes[]=span
CustomAttributes[]=row_span
AttributeType[span]=select
AttributeDefault[span]=one
AttributeOptions[span]=one;two;three;full
AttributeLabel[span]=Columns to span
AttributeType[row_span]=select
AttributeDefault[row_span]=one
AttributeOptions[row_span]=one;two;three
AttributeLabel[row_span]=Rows to span
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="grid"><paragraph><custom name="grid_cell" custom:span="two"><paragraph>A wide cell.</paragraph></custom></paragraph><paragraph>A cell.</paragraph><paragraph>A cell.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="grid"><paragraph><custom name="grid_cell" span="two"><paragraph>A wide cell.</paragraph></custom></paragraph><paragraph>A cell.</paragraph><paragraph>A cell.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="grid_cell" span="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'grid_cell' at /section/paragraph[1]/custom[1]: The attribute 'span' must be one of: one, two, three, full.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Rasterzelle**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `span` | select | Auswahlliste: one, two, three, full (Standard one) | nein |
| `row_span` | select | Auswahlliste: one, two, three (Standard one) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/grid_cell-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid">
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-two exp-tag-grid-cell--row-span-one" data-exp-tag="grid_cell"><p>A wide cell.</p></div>
<p>A cell.</p><p>A cell.</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid">
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-two exp-tag-grid-cell--row-span-one" data-exp-tag="grid_cell"><p>A wide cell.</p></div>
<p>A cell.</p><p>A cell.</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid">
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-two exp-tag-grid-cell--row-span-one" data-exp-tag="grid_cell"><p>A wide cell.</p></div>
<p>A cell.</p><p>A cell.</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "grid",
    "tag": "grid",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "min_width",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "A wide cell. A cell. A cell.",
    "children": [
      {
        "name": "grid_cell",
        "tag": "grid_cell",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "span",
            "type": "select",
            "value": "two"
          },
          {
            "name": "row_span",
            "type": "select",
            "value": "one"
          }
        ],
        "errors": [],
        "text": "A wide cell.",
        "children": []
      }
    ]
  }
]
```
