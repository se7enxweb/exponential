# Inhaltsbreite (`content_width`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Begrenzt die Zeilenlänge eines Abschnitts auf eine angenehme Lesebreite.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[content_width]
Label=Content width
Description=Limits the line length of a passage to a comfortable reading width.
Family=layout
Since=6.0.15
Icon=arrows
CustomAttributes[]
CustomAttributes[]=width
AttributeType[width]=select
AttributeDefault[width]=text
AttributeOptions[width]=narrow;text;wide
AttributeLabel[width]=Width
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="content_width" custom:width="text"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="content_width" width="text"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="content_width" width="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'content_width' at /section/paragraph[1]/custom[1]: The attribute 'width' must be one of: narrow, text, wide.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Inhaltsbreite**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `width` | select | Auswahlliste: narrow, text, wide (Standard text) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/content_width-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-content-width exp-tag-content-width--width-text" data-exp-tag="content_width"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-content-width exp-tag-content-width--width-text" data-exp-tag="content_width"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-content-width exp-tag-content-width--width-text" data-exp-tag="content_width"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "content_width",
    "tag": "content_width",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "width",
        "type": "select",
        "value": "text"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
