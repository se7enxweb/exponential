# Literaturverzeichnis (`reference_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Liste der Quellen, die ein Text zitiert. Er nimmt die Tags [`reference_item`](reference_item.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[reference_list]
Label=Reference list
Description=The list of sources a text cites.
Family=layout
Since=6.0.15
Icon=bibliography
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=reference_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="reference_list"><paragraph><custom name="reference_item" custom:key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="reference_list"><paragraph><custom name="reference_item" key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="reference_list" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'reference_list' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Literaturverzeichnis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Quellen“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/reference_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-1"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-1">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-1"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-1">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-1"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-1">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "reference_list",
    "tag": "reference_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Smith, J. (2020). A book.",
    "children": [
      {
        "name": "reference_item",
        "tag": "reference_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "key",
            "type": "text",
            "value": "smith2020"
          },
          {
            "name": "url",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Smith, J. (2020). A book.",
        "children": []
      }
    ]
  }
]
```
