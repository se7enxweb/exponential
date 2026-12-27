# Motto (`epigraph`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzes Zitat am Anfang eines Textes oder Kapitels, das sein Thema anklingen lässt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[epigraph]
Label=Epigraph
Description=A short quotation at the start of a text or chapter that sets its theme.
Family=layout
Since=6.0.15
Icon=chat-square-quote
CustomAttributes[]
CustomAttributes[]=author
CustomAttributes[]=source
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
AttributeType[source]=text
AttributeMax[source]=160
AttributeLabel[source]=Source
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=Quotation
SchemaProperty[]
SchemaProperty[text]=@content
SchemaProperty[creator]=author
SearchText[]
SearchText[]=author
SearchText[]=source
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="epigraph"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="epigraph"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="epigraph" author="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'epigraph' at /section/paragraph[1]/custom[1]: The attribute 'author' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Motto**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `author` | text | Textfeld (Autor, höchstens 120 Zeichen) | nein |
| `source` | text | Textfeld (Quelle, höchstens 160 Zeichen) | nein |

- `source`: Das Werk, aus dem das Zitat stammt.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/epigraph-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-epigraph" data-exp-tag="epigraph" role="doc-epigraph"><blockquote class="exp-tag-epigraph__text"><p>Text</p></blockquote></figure><script type="application/ld+json">{"@context":"https://schema.org","@type":"Quotation","text":"Text"}</script>
```

**E-Mail**

```html
<figure class="exp-tag exp-tag-epigraph" data-exp-tag="epigraph" role="doc-epigraph"><blockquote class="exp-tag-epigraph__text"><p>Text</p></blockquote></figure>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-epigraph" data-exp-tag="epigraph" role="doc-epigraph"><blockquote class="exp-tag-epigraph__text"><p>Text</p></blockquote></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "epigraph",
    "tag": "epigraph",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "author",
        "type": "text",
        "value": null
      },
      {
        "name": "source",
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
