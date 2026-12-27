# Formtrenner (`shape_divider`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine dekorative Welle, Schräge oder Kurve zwischen zwei Abschnitten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[shape_divider]
Label=Shape divider
Description=A decorative wave, slant or curve between two sections.
Family=layout
Since=6.0.15
Icon=water
CustomAttributes[]
CustomAttributes[]=shape
CustomAttributes[]=color
AttributeType[shape]=select
AttributeDefault[shape]=wave
AttributeOptions[shape]=wave;slant;curve;zigzag
AttributeLabel[shape]=Shape
AttributeType[color]=color
AttributeDefault[color]=neutral
AttributeLabel[color]=Color
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="shape_divider" custom:shape="wave" custom:color="neutral"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="shape_divider" shape="wave" color="neutral"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="shape_divider" shape="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'shape_divider' at /section/paragraph[1]/custom[1]: The attribute 'shape' must be one of: wave, slant, curve, zigzag.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Formtrenner**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `shape` | select | Auswahlliste: wave, slant, curve, zigzag (Standard wave) | nein |
| `color` | color | Auswahlliste (Farbe) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/shape_divider-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-shape-divider exp-tag-shape-divider--shape-wave exp-tag-shape-divider--color-neutral" data-exp-tag="shape_divider" aria-hidden="true"></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-shape-divider exp-tag-shape-divider--shape-wave exp-tag-shape-divider--color-neutral" data-exp-tag="shape_divider" aria-hidden="true"></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-shape-divider exp-tag-shape-divider--shape-wave exp-tag-shape-divider--color-neutral" data-exp-tag="shape_divider" aria-hidden="true"></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "shape_divider",
    "tag": "shape_divider",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "shape",
        "type": "select",
        "value": "wave"
      },
      {
        "name": "color",
        "type": "color",
        "value": "neutral"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
