# Definierter Begriff (`glossary_term`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Stelle, an der ein Begriff definiert wird, mit kurzer Definition für Leser und Suchmaschinen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[glossary_term]
Label=Defined term
Description=The place where a term is defined, with a short definition for readers and search engines.
Family=layout
Since=6.0.15
Icon=journal-text
CustomAttributes[]
CustomAttributes[]=definition
CustomAttributes[]=url
AttributeType[definition]=text
AttributeMax[definition]=300
AttributeLabel[definition]=Definition
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SchemaType=DefinedTerm
SchemaProperty[]
SchemaProperty[name]=@content
SchemaProperty[description]=definition
SchemaProperty[url]=url
SearchText[]
SearchText[]=definition
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="glossary_term">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="glossary_term">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="glossary_term" definition="xxxxxxxxxxxx...">x</custom>  <!-- 310 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'glossary_term' at /section/paragraph[1]/custom[1]: The attribute 'definition' must be at most 300 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Definierter Begriff**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `definition` | text | Textfeld (Erklärung, höchstens 300 Zeichen) | nein |
| `url` | text | Textfeld (Adresse) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/glossary_term-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term">Text</dfn><script type="application/ld+json">{"@context":"https://schema.org","@type":"DefinedTerm","name":"Text"}</script>
 B</p>
```

**E-Mail**

```html
<p>A 
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term">Text</dfn>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<dfn class="exp-tag exp-tag-glossary-term" data-exp-tag="glossary_term">Text</dfn>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "glossary_term",
    "tag": "glossary_term",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "definition",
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
