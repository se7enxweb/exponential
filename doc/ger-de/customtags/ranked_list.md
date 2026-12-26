# Rangliste (`ranked_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Rangfolge von Einträgen mit großen Zahlen, auf- oder absteigend. Er nimmt die Tags [`ranked_item`](ranked_item.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[ranked_list]
Label=Ranked list
Description=A ranking of items with large numbers, counting up or down.
Family=layout
Since=6.0.15
Icon=ranking
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=order
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[order]=select
AttributeDefault[order]=ascending
AttributeOptions[order]=ascending;descending
AttributeLabel[order]=Order
Contains=block
AllowedChildren[]
AllowedChildren[]=ranked_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="ranked_list" custom:title="Top three"><paragraph><custom name="ranked_item" custom:title="First place"><paragraph>Why it won.</paragraph></custom></paragraph><paragraph><custom name="ranked_item" custom:title="Second place"><paragraph>Close behind.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="ranked_list" title="Top three"><paragraph><custom name="ranked_item" title="First place"><paragraph>Why it won.</paragraph></custom></paragraph><paragraph><custom name="ranked_item" title="Second place"><paragraph>Close behind.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="ranked_list" order="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'ranked_list' at /section/paragraph[1]/custom[1]: The attribute 'order' must be one of: ascending, descending.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Rangliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |
| `order` | select | Auswahlliste: ascending, descending (Standard ascending) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/ranked_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-ranked-list exp-tag-ranked-list--order-ascending" data-exp-tag="ranked_list" aria-labelledby="exp-tag-ranked_list-1"><p class="exp-tag-ranked-list__title" id="exp-tag-ranked_list-1">Top three</p><ol class="exp-tag-ranked-list__list">
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">First place</h3><div class="exp-tag-ranked-item__body"><p>Why it won.</p></div></li>

<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">Second place</h3><div class="exp-tag-ranked-item__body"><p>Close behind.</p></div></li>
</ol></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-ranked-list exp-tag-ranked-list--order-ascending" data-exp-tag="ranked_list" aria-labelledby="exp-tag-ranked_list-1"><p class="exp-tag-ranked-list__title" id="exp-tag-ranked_list-1">Top three</p><ol class="exp-tag-ranked-list__list">
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">First place</h3><div class="exp-tag-ranked-item__body"><p>Why it won.</p></div></li>

<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">Second place</h3><div class="exp-tag-ranked-item__body"><p>Close behind.</p></div></li>
</ol></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-ranked-list exp-tag-ranked-list--order-ascending" data-exp-tag="ranked_list" aria-labelledby="exp-tag-ranked_list-1"><p class="exp-tag-ranked-list__title" id="exp-tag-ranked_list-1">Top three</p><ol class="exp-tag-ranked-list__list">
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">First place</h3><div class="exp-tag-ranked-item__body"><p>Why it won.</p></div></li>

<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">Second place</h3><div class="exp-tag-ranked-item__body"><p>Close behind.</p></div></li>
</ol></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "ranked_list",
    "tag": "ranked_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Top three"
      },
      {
        "name": "order",
        "type": "select",
        "value": "ascending"
      }
    ],
    "errors": [],
    "text": "Why it won. Close behind.",
    "children": [
      {
        "name": "ranked_item",
        "tag": "ranked_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "First place"
          }
        ],
        "errors": [],
        "text": "Why it won.",
        "children": []
      },
      {
        "name": "ranked_item",
        "tag": "ranked_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Second place"
          }
        ],
        "errors": [],
        "text": "Close behind.",
        "children": []
      }
    ]
  }
]
```
