# Dokumentauszug (`document_excerpt`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein wiedergegebener Auszug aus einem Dokument, Brief oder einer Akte, mit Quelle.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[document_excerpt]
Label=Document excerpt
Description=An excerpt reproduced from a document, letter or record, with its source.
Family=layout
Since=6.0.15
Icon=file-earmark-text
CustomAttributes[]
CustomAttributes[]=source
CustomAttributes[]=url
AttributeType[source]=text
AttributeMax[source]=200
AttributeLabel[source]=Source
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=source
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="document_excerpt"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="document_excerpt"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="document_excerpt" source="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 210 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'document_excerpt' at /section/paragraph[1]/custom[1]: The attribute 'source' must be at most 200 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Dokumentauszug**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `source` | text | Textfeld (Quelle, höchstens 200 Zeichen) | nein |
| `url` | text | Textfeld (Adresse) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/document_excerpt-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-document-excerpt" data-exp-tag="document_excerpt"><blockquote class="exp-tag-document-excerpt__text"><p>Text</p></blockquote></figure>
```

**E-Mail**

```html
<figure class="exp-tag exp-tag-document-excerpt" data-exp-tag="document_excerpt"><blockquote class="exp-tag-document-excerpt__text"><p>Text</p></blockquote></figure>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-document-excerpt" data-exp-tag="document_excerpt"><blockquote class="exp-tag-document-excerpt__text"><p>Text</p></blockquote></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "document_excerpt",
    "tag": "document_excerpt",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "source",
        "type": "text",
        "value": null
      },
      {
        "name": "url",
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
