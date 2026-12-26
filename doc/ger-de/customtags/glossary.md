# Glossar (`glossary`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt, der die Fachbegriffe eines Textes alphabetisch erklärt. Er nimmt die Tags [`definition_item`](definition_item.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[glossary]
Label=Glossary
Description=A section that explains the special terms of a text in alphabetical order.
Family=layout
Since=6.0.15
Icon=glossary
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=definition_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="glossary"><paragraph><custom name="definition_item" custom:term="Cache"><paragraph>Stored output for reuse.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="glossary"><paragraph><custom name="definition_item" term="Cache"><paragraph>Stored output for reuse.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="glossary" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'glossary' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Glossar**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Glossar“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/glossary-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-glossary" data-exp-tag="glossary" role="doc-glossary" aria-labelledby="exp-tag-glossary-1"><h2 class="exp-tag-glossary__title" id="exp-tag-glossary-1">Glossary</h2><dl class="exp-tag-glossary__list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Cache</dt><dd class="exp-tag-definition-item__text"><p>Stored output for reuse.</p></dd></div>
</dl></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-glossary" data-exp-tag="glossary" role="doc-glossary" aria-labelledby="exp-tag-glossary-1"><h2 class="exp-tag-glossary__title" id="exp-tag-glossary-1">Glossary</h2><dl class="exp-tag-glossary__list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Cache</dt><dd class="exp-tag-definition-item__text"><p>Stored output for reuse.</p></dd></div>
</dl></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-glossary" data-exp-tag="glossary" role="doc-glossary" aria-labelledby="exp-tag-glossary-1"><h2 class="exp-tag-glossary__title" id="exp-tag-glossary-1">Glossary</h2><dl class="exp-tag-glossary__list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Cache</dt><dd class="exp-tag-definition-item__text"><p>Stored output for reuse.</p></dd></div>
</dl></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "glossary",
    "tag": "glossary",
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
    "text": "Stored output for reuse.",
    "children": [
      {
        "name": "definition_item",
        "tag": "definition_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "term",
            "type": "text",
            "value": "Cache"
          }
        ],
        "errors": [],
        "text": "Stored output for reuse.",
        "children": []
      }
    ]
  }
]
```
