# Aufgabe (`action_item`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Aufgabe aus einer Besprechung oder einem Plan, mit wer sie bis wann erledigt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[action_item]
Label=Action item
Description=A task from a meeting or plan, with who does it and by when.
Family=layout
Since=6.0.15
Icon=task
CustomAttributes[]
CustomAttributes[]=owner
CustomAttributes[]=due
CustomAttributes[]=done
AttributeType[owner]=text
AttributeMax[owner]=120
AttributeLabel[owner]=Responsible
AttributeType[due]=date
AttributeLabel[due]=Due
AttributeType[done]=boolean
AttributeDefault[done]=false
AttributeLabel[done]=Done
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=owner
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="action_item" custom:done="false"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="action_item" done="false"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="action_item" done="maybe"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'action_item' at /section/paragraph[1]/custom[1]: The attribute 'done' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Aufgabe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `owner` | text | Textfeld (Verantwortlich, höchstens 120 Zeichen) | nein |
| `due` | date | Textfeld (Fällig) | nein |
| `done` | boolean | Kontrollkästchen (Erledigt) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/action_item-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-action-item" data-exp-tag="action_item"><span class="exp-tag-action-item__state">Open</span><div class="exp-tag-action-item__body"><p>Text</p></div><p class="exp-tag-action-item__meta"></p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-action-item" data-exp-tag="action_item"><span class="exp-tag-action-item__state">Open</span><div class="exp-tag-action-item__body"><p>Text</p></div><p class="exp-tag-action-item__meta"></p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-action-item" data-exp-tag="action_item"><span class="exp-tag-action-item__state">Open</span><div class="exp-tag-action-item__body"><p>Text</p></div><p class="exp-tag-action-item__meta"></p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "action_item",
    "tag": "action_item",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "owner",
        "type": "text",
        "value": null
      },
      {
        "name": "due",
        "type": "date",
        "value": null
      },
      {
        "name": "done",
        "type": "boolean",
        "value": "false"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
