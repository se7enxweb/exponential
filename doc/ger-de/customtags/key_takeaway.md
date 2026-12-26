# Das Wichtigste (`key_takeaway`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Der eine Punkt, den der Leser behalten soll, vom Text abgesetzt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[key_takeaway]
Label=Key takeaway
Description=The one point the reader should remember, set apart from the text.
Family=layout
Since=6.0.15
Icon=key
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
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
<paragraph><custom name="key_takeaway" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="key_takeaway" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="key_takeaway" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'key_takeaway' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Das Wichtigste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Das Wichtigste“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/key_takeaway-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-key-takeaway" data-exp-tag="key_takeaway" role="note" aria-labelledby="exp-tag-key_takeaway-1"><p class="exp-tag-key-takeaway__title" id="exp-tag-key_takeaway-1">Title</p><div class="exp-tag-key-takeaway__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-key-takeaway" data-exp-tag="key_takeaway" role="note" aria-labelledby="exp-tag-key_takeaway-1"><p class="exp-tag-key-takeaway__title" id="exp-tag-key_takeaway-1">Title</p><div class="exp-tag-key-takeaway__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-key-takeaway" data-exp-tag="key_takeaway" role="note" aria-labelledby="exp-tag-key_takeaway-1"><p class="exp-tag-key-takeaway__title" id="exp-tag-key_takeaway-1">Title</p><div class="exp-tag-key-takeaway__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "key_takeaway",
    "tag": "key_takeaway",
    "library": true,
    "inline": false,
    "attributes": [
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
