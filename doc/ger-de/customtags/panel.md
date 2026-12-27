# Tafel (`panel`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Ein gerahmter Kasten, der zusammengehörige Inhalte gruppiert.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[panel]
Label=Panel
Description=A framed box that groups related content.
Family=layout
Since=6.0.15
Icon=window
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=variant
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[variant]=select
AttributeDefault[variant]=bordered
AttributeOptions[variant]=bordered;plain;raised;tinted
AttributeLabel[variant]=Style
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="panel" custom:title="Title" custom:variant="bordered"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="panel" title="Title" variant="bordered"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="panel" variant="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'panel' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: bordered, plain, raised, tinted.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Tafel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |
| `variant` | select | Auswahlliste: bordered, plain, raised, tinted (Standard bordered) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/panel-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-panel exp-tag-panel--bordered" data-exp-tag="panel"><p class="exp-tag-panel__title" id="exp-tag-panel-1">Title</p><div class="exp-tag-panel__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-panel exp-tag-panel--bordered" data-exp-tag="panel"><p class="exp-tag-panel__title" id="exp-tag-panel-1">Title</p><div class="exp-tag-panel__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-panel exp-tag-panel--bordered" data-exp-tag="panel"><p class="exp-tag-panel__title" id="exp-tag-panel-1">Title</p><div class="exp-tag-panel__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "panel",
    "tag": "panel",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "variant",
        "type": "select",
        "value": "bordered"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
