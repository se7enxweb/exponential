# Checklistenpunkt (`checklist_item`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Punkt einer Checkliste, erledigt oder offen. Der Zustand steht für Screenreader als Text da, nicht nur als Kästchen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[checklist_item]
Label=Checklist item
Description=One item of a checklist, done or open.
Family=layout
Since=6.0.15
Icon=check
CustomAttributes[]
CustomAttributes[]=checked
AttributeType[checked]=boolean
AttributeDefault[checked]=false
AttributeLabel[checked]=Done
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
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
<custom name="checklist_item" checked="maybe">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'checklist_item' at /section/paragraph[1]/custom[1]: The attribute 'checked' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Checklistenpunkt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `checked` | boolean | Kontrollkästchen (Erledigt) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/checklist_item-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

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
