# Scrollbox (`scroll_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Kasten begrenzter Höhe, dessen Inhalt scrollt, für lange Listen oder Rechtstexte. Eine benannte, fokussierbare Region, damit Tastaturnutzer sie scrollen können.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[scroll_box]
Label=Scroll box
Description=A box of limited height whose content scrolls, for long lists or legal text.
Family=layout
Since=6.0.15
Icon=arrows-vertical
CustomAttributes[]
CustomAttributes[]=label
CustomAttributes[]=height
AttributeType[label]=text
AttributeRequired[label]=true
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
AttributeType[height]=select
AttributeDefault[height]=medium
AttributeOptions[height]=small;medium;large
AttributeLabel[height]=Height
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="scroll_box" custom:label="Name for screen readers" custom:height="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="scroll_box" label="Name for screen readers" height="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="scroll_box" height="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'scroll_box' at /section/paragraph[1]/custom[1]: The attribute 'height' must be one of: small, medium, large.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Scrollbox**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | ja |
| `height` | select | Auswahlliste: small, medium, large (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/scroll_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-medium" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-medium" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-medium" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "scroll_box",
    "tag": "scroll_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Name for screen readers"
      },
      {
        "name": "height",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
