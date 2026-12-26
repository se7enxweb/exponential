# Umschalter-Reihe (`switcher`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Gleich breite Teile in einer Reihe, die unter einer gewählten Breite in eine Spalte wechseln.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[switcher]
Label=Switcher
Description=Equal parts in one row that switch to one column below a chosen width.
Family=layout
Since=6.0.15
Icon=switcher
CustomAttributes[]
CustomAttributes[]=threshold
AttributeType[threshold]=select
AttributeDefault[threshold]=medium
AttributeOptions[threshold]=narrow;medium;wide
AttributeLabel[threshold]=Switch below
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="switcher" custom:threshold="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="switcher" threshold="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="switcher" threshold="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'switcher' at /section/paragraph[1]/custom[1]: The attribute 'threshold' must be one of: narrow, medium, wide.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Umschalter-Reihe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `threshold` | select | Auswahlliste: narrow, medium, wide (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/switcher-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-medium" data-exp-tag="switcher"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-medium" data-exp-tag="switcher"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-medium" data-exp-tag="switcher"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "switcher",
    "tag": "switcher",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "threshold",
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
