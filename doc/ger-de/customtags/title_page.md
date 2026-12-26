# Titelseite (`title_page`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Titelseite eines Berichts oder langen Dokuments: Titel, Untertitel, Autor, Organisation und Datum.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[title_page]
Label=Title page
Description=The title page of a report or long document: title, subtitle, author, organization and date.
Family=layout
Since=6.0.15
Icon=title-page
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=subtitle
CustomAttributes[]=author
CustomAttributes[]=organization
CustomAttributes[]=date
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Title
AttributeType[subtitle]=text
AttributeMax[subtitle]=200
AttributeLabel[subtitle]=Subtitle
AttributeType[author]=text
AttributeMax[author]=160
AttributeLabel[author]=Author
AttributeType[organization]=text
AttributeMax[organization]=160
AttributeLabel[organization]=Organization
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=subtitle
SearchText[]=author
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="title_page" custom:title="Title"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="title_page" title="Title"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="title_page" date="tomorrow"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'title_page' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Titelseite**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 200 Zeichen) | ja |
| `subtitle` | text | Textfeld (Untertitel, höchstens 200 Zeichen) | nein |
| `author` | text | Textfeld (Autor, höchstens 160 Zeichen) | nein |
| `organization` | text | Textfeld (Organisation, höchstens 160 Zeichen) | nein |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/title_page-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<header class="exp-tag exp-tag-title-page" data-exp-tag="title_page"><h1 class="exp-tag-title-page__title">Title</h1></header>
```

**E-Mail**

```html
<header class="exp-tag exp-tag-title-page" data-exp-tag="title_page"><h1 class="exp-tag-title-page__title">Title</h1></header>
```

**Druck und PDF**

```html
<header class="exp-tag exp-tag-title-page" data-exp-tag="title_page"><h1 class="exp-tag-title-page__title">Title</h1></header>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "title_page",
    "tag": "title_page",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "subtitle",
        "type": "text",
        "value": null
      },
      {
        "name": "author",
        "type": "text",
        "value": null
      },
      {
        "name": "organization",
        "type": "text",
        "value": null
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
