# Spalten (`columns`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Inhalt nebeneinander in zwei bis sechs Spalten, die auf kleinen Bildschirmen untereinander stehen. Legen Sie für jede Spalte ein `column`-Tag hinein. Unter 40rem stehen die Spalten in ihrer Reihenfolge untereinander; die Lesereihenfolge bleibt gleich. Die Lesereihenfolge ist bei jeder Breite die Reihenfolge im Text. Er nimmt die Tags [`column`](column.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[columns]
Label=Columns
Description=Content side by side in two to six columns that stack on small screens.
Family=layout
Since=6.0.15
Icon=columns
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=count
CustomAttributes[]=ratio
CustomAttributes[]=gap
AttributeType[count]=select
AttributeDefault[count]=two
AttributeOptions[count]=two;three;four;five;six
AttributeLabel[count]=Number of columns
AttributeType[ratio]=select
AttributeDefault[ratio]=equal
AttributeOptions[ratio]=equal;wide_start;wide_end
AttributeLabel[ratio]=Column widths
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=none;small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
AllowedChildren[]
AllowedChildren[]=column
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="columns" custom:count="two"><paragraph><custom name="column"><paragraph>First column.</paragraph></custom></paragraph><paragraph><custom name="column"><paragraph>Second column.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="columns" count="two"><paragraph><custom name="column"><paragraph>First column.</paragraph></custom></paragraph><paragraph><custom name="column"><paragraph>Second column.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="columns" count="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'columns' at /section/paragraph[1]/custom[1]: The attribute 'count' must be one of: two, three, four, five, six.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Spalten**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `count` | select | Auswahlliste: two, three, four, five, six (Standard two) | nein |
| `ratio` | select | Auswahlliste: equal, wide_start, wide_end (Standard equal) | nein |
| `gap` | select | Auswahlliste: none, small, medium, large (Standard medium) | nein |

- `ratio`: wide_start und wide_end machen die erste oder letzte Spalte doppelt so breit (nur bei zwei Spalten).
- `gap`: Abstand zwischen den Teilen.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/columns-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "columns",
    "tag": "columns",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "count",
        "type": "select",
        "value": "two"
      },
      {
        "name": "ratio",
        "type": "select",
        "value": "equal"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "First column. Second column.",
    "children": [
      {
        "name": "column",
        "tag": "column",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "First column.",
        "children": []
      },
      {
        "name": "column",
        "tag": "column",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Second column.",
        "children": []
      }
    ]
  }
]
```
