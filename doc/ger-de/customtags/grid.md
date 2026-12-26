# Raster (`grid`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Ein responsives Raster, das so viele Zellen in eine Reihe setzt, wie die Breite erlaubt. Jeder Block darin wird eine Zelle; nehmen Sie `grid_cell`, wenn eine Zelle mehrere Spalten überspannt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[grid]
Label=Grid
Description=A responsive grid that fits as many cells in a row as the width allows.
Family=layout
Since=6.0.15
Icon=grid
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=min_width
CustomAttributes[]=gap
AttributeType[min_width]=select
AttributeDefault[min_width]=medium
AttributeOptions[min_width]=narrow;medium;wide
AttributeLabel[min_width]=Minimum cell width
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=none;small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="grid" custom:min_width="medium" custom:gap="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="grid" min_width="medium" gap="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="grid" min_width="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'grid' at /section/paragraph[1]/custom[1]: The attribute 'min_width' must be one of: narrow, medium, wide.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Raster**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `min_width` | select | Auswahlliste: narrow, medium, wide (Standard medium) | nein |
| `gap` | select | Auswahlliste: none, small, medium, large (Standard medium) | nein |

- `gap`: Abstand zwischen den Teilen.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/grid-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid"><p>Text</p></div>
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
    "text": "Text",
    "children": []
  }
]
```
