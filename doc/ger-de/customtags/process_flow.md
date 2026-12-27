# Prozessablauf (`process_flow`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Stufen eines Ablaufs in einer Reihe mit Pfeilen dazwischen. Er nimmt die Tags [`process_stage`](process_stage.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[process_flow]
Label=Process flow
Description=The stages of a process shown in a row with arrows between them.
Family=layout
Since=6.0.15
Icon=diagram-3
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=process_stage
StyleSheets[]
StyleSheets[]=customtags/layout.css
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
<custom name="process_flow" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'process_flow' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Prozessablauf**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/process_flow-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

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
