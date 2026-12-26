# Schlagwörter (`keyword_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Schlagwörter einer Arbeit oder eines Artikels als kurze beschriftete Zeile.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[keyword_list]
Label=Keywords
Description=The keywords of a paper or article, shown as a short labelled line.
Family=layout
Since=6.0.15
Icon=keywords
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=60
AttributeLabel[title]=Title
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="keyword_list" custom:title="Title">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="keyword_list" title="Title">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="keyword_list" title="xxxxxxxxxxxx...">x</custom>  <!-- 70 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'keyword_list' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 60 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schlagwörter**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 60 Zeichen) | nein |

- `title`: Standard: „Schlagwörter“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/keyword_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">Title:</strong> Text</p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">Title:</strong> Text</p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">Title:</strong> Text</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "keyword_list",
    "tag": "keyword_list",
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
