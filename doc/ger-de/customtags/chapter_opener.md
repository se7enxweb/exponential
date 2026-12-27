# Kapitelanfang (`chapter_opener`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Anfang eines Kapitels mit Nummer, Titel und Untertitel.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[chapter_opener]
Label=Chapter opener
Description=The opening of a chapter with its number, title and subtitle.
Family=layout
Since=6.0.15
Icon=bookmark
CustomAttributes[]
CustomAttributes[]=number
CustomAttributes[]=title
CustomAttributes[]=subtitle
AttributeType[number]=text
AttributeMax[number]=16
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[subtitle]=text
AttributeMax[subtitle]=200
AttributeLabel[subtitle]=Subtitle
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=subtitle
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="chapter_opener" custom:title="Title"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="chapter_opener" title="Title"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="chapter_opener" number="xxxxxxxxxxxxxxxxxxxxxxxxxx"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'chapter_opener' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Kapitelanfang**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | text | Textfeld (Nummer, höchstens 16 Zeichen) | nein |
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | ja |
| `subtitle` | text | Textfeld (Untertitel, höchstens 200 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/chapter_opener-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<header class="exp-tag exp-tag-chapter-opener" data-exp-tag="chapter_opener"><h2 class="exp-tag-chapter-opener__title">Title</h2></header>
```

**E-Mail**

```html
<header class="exp-tag exp-tag-chapter-opener" data-exp-tag="chapter_opener"><h2 class="exp-tag-chapter-opener__title">Title</h2></header>
```

**Druck und PDF**

```html
<header class="exp-tag exp-tag-chapter-opener" data-exp-tag="chapter_opener"><h2 class="exp-tag-chapter-opener__title">Title</h2></header>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "chapter_opener",
    "tag": "chapter_opener",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": null
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "subtitle",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
