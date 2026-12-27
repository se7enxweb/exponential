# Zitatverweis (`citation`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzer Verweis im Text, etwa [1] oder (Müller 2020), der auf einen Eintrag des Literaturverzeichnisses verlinkt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[citation]
Label=Citation
Description=A short in-text reference, such as [1] or (Smith 2020), that links to an entry of the reference list.
Family=layout
Since=6.0.15
Icon=quote
CustomAttributes[]
CustomAttributes[]=key
AttributeType[key]=text
AttributeRequired[key]=true
AttributeDefault[key]=source
AttributeMax[key]=40
AttributeValidation[key]=^[a-z0-9][a-z0-9_-]{0,39}$
AttributeLabel[key]=Key
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>As shown <custom name="citation" custom:key="smith2020">[1]</custom>.</paragraph><paragraph><custom name="reference_list"><paragraph><custom name="reference_item" custom:key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>As shown <custom name="citation" key="smith2020">[1]</custom>.</paragraph><paragraph><custom name="reference_list"><paragraph><custom name="reference_item" key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom></paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="citation" key="xxxxxxxxxxxx...">x</custom>  <!-- 50 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'citation' at /section/paragraph[1]/custom[1]: The attribute 'key' must be at most 40 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zitatverweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `key` | text | Textfeld (Schlüssel, höchstens 40 Zeichen) | ja |

- `key`: Die Kennung der Quellenangabe.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/citation-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>As shown 
<a class="exp-tag exp-tag-citation" data-exp-tag="citation" href="#ref-smith2020" role="doc-biblioref">[1]</a>
.</p>
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-2"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-2">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**E-Mail**

```html
<p>As shown 
<a class="exp-tag exp-tag-citation" data-exp-tag="citation" href="#ref-smith2020" role="doc-biblioref">[1]</a>
.</p>
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-2"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-2">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**Druck und PDF**

```html
<p>As shown 
<a class="exp-tag exp-tag-citation" data-exp-tag="citation" href="#ref-smith2020" role="doc-biblioref">[1]</a>
.</p>
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-2"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-2">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "citation",
    "tag": "citation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "key",
        "type": "text",
        "value": "smith2020"
      }
    ],
    "errors": [],
    "text": "[1]",
    "children": []
  },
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
