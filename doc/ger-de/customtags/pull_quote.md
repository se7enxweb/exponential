# Herausgestelltes Zitat (`pull_quote`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein markanter Satz aus dem Text, in großer Schrift wiederholt, um den Blick zu fangen. Für Screenreader verborgen (`aria-hidden`), weil der Satz schon im Text steht.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[pull_quote]
Label=Pull quote
Description=A striking sentence from the text, repeated in large type to catch the eye.
Family=layout
Since=6.0.15
Icon=chat-square-quote
CustomAttributes[]
CustomAttributes[]=author
CustomAttributes[]=alignment
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
AttributeType[alignment]=select
AttributeDefault[alignment]=center
AttributeOptions[alignment]=center;start;end
AttributeLabel[alignment]=Alignment
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=Quotation
SchemaProperty[]
SchemaProperty[text]=@content
SchemaProperty[creator]=author
SearchText[]
SearchText[]=author
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="pull_quote" custom:alignment="center"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="pull_quote" alignment="center"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="pull_quote" author="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'pull_quote' at /section/paragraph[1]/custom[1]: The attribute 'author' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Herausgestelltes Zitat**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `author` | text | Textfeld (Autor, höchstens 120 Zeichen) | nein |
| `alignment` | select | Auswahlliste: center, start, end (Standard center) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/pull_quote-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-pull-quote exp-tag-pull-quote--align-" data-exp-tag="pull_quote" role="doc-pullquote" aria-hidden="true"><blockquote class="exp-tag-pull-quote__text"><p>Text</p></blockquote></figure><script type="application/ld+json">{"@context":"https://schema.org","@type":"Quotation","text":"Text"}</script>
```

**E-Mail**

```html
<figure class="exp-tag exp-tag-pull-quote exp-tag-pull-quote--align-" data-exp-tag="pull_quote" role="doc-pullquote" aria-hidden="true"><blockquote class="exp-tag-pull-quote__text"><p>Text</p></blockquote></figure>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-pull-quote exp-tag-pull-quote--align-" data-exp-tag="pull_quote" role="doc-pullquote" aria-hidden="true"><blockquote class="exp-tag-pull-quote__text"><p>Text</p></blockquote></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "pull_quote",
    "tag": "pull_quote",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "author",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
