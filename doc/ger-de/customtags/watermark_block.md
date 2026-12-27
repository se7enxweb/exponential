# Wasserzeichen (`watermark_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Zeigt ein Wort wie „Entwurf“ oder „Muster“ blass hinter einem Block.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[watermark_block]
Label=Watermark
Description=Shows a word such as "Draft" or "Sample" faintly behind a block.
Family=layout
Since=6.0.15
Icon=droplet-half
CustomAttributes[]
CustomAttributes[]=word
AttributeType[word]=select
AttributeDefault[word]=draft
AttributeOptions[word]=draft;sample;copy;confidential;void
AttributeLabel[word]=Word
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="watermark_block" custom:word="draft"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="watermark_block" word="draft"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="watermark_block" word="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'watermark_block' at /section/paragraph[1]/custom[1]: The attribute 'word' must be one of: draft, sample, copy, confidential, void.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Wasserzeichen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `word` | select | Auswahlliste: draft, sample, copy, confidential, void (Standard draft) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/watermark_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-watermark-block exp-tag-watermark-block--word-draft" data-exp-tag="watermark_block" data-exp-watermark="Draft"><p class="exp-tag-sr">Draft</p><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-watermark-block exp-tag-watermark-block--word-draft" data-exp-tag="watermark_block" data-exp-watermark="Draft"><p class="exp-tag-sr">Draft</p><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-watermark-block exp-tag-watermark-block--word-draft" data-exp-tag="watermark_block" data-exp-watermark="Draft"><p class="exp-tag-sr">Draft</p><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "watermark_block",
    "tag": "watermark_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "word",
        "type": "select",
        "value": "draft"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
