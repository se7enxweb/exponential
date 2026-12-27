# Checkliste (`checklist`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Liste von Punkten mit einer Markierung für jeden erledigten. Er nimmt die Tags [`checklist_item`](checklist_item.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[checklist]
Label=Checklist
Description=A list of items with a mark for each that is done.
Family=layout
Since=6.0.15
Icon=list-check
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=checklist_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="checklist" custom:title="Before launch"><paragraph><custom name="checklist_item" custom:checked="true">Backups tested</custom></paragraph><paragraph><custom name="checklist_item" custom:checked="false">DNS switched</custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="checklist" title="Before launch"><paragraph><custom name="checklist_item" checked="true">Backups tested</custom></paragraph><paragraph><custom name="checklist_item" checked="false">DNS switched</custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="checklist" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'checklist' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Checkliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/checklist-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist" aria-labelledby="exp-tag-checklist-1"><p class="exp-tag-checklist__title" id="exp-tag-checklist-1">Before launch</p><ul class="exp-tag-checklist__list">
<li class="exp-tag exp-tag-checklist-item exp-tag-checklist-item--checked" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Done: </span>Backups tested</li>

<li class="exp-tag exp-tag-checklist-item" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Open: </span>DNS switched</li>
</ul></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist" aria-labelledby="exp-tag-checklist-1"><p class="exp-tag-checklist__title" id="exp-tag-checklist-1">Before launch</p><ul class="exp-tag-checklist__list">
<li class="exp-tag exp-tag-checklist-item exp-tag-checklist-item--checked" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Done: </span>Backups tested</li>

<li class="exp-tag exp-tag-checklist-item" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Open: </span>DNS switched</li>
</ul></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist" aria-labelledby="exp-tag-checklist-1"><p class="exp-tag-checklist__title" id="exp-tag-checklist-1">Before launch</p><ul class="exp-tag-checklist__list">
<li class="exp-tag exp-tag-checklist-item exp-tag-checklist-item--checked" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Done: </span>Backups tested</li>

<li class="exp-tag exp-tag-checklist-item" data-exp-tag="checklist_item"><span class="exp-tag-checklist-item__box" aria-hidden="true"></span><span class="exp-tag-sr">Open: </span>DNS switched</li>
</ul></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "checklist",
    "tag": "checklist",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Before launch"
      }
    ],
    "errors": [],
    "text": "Backups tested DNS switched",
    "children": [
      {
        "name": "checklist_item",
        "tag": "checklist_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "checked",
            "type": "boolean",
            "value": "true"
          }
        ],
        "errors": [],
        "text": "Backups tested",
        "children": []
      },
      {
        "name": "checklist_item",
        "tag": "checklist_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "checked",
            "type": "boolean",
            "value": "false"
          }
        ],
        "errors": [],
        "text": "DNS switched",
        "children": []
      }
    ]
  }
]
```
