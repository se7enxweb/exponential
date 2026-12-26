# Anforderung (`requirement_item`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine nummerierte Anforderung einer Spezifikation mit ihrer Priorität.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[requirement_item]
Label=Requirement
Description=A numbered requirement of a specification with its priority.
Family=layout
Since=6.0.15
Icon=requirement
CustomAttributes[]
CustomAttributes[]=identifier
CustomAttributes[]=priority
AttributeType[identifier]=text
AttributeRequired[identifier]=true
AttributeDefault[identifier]=REQ-1
AttributeMax[identifier]=32
AttributeValidation[identifier]=^[A-Za-z][A-Za-z0-9_.-]{0,31}$
AttributeLabel[identifier]=Identifier
AttributeType[priority]=select
AttributeDefault[priority]=must
AttributeOptions[priority]=must;should;may
AttributeLabel[priority]=Priority
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=identifier
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="requirement_item" custom:identifier="REQ-1" custom:priority="must"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="requirement_item" identifier="REQ-1" priority="must"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="requirement_item" priority="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'requirement_item' at /section/paragraph[1]/custom[1]: The attribute 'priority' must be one of: must, should, may.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Anforderung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `identifier` | text | Textfeld (Kennung, höchstens 32 Zeichen) | ja |
| `priority` | select | Auswahlliste: must, should, may (Standard must) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/requirement_item-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-requirement-item exp-tag-requirement-item--priority-must" data-exp-tag="requirement_item" id="req-REQ-1"><p class="exp-tag-requirement-item__title"><span class="exp-tag-requirement-item__id">REQ-1</span> <span class="exp-tag-requirement-item__priority">must</span></p><div class="exp-tag-requirement-item__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-requirement-item exp-tag-requirement-item--priority-must" data-exp-tag="requirement_item" id="req-REQ-1"><p class="exp-tag-requirement-item__title"><span class="exp-tag-requirement-item__id">REQ-1</span> <span class="exp-tag-requirement-item__priority">must</span></p><div class="exp-tag-requirement-item__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-requirement-item exp-tag-requirement-item--priority-must" data-exp-tag="requirement_item" id="req-REQ-1"><p class="exp-tag-requirement-item__title"><span class="exp-tag-requirement-item__id">REQ-1</span> <span class="exp-tag-requirement-item__priority">must</span></p><div class="exp-tag-requirement-item__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "requirement_item",
    "tag": "requirement_item",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "identifier",
        "type": "text",
        "value": "REQ-1"
      },
      {
        "name": "priority",
        "type": "select",
        "value": "must"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
