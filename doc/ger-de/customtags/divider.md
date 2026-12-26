# Trennlinie (`divider`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine waagerechte Linie, die zwei Teile des Textes trennt, wahlweise mit Beschriftung. Ein echter Trenner (`hr` oder `role="separator"` mit Beschriftung). Alte IDs, die er darstellt: `trennlinie`.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[divider]
Label=Divider
Description=A horizontal line that separates two parts of the text, with an optional label.
Family=layout
Since=6.0.15
Icon=divider
InDefaultSet=true
Aliases[]
Aliases[]=trennlinie
CustomAttributes[]
CustomAttributes[]=variant
CustomAttributes[]=spacing
CustomAttributes[]=label
AttributeType[variant]=select
AttributeDefault[variant]=line
AttributeOptions[variant]=line;dashed;dotted;double;thick
AttributeLabel[variant]=Style
AttributeType[spacing]=select
AttributeDefault[spacing]=medium
AttributeOptions[spacing]=small;medium;large
AttributeLabel[spacing]=Spacing
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Label
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="divider" custom:variant="line" custom:spacing="medium"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="divider" variant="line" spacing="medium"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="divider" variant="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'divider' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: line, dashed, dotted, double, thick.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Trennlinie**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `variant` | select | Auswahlliste: line, dashed, dotted, double, thick (Standard line) | nein |
| `spacing` | select | Auswahlliste: small, medium, large (Standard medium) | nein |
| `label` | text | Textfeld (Beschriftung, höchstens 60 Zeichen) | nein |

- `label`: Ein kurzes Wort in der Mitte der Linie, etwa „oder“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/divider-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<hr class="exp-tag exp-tag-divider exp-tag-divider--line exp-tag-divider--spacing-medium" data-exp-tag="divider" />
```

**E-Mail**

```html
<hr class="exp-tag exp-tag-divider exp-tag-divider--line exp-tag-divider--spacing-medium" data-exp-tag="divider" />
```

**Druck und PDF**

```html
<hr class="exp-tag exp-tag-divider exp-tag-divider--line exp-tag-divider--spacing-medium" data-exp-tag="divider" />
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "divider",
    "tag": "divider",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "variant",
        "type": "select",
        "value": "line"
      },
      {
        "name": "spacing",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
