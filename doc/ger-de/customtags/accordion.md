# Akkordeon (`accordion`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Gruppe aufklappbarer Einträge, wahlweise mit nur einem gleichzeitig geöffneten. Aufgebaut auf `details` und `summary`, die Tastatur und Screenreader kennen; funktioniert ohne JavaScript. Er nimmt die Tags [`accordion_item`](accordion_item.md) auf. Das Modul `customtags/accordion.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[accordion]
Label=Accordion
Description=A group of collapsible items, optionally with only one open at a time.
Family=layout
Since=6.0.15
Icon=menu-button-wide
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=exclusive
AttributeType[exclusive]=boolean
AttributeDefault[exclusive]=false
AttributeLabel[exclusive]=Only one open at a time
Contains=block
AllowedChildren[]
AllowedChildren[]=accordion_item
JavaScript[]
JavaScript[]=customtags/accordion.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="accordion" custom:exclusive="true"><paragraph><custom name="accordion_item" custom:title="Delivery"><paragraph>Within three days.</paragraph></custom></paragraph><paragraph><custom name="accordion_item" custom:title="Returns"><paragraph>Within 30 days.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="accordion" exclusive="true"><paragraph><custom name="accordion_item" title="Delivery"><paragraph>Within three days.</paragraph></custom></paragraph><paragraph><custom name="accordion_item" title="Returns"><paragraph>Within 30 days.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="accordion" exclusive="maybe"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'accordion' at /section/paragraph[1]/custom[1]: The attribute 'exclusive' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Akkordeon**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `exclusive` | boolean | Kontrollkästchen (Nur einer gleichzeitig offen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/accordion-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion" data-exp-exclusive="exp-tag-accordion-1">
<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Delivery</summary><div class="exp-tag-accordion-item__body"><p>Within three days.</p></div></details>

<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Returns</summary><div class="exp-tag-accordion-item__body"><p>Within 30 days.</p></div></details>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion" data-exp-exclusive="exp-tag-accordion-1">
<div><p><strong>Delivery</strong></p><p>Within three days.</p></div>

<div><p><strong>Returns</strong></p><p>Within 30 days.</p></div>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion" data-exp-exclusive="exp-tag-accordion-1">
<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Delivery</summary><div class="exp-tag-accordion-item__body"><p>Within three days.</p></div></details>

<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Returns</summary><div class="exp-tag-accordion-item__body"><p>Within 30 days.</p></div></details>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "accordion",
    "tag": "accordion",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "exclusive",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Within three days. Within 30 days.",
    "children": [
      {
        "name": "accordion_item",
        "tag": "accordion_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Delivery"
          },
          {
            "name": "open",
            "type": "boolean",
            "value": "false"
          }
        ],
        "errors": [],
        "text": "Within three days.",
        "children": []
      },
      {
        "name": "accordion_item",
        "tag": "accordion_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Returns"
          },
          {
            "name": "open",
            "type": "boolean",
            "value": "false"
          }
        ],
        "errors": [],
        "text": "Within 30 days.",
        "children": []
      }
    ]
  }
]
```
