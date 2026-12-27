# Randbox (`aside_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ergänzender Inhalt neben dem Haupttext, etwa Hintergrund oder eine Nebengeschichte. Eine `aside`-Landmarke, benannt nach ihrem Titel.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[aside_box]
Label=Aside box
Description=Related content beside the main text, such as background or a side story.
Family=layout
Since=6.0.15
Icon=layout-sidebar-reverse
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=position
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[position]=select
AttributeDefault[position]=inline
AttributeOptions[position]=inline;start;end
AttributeLabel[position]=Position
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="aside_box" custom:title="Title" custom:position="inline"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="aside_box" title="Title" position="inline"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="aside_box" position="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'aside_box' at /section/paragraph[1]/custom[1]: The attribute 'position' must be one of: inline, start, end.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Randbox**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |
| `position` | select | Auswahlliste: inline, start, end (Standard inline) | nein |

- `position`: start und end lassen die Box auf breiten Bildschirmen umfließen.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/aside_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-aside-box exp-tag-aside-box--position-inline" data-exp-tag="aside_box" aria-labelledby="exp-tag-aside_box-1"><p class="exp-tag-aside-box__title" id="exp-tag-aside_box-1">Title</p><div class="exp-tag-aside-box__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-aside-box exp-tag-aside-box--position-inline" data-exp-tag="aside_box" aria-labelledby="exp-tag-aside_box-1"><p class="exp-tag-aside-box__title" id="exp-tag-aside_box-1">Title</p><div class="exp-tag-aside-box__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-aside-box exp-tag-aside-box--position-inline" data-exp-tag="aside_box" aria-labelledby="exp-tag-aside_box-1"><p class="exp-tag-aside-box__title" id="exp-tag-aside_box-1">Title</p><div class="exp-tag-aside-box__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "aside_box",
    "tag": "aside_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "position",
        "type": "select",
        "value": "inline"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
