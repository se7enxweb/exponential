# Layout mit Seitenleiste (`sidebar_layout`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein schmaler Seitenteil neben einem breiten Hauptteil; der erste Block darin ist der Seitenteil.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[sidebar_layout]
Label=Sidebar layout
Description=A narrow side part next to a wide main part; the first block inside is the side part.
Family=layout
Since=6.0.15
Icon=layout-sidebar
CustomAttributes[]
CustomAttributes[]=side
CustomAttributes[]=side_width
AttributeType[side]=select
AttributeDefault[side]=start
AttributeOptions[side]=start;end
AttributeLabel[side]=Side
AttributeType[side_width]=select
AttributeDefault[side_width]=medium
AttributeOptions[side_width]=narrow;medium;wide
AttributeLabel[side_width]=Side width
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="sidebar_layout"><paragraph>Side part.</paragraph><paragraph>Main part with the longer text.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="sidebar_layout"><paragraph>Side part.</paragraph><paragraph>Main part with the longer text.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="sidebar_layout" side="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'sidebar_layout' at /section/paragraph[1]/custom[1]: The attribute 'side' must be one of: start, end.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Layout mit Seitenleiste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `side` | select | Auswahlliste: start, end (Standard start) | nein |
| `side_width` | select | Auswahlliste: narrow, medium, wide (Standard medium) | nein |

- `side`: Wo der Seitenteil auf breiten Bildschirmen steht.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/sidebar_layout-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-start exp-tag-sidebar-layout--side-width-medium" data-exp-tag="sidebar_layout"><p>Side part.</p><p>Main part with the longer text.</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-start exp-tag-sidebar-layout--side-width-medium" data-exp-tag="sidebar_layout"><p>Side part.</p><p>Main part with the longer text.</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-start exp-tag-sidebar-layout--side-width-medium" data-exp-tag="sidebar_layout"><p>Side part.</p><p>Main part with the longer text.</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "sidebar_layout",
    "tag": "sidebar_layout",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "side",
        "type": "select",
        "value": "start"
      },
      {
        "name": "side_width",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Side part. Main part with the longer text.",
    "children": []
  }
]
```
