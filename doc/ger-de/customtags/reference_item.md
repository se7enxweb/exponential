# Quellenangabe (`reference_item`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Quelle in einem Literaturverzeichnis, auf die Zitate verlinken können.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[reference_item]
Label=Reference
Description=One source in a reference list, which citations can link to.
Family=layout
Since=6.0.15
Icon=reference
CustomAttributes[]
CustomAttributes[]=key
CustomAttributes[]=url
AttributeType[key]=text
AttributeRequired[key]=true
AttributeDefault[key]=source
AttributeMax[key]=40
AttributeValidation[key]=^[a-z0-9][a-z0-9_-]{0,39}$
AttributeLabel[key]=Key
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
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
<custom name="reference_item" key="xxxxxxxxxxxx...">x</custom>  <!-- 50 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'reference_item' at /section/paragraph[1]/custom[1]: The attribute 'key' must be at most 40 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Quellenangabe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `key` | text | Textfeld (Schlüssel, höchstens 40 Zeichen) | ja |
| `url` | text | Textfeld (Adresse) | nein |

- `key`: Kurze Kennung, auf die Zitat-Tags verweisen.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/reference_item-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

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
