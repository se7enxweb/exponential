# Kurzreferat (`abstract`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Abstract einer wissenschaftlichen Arbeit oder eines Berichts. Verwendet die DPUB-ARIA-Rolle `doc-abstract`.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[abstract]
Label=Abstract
Description=The abstract of a paper or report.
Family=layout
Since=6.0.15
Icon=file-earmark-text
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
<paragraph><custom name="abstract" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="abstract" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="abstract" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'abstract' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Kurzreferat**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Kurzreferat“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/abstract-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-abstract" data-exp-tag="abstract" role="doc-abstract" aria-labelledby="exp-tag-abstract-1"><h2 class="exp-tag-abstract__title" id="exp-tag-abstract-1">Title</h2><div class="exp-tag-abstract__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-abstract" data-exp-tag="abstract" role="doc-abstract" aria-labelledby="exp-tag-abstract-1"><h2 class="exp-tag-abstract__title" id="exp-tag-abstract-1">Title</h2><div class="exp-tag-abstract__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-abstract" data-exp-tag="abstract" role="doc-abstract" aria-labelledby="exp-tag-abstract-1"><h2 class="exp-tag-abstract__title" id="exp-tag-abstract-1">Title</h2><div class="exp-tag-abstract__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "abstract",
    "tag": "abstract",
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
