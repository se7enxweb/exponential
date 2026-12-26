# Haftender Block (`sticky_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Block, der beim Scrollen durch seinen Abschnitt oben oder unten sichtbar bleibt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[sticky_block]
Label=Sticky block
Description=A block that stays in view at the top or bottom while the reader scrolls past its section.
Family=layout
Since=6.0.15
Icon=pin
CustomAttributes[]
CustomAttributes[]=position
AttributeType[position]=select
AttributeDefault[position]=top
AttributeOptions[position]=top;bottom
AttributeLabel[position]=Position
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="sticky_block" custom:position="top"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="sticky_block" position="top"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="sticky_block" position="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'sticky_block' at /section/paragraph[1]/custom[1]: The attribute 'position' must be one of: top, bottom.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Haftender Block**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `position` | select | Auswahlliste: top, bottom (Standard top) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/sticky_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-top" data-exp-tag="sticky_block"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-top" data-exp-tag="sticky_block"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-top" data-exp-tag="sticky_block"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "sticky_block",
    "tag": "sticky_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "position",
        "type": "select",
        "value": "top"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
