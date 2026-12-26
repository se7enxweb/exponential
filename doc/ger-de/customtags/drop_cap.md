# Initiale (`drop_cap`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Setzt den ersten Buchstaben eines Abschnitts als große Initiale über mehrere Zeilen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[drop_cap]
Label=Drop cap
Description=Sets the first letter of a passage as a large initial over several lines.
Family=layout
Since=6.0.15
Icon=drop-cap
CustomAttributes[]
CustomAttributes[]=lines
AttributeType[lines]=select
AttributeDefault[lines]=three
AttributeOptions[lines]=two;three;four
AttributeLabel[lines]=Lines
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="drop_cap" custom:lines="three"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="drop_cap" lines="three"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="drop_cap" lines="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'drop_cap' at /section/paragraph[1]/custom[1]: The attribute 'lines' must be one of: two, three, four.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Initiale**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lines` | select | Auswahlliste: two, three, four (Standard three) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/drop_cap-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-drop-cap exp-tag-drop-cap--lines-three" data-exp-tag="drop_cap"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-drop-cap exp-tag-drop-cap--lines-three" data-exp-tag="drop_cap"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-drop-cap exp-tag-drop-cap--lines-three" data-exp-tag="drop_cap"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "drop_cap",
    "tag": "drop_cap",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lines",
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
