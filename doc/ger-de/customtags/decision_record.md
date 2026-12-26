# Entscheidung (`decision_record`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine festgehaltene Entscheidung mit Status und Datum.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[decision_record]
Label=Decision
Description=A recorded decision with its status and date.
Family=layout
Since=6.0.15
Icon=decision
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=status
CustomAttributes[]=date
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[status]=select
AttributeDefault[status]=proposed
AttributeOptions[status]=proposed;accepted;rejected;superseded
AttributeLabel[status]=Status
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="decision_record" custom:title="Title" custom:status="proposed"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="decision_record" title="Title" status="proposed"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="decision_record" status="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'decision_record' at /section/paragraph[1]/custom[1]: The attribute 'status' must be one of: proposed, accepted, rejected, superseded.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Entscheidung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | ja |
| `status` | select | Auswahlliste: proposed, accepted, rejected, superseded (Standard proposed) | nein |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/decision_record-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-decision-record exp-tag-decision-record--status-proposed" data-exp-tag="decision_record" aria-labelledby="exp-tag-decision_record-1"><p class="exp-tag-decision-record__title" id="exp-tag-decision_record-1">Title</p><p class="exp-tag-decision-record__meta"><span class="exp-tag-decision-record__status">Proposed</span></p><div class="exp-tag-decision-record__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-decision-record exp-tag-decision-record--status-proposed" data-exp-tag="decision_record" aria-labelledby="exp-tag-decision_record-1"><p class="exp-tag-decision-record__title" id="exp-tag-decision_record-1">Title</p><p class="exp-tag-decision-record__meta"><span class="exp-tag-decision-record__status">Proposed</span></p><div class="exp-tag-decision-record__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-decision-record exp-tag-decision-record--status-proposed" data-exp-tag="decision_record" aria-labelledby="exp-tag-decision_record-1"><p class="exp-tag-decision-record__title" id="exp-tag-decision_record-1">Title</p><p class="exp-tag-decision-record__meta"><span class="exp-tag-decision-record__status">Proposed</span></p><div class="exp-tag-decision-record__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "decision_record",
    "tag": "decision_record",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "status",
        "type": "select",
        "value": "proposed"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
