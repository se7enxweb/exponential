# Definitionsliste (`definition_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Begriffe mit ihren Erklärungen, etwa Einstellungen mit ihrer Wirkung. Er nimmt die Tags [`definition_item`](definition_item.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[definition_list]
Label=Definition list
Description=Terms with their explanations, such as settings with what they do.
Family=layout
Since=6.0.15
Icon=definition-list
CustomAttributes[]
CustomAttributes[]=layout
AttributeType[layout]=select
AttributeDefault[layout]=stacked
AttributeOptions[layout]=stacked;side_by_side
AttributeLabel[layout]=Layout
Contains=block
AllowedChildren[]
AllowedChildren[]=definition_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="definition_list" custom:layout="stacked"><paragraph><custom name="definition_item" custom:term="Siteaccess"><paragraph>A configured entry to the site.</paragraph></custom></paragraph><paragraph><custom name="definition_item" custom:term="Node"><paragraph>A place in the content tree.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="definition_list" layout="stacked"><paragraph><custom name="definition_item" term="Siteaccess"><paragraph>A configured entry to the site.</paragraph></custom></paragraph><paragraph><custom name="definition_item" term="Node"><paragraph>A place in the content tree.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="definition_list" layout="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'definition_list' at /section/paragraph[1]/custom[1]: The attribute 'layout' must be one of: stacked, side_by_side.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Definitionsliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `layout` | select | Auswahlliste: stacked, side_by_side (Standard stacked) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/definition_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<dl class="exp-tag exp-tag-definition-list exp-tag-definition-list--layout-stacked" data-exp-tag="definition_list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Siteaccess</dt><dd class="exp-tag-definition-item__text"><p>A configured entry to the site.</p></dd></div>

<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Node</dt><dd class="exp-tag-definition-item__text"><p>A place in the content tree.</p></dd></div>
</dl>
```

**E-Mail**

```html
<dl class="exp-tag exp-tag-definition-list exp-tag-definition-list--layout-stacked" data-exp-tag="definition_list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Siteaccess</dt><dd class="exp-tag-definition-item__text"><p>A configured entry to the site.</p></dd></div>

<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Node</dt><dd class="exp-tag-definition-item__text"><p>A place in the content tree.</p></dd></div>
</dl>
```

**Druck und PDF**

```html
<dl class="exp-tag exp-tag-definition-list exp-tag-definition-list--layout-stacked" data-exp-tag="definition_list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Siteaccess</dt><dd class="exp-tag-definition-item__text"><p>A configured entry to the site.</p></dd></div>

<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Node</dt><dd class="exp-tag-definition-item__text"><p>A place in the content tree.</p></dd></div>
</dl>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "definition_list",
    "tag": "definition_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "layout",
        "type": "select",
        "value": "stacked"
      }
    ],
    "errors": [],
    "text": "A configured entry to the site. A place in the content tree.",
    "children": [
      {
        "name": "definition_item",
        "tag": "definition_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "term",
            "type": "text",
            "value": "Siteaccess"
          }
        ],
        "errors": [],
        "text": "A configured entry to the site.",
        "children": []
      },
      {
        "name": "definition_item",
        "tag": "definition_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "term",
            "type": "text",
            "value": "Node"
          }
        ],
        "errors": [],
        "text": "A place in the content tree.",
        "children": []
      }
    ]
  }
]
```
