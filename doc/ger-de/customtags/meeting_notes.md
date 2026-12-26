# Besprechungsnotizen (`meeting_notes`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Notizen einer Besprechung mit Datum und Teilnehmenden, mit Entscheidungen und Aufgaben.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[meeting_notes]
Label=Meeting notes
Description=Notes of a meeting with its date and attendees, holding decisions and action items.
Family=layout
Since=6.0.15
Icon=meeting
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=date
CustomAttributes[]=attendees
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date
AttributeType[attendees]=text
AttributeMax[attendees]=500
AttributeLabel[attendees]=Attendees
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=attendees
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="meeting_notes" custom:title="Title" custom:date="2026-01-01"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="meeting_notes" title="Title" date="2026-01-01"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="meeting_notes" date="tomorrow"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'meeting_notes' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Besprechungsnotizen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | ja |
| `date` | date | Textfeld (Datum) | ja |
| `attendees` | text | Textfeld (Teilnehmende, höchstens 500 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/meeting_notes-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-meeting-notes" data-exp-tag="meeting_notes" aria-labelledby="exp-tag-meeting_notes-1"><h3 class="exp-tag-meeting-notes__title" id="exp-tag-meeting_notes-1">Title</h3><p class="exp-tag-meeting-notes__meta"><time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-meeting-notes__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-meeting-notes" data-exp-tag="meeting_notes" aria-labelledby="exp-tag-meeting_notes-1"><h3 class="exp-tag-meeting-notes__title" id="exp-tag-meeting_notes-1">Title</h3><p class="exp-tag-meeting-notes__meta"><time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-meeting-notes__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-meeting-notes" data-exp-tag="meeting_notes" aria-labelledby="exp-tag-meeting_notes-1"><h3 class="exp-tag-meeting-notes__title" id="exp-tag-meeting_notes-1">Title</h3><p class="exp-tag-meeting-notes__meta"><time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-meeting-notes__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "meeting_notes",
    "tag": "meeting_notes",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      },
      {
        "name": "attendees",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
