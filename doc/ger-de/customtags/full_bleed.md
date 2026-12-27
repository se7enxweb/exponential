# Band über die ganze Breite (`full_bleed`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Band über die ganze Fensterbreite, außerhalb der Textspalte.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[full_bleed]
Label=Full-width band
Description=A band that runs across the full width of the window, outside the text column.
Family=layout
Since=6.0.15
Icon=arrows-fullscreen
CustomAttributes[]
CustomAttributes[]=background
AttributeType[background]=select
AttributeDefault[background]=surface
AttributeOptions[background]=none;surface;accent;neutral
AttributeLabel[background]=Background
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="full_bleed" custom:background="surface"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="full_bleed" background="surface"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="full_bleed" background="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'full_bleed' at /section/paragraph[1]/custom[1]: The attribute 'background' must be one of: none, surface, accent, neutral.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Band über die ganze Breite**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `background` | select | Auswahlliste: none, surface, accent, neutral (Standard surface) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/full_bleed-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-surface" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-surface" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-surface" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "full_bleed",
    "tag": "full_bleed",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "background",
        "type": "select",
        "value": "surface"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
