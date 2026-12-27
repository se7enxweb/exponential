# Beispiel (`example_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein ausgearbeitetes Beispiel, das den umgebenden Text veranschaulicht.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[example_box]
Label=Example
Description=A worked example that illustrates the text around it.
Family=layout
Since=6.0.15
Icon=lightbulb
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
<paragraph><custom name="example_box" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="example_box" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="example_box" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'example_box' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Beispiel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Beispiel“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/example_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-example-box" data-exp-tag="example_box" role="doc-example" aria-labelledby="exp-tag-example_box-1"><p class="exp-tag-example-box__title" id="exp-tag-example_box-1">Title</p><div class="exp-tag-example-box__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-example-box" data-exp-tag="example_box" role="doc-example" aria-labelledby="exp-tag-example_box-1"><p class="exp-tag-example-box__title" id="exp-tag-example_box-1">Title</p><div class="exp-tag-example-box__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-example-box" data-exp-tag="example_box" role="doc-example" aria-labelledby="exp-tag-example_box-1"><p class="exp-tag-example-box__title" id="exp-tag-example_box-1">Title</p><div class="exp-tag-example-box__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "example_box",
    "tag": "example_box",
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
