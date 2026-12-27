# Scrollreihe (`scroll_row`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Reihe von Elementen, die seitlich scrollt, wenn sie breiter als die Seite ist. Eine benannte, fokussierbare Region, damit Tastaturnutzer sie scrollen können.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[scroll_row]
Label=Scrolling row
Description=A row of items that scrolls sideways when it is wider than the page.
Family=layout
Since=6.0.15
Icon=arrows-expand-vertical
CustomAttributes[]
CustomAttributes[]=label
CustomAttributes[]=snap
AttributeType[label]=text
AttributeRequired[label]=true
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
AttributeType[snap]=boolean
AttributeDefault[snap]=true
AttributeLabel[snap]=Snap to items
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="scroll_row" custom:label="Name for screen readers" custom:snap="true"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="scroll_row" label="Name for screen readers" snap="true"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="scroll_row" snap="maybe"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'scroll_row' at /section/paragraph[1]/custom[1]: The attribute 'snap' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Scrollreihe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | ja |
| `snap` | boolean | Kontrollkästchen (An Elementen einrasten) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/scroll_row-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-scroll-row exp-tag-scroll-row--snap" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-scroll-row exp-tag-scroll-row--snap" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-scroll-row exp-tag-scroll-row--snap" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "scroll_row",
    "tag": "scroll_row",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Name for screen readers"
      },
      {
        "name": "snap",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
