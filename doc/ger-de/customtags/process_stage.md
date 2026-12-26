# Prozessstufe (`process_stage`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Stufe eines Prozessablaufs.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[process_stage]
Label=Process stage
Description=One stage of a process flow.
Family=layout
Since=6.0.15
Icon=flow-stage
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=80
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="process_flow" custom:label="Publishing"><paragraph><custom name="process_stage" custom:title="Draft"><paragraph>Write.</paragraph></custom></paragraph><paragraph><custom name="process_stage" custom:title="Review"><paragraph>Check.</paragraph></custom></paragraph><paragraph><custom name="process_stage" custom:title="Publish"><paragraph>Release.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="process_flow" label="Publishing"><paragraph><custom name="process_stage" title="Draft"><paragraph>Write.</paragraph></custom></paragraph><paragraph><custom name="process_stage" title="Review"><paragraph>Check.</paragraph></custom></paragraph><paragraph><custom name="process_stage" title="Publish"><paragraph>Release.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="process_stage" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'process_stage' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Prozessstufe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 80 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/process_stage-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow" aria-label="Publishing">
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Draft</p><div class="exp-tag-process-stage__body"><p>Write.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Review</p><div class="exp-tag-process-stage__body"><p>Check.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Publish</p><div class="exp-tag-process-stage__body"><p>Release.</p></div></li>
</ol>
```

**E-Mail**

```html
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow" aria-label="Publishing">
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Draft</p><div class="exp-tag-process-stage__body"><p>Write.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Review</p><div class="exp-tag-process-stage__body"><p>Check.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Publish</p><div class="exp-tag-process-stage__body"><p>Release.</p></div></li>
</ol>
```

**Druck und PDF**

```html
<ol class="exp-tag exp-tag-process-flow" data-exp-tag="process_flow" aria-label="Publishing">
<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Draft</p><div class="exp-tag-process-stage__body"><p>Write.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Review</p><div class="exp-tag-process-stage__body"><p>Check.</p></div></li>

<li class="exp-tag exp-tag-process-stage" data-exp-tag="process_stage"><p class="exp-tag-process-stage__title">Publish</p><div class="exp-tag-process-stage__body"><p>Release.</p></div></li>
</ol>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "process_flow",
    "tag": "process_flow",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Publishing"
      }
    ],
    "errors": [],
    "text": "Write. Check. Release.",
    "children": [
      {
        "name": "process_stage",
        "tag": "process_stage",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Draft"
          }
        ],
        "errors": [],
        "text": "Write.",
        "children": []
      },
      {
        "name": "process_stage",
        "tag": "process_stage",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Review"
          }
        ],
        "errors": [],
        "text": "Check.",
        "children": []
      },
      {
        "name": "process_stage",
        "tag": "process_stage",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Publish"
          }
        ],
        "errors": [],
        "text": "Release.",
        "children": []
      }
    ]
  }
]
```
