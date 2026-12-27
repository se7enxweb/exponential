# Symbolbox (`icon_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzer Text mit Überschrift und einem Symbol darüber, für Merkmale oder Kernpunkte.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[icon_box]
Label=Icon box
Description=A short text with a heading and a symbol above it, for features or key points.
Family=layout
Since=6.0.15
Icon=info-square
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=symbol
CustomAttributes[]=color
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[symbol]=select
AttributeDefault[symbol]=star
AttributeOptions[symbol]=star;check;info;bolt;heart;shield;globe;clock;leaf;chat
AttributeLabel[symbol]=Symbol
AttributeType[color]=color
AttributeDefault[color]=accent
AttributeLabel[color]=Color
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="icon_box" custom:title="Title" custom:symbol="star" custom:color="accent"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="icon_box" title="Title" symbol="star" color="accent"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="icon_box" symbol="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'icon_box' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: star, check, info, bolt, heart, shield, globe, clock, leaf, chat.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Symbolbox**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | ja |
| `symbol` | select | Auswahlliste: star, check, info, bolt, heart, shield, globe, clock, leaf, chat (Standard star) | nein |
| `color` | color | Auswahlliste (Farbe) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/icon_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-icon-box exp-tag-icon-box--symbol-star exp-tag-icon-box--color-accent" data-exp-tag="icon_box"><span class="exp-tag-icon-box__symbol" aria-hidden="true"></span><h3 class="exp-tag-icon-box__title">Title</h3><div class="exp-tag-icon-box__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-icon-box exp-tag-icon-box--symbol-star exp-tag-icon-box--color-accent" data-exp-tag="icon_box"><span class="exp-tag-icon-box__symbol" aria-hidden="true"></span><h3 class="exp-tag-icon-box__title">Title</h3><div class="exp-tag-icon-box__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-icon-box exp-tag-icon-box--symbol-star exp-tag-icon-box--color-accent" data-exp-tag="icon_box"><span class="exp-tag-icon-box__symbol" aria-hidden="true"></span><h3 class="exp-tag-icon-box__title">Title</h3><div class="exp-tag-icon-box__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "icon_box",
    "tag": "icon_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "symbol",
        "type": "select",
        "value": "star"
      },
      {
        "name": "color",
        "type": "color",
        "value": "accent"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
