# Stapel (`stack`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Blöcke untereinander mit gleichmäßigem Abstand.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[stack]
Label=Stack
Description=Blocks one below the other with an even space between them.
Family=layout
Since=6.0.15
Icon=stack
CustomAttributes[]
CustomAttributes[]=gap
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="stack" custom:gap="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="stack" gap="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="stack" gap="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'stack' at /section/paragraph[1]/custom[1]: The attribute 'gap' must be one of: small, medium, large.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Stapel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `gap` | select | Auswahlliste: small, medium, large (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/stack-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-medium" data-exp-tag="stack"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-medium" data-exp-tag="stack"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-medium" data-exp-tag="stack"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "stack",
    "tag": "stack",
    "library": true,
    "inline": false,
    "attributes": [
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
