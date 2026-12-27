# Gruppe von Blöcken (`group_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Gruppiert mehrere Blöcke, damit sie gemeinsam verschoben, verschachtelt und gestaltet werden, ohne sichtbaren Rahmen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[group_block]
Label=Group
Description=Groups several blocks so they move, nest and are styled together, without a visible frame.
Family=layout
Since=6.0.15
Icon=collection
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="group_block"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="group_block"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="group_block" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'group_block' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Gruppe von Blöcken**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | nein |

- `label`: Nur wenn die Gruppe als Gruppe angesagt werden soll.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/group_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "group_block",
    "tag": "group_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
