# Anmerkung der Redaktion (`editor_note`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Anmerkung der Redaktion zum Text, seinem Zusammenhang oder seiner Entstehung.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[editor_note]
Label=Editor's note
Description=A note from the editors about the text, its context or how it was made.
Family=layout
Since=6.0.15
Icon=pencil-square
CustomAttributes[]
CustomAttributes[]=author
CustomAttributes[]=date
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="editor_note"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="editor_note"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="editor_note" date="tomorrow"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'editor_note' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Anmerkung der Redaktion**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `author` | text | Textfeld (Autor, höchstens 120 Zeichen) | nein |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/editor_note-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-editor-note" data-exp-tag="editor_note" role="note" aria-labelledby="exp-tag-editor_note-1"><p class="exp-tag-editor-note__title" id="exp-tag-editor_note-1">Editor’s note</p><div class="exp-tag-editor-note__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-editor-note" data-exp-tag="editor_note" role="note" aria-labelledby="exp-tag-editor_note-1"><p class="exp-tag-editor-note__title" id="exp-tag-editor_note-1">Editor’s note</p><div class="exp-tag-editor-note__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-editor-note" data-exp-tag="editor_note" role="note" aria-labelledby="exp-tag-editor_note-1"><p class="exp-tag-editor-note__title" id="exp-tag-editor_note-1">Editor’s note</p><div class="exp-tag-editor-note__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "editor_note",
    "tag": "editor_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "author",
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
    "text": "Text",
    "children": []
  }
]
```
