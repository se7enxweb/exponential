# Mauerwerk-Raster (`masonry_grid`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Blöcke unterschiedlicher Höhe lückenlos in Spalten gepackt, wie an einer Pinnwand. Die Lesereihenfolge läuft jede Spalte hinab; halten Sie zusammengehörige Blöcke in Reihenfolge.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[masonry_grid]
Label=Masonry grid
Description=Blocks of different heights packed into columns without gaps, like a pinboard.
Family=layout
Since=6.0.15
Icon=columns-gap
CustomAttributes[]
CustomAttributes[]=columns
AttributeType[columns]=select
AttributeDefault[columns]=three
AttributeOptions[columns]=two;three;four
AttributeLabel[columns]=Columns
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="masonry_grid" custom:columns="three"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="masonry_grid" columns="three"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="masonry_grid" columns="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'masonry_grid' at /section/paragraph[1]/custom[1]: The attribute 'columns' must be one of: two, three, four.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Mauerwerk-Raster**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `columns` | select | Auswahlliste: two, three, four (Standard three) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/masonry_grid-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-three" data-exp-tag="masonry_grid"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-three" data-exp-tag="masonry_grid"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-three" data-exp-tag="masonry_grid"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "masonry_grid",
    "tag": "masonry_grid",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "columns",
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
