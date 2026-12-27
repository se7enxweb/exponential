# Umflossener Kasten (`float_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Kasten, um den der folgende Text links oder rechts herumfließt. Beenden Sie das Umfließen mit `clear_float`.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[float_box]
Label=Float box
Description=A box beside which the following text flows, on the left or the right.
Family=layout
Since=6.0.15
Icon=layout-text-sidebar
CustomAttributes[]
CustomAttributes[]=side
CustomAttributes[]=width
AttributeType[side]=select
AttributeDefault[side]=end
AttributeOptions[side]=end;start
AttributeLabel[side]=Side
AttributeType[width]=select
AttributeDefault[width]=medium
AttributeOptions[width]=small;medium;large
AttributeLabel[width]=Width
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="float_box" custom:side="end" custom:width="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="float_box" side="end" width="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="float_box" side="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'float_box' at /section/paragraph[1]/custom[1]: The attribute 'side' must be one of: end, start.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Umflossener Kasten**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `side` | select | Auswahlliste: end, start (Standard end) | nein |
| `width` | select | Auswahlliste: small, medium, large (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/float_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-end exp-tag-float-box--width-medium" data-exp-tag="float_box"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-end exp-tag-float-box--width-medium" data-exp-tag="float_box"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-end exp-tag-float-box--width-medium" data-exp-tag="float_box"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "float_box",
    "tag": "float_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "side",
        "type": "select",
        "value": "end"
      },
      {
        "name": "width",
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
