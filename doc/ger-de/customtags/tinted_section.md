# Farbiger Abschnitt (`tinted_section`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt auf farbigem Hintergrund, um ihn abzuheben.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[tinted_section]
Label=Tinted section
Description=A section on a colored background to set it apart.
Family=layout
Since=6.0.15
Icon=paint-bucket
CustomAttributes[]
CustomAttributes[]=color
CustomAttributes[]=title
AttributeType[color]=color
AttributeDefault[color]=neutral
AttributeLabel[color]=Color
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="tinted_section" custom:color="neutral" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="tinted_section" color="neutral" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="tinted_section" color="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'tinted_section' at /section/paragraph[1]/custom[1]: The attribute 'color' must be a color token: accent, neutral, info, success, warning, danger.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Farbiger Abschnitt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `color` | color | Auswahlliste (Farbe) | nein |
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/tinted_section-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-neutral" data-exp-tag="tinted_section"><p class="exp-tag-tinted-section__title" id="exp-tag-tinted_section-1">Title</p><div class="exp-tag-tinted-section__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-neutral" data-exp-tag="tinted_section"><p class="exp-tag-tinted-section__title" id="exp-tag-tinted_section-1">Title</p><div class="exp-tag-tinted-section__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-neutral" data-exp-tag="tinted_section"><p class="exp-tag-tinted-section__title" id="exp-tag-tinted_section-1">Title</p><div class="exp-tag-tinted-section__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "tinted_section",
    "tag": "tinted_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "neutral"
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
