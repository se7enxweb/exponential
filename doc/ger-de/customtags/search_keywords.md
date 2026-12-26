# Suchbegriffe (`search_keywords`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Zusätzliche Wörter, unter denen die Suche die Seite findet; sie werden nicht angezeigt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[search_keywords]
Label=Search keywords
Description=Extra words under which the search finds the page; they are not shown.
Family=layout
Since=6.0.15
Icon=search
CustomAttributes[]
CustomAttributes[]=keywords
AttributeType[keywords]=text
AttributeRequired[keywords]=true
AttributeDefault[keywords]=keyword
AttributeMax[keywords]=500
AttributeLabel[keywords]=Keywords
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=keywords
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="search_keywords" custom:keywords="keyword"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="search_keywords" keywords="keyword"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="search_keywords" keywords="xxxxxxxxxxxx...">x</custom>  <!-- 510 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'search_keywords' at /section/paragraph[1]/custom[1]: The attribute 'keywords' must be at most 500 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Suchbegriffe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `keywords` | text | Textfeld (Suchbegriffe, höchstens 500 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/search_keywords-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-search-keywords" data-exp-tag="search_keywords" hidden></span>
 B</p>
```

**E-Mail**

```html
<p>A 

 B</p>
```

**Druck und PDF**

```html
<p>A 

 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "search_keywords",
    "tag": "search_keywords",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "keywords",
        "type": "text",
        "value": "keyword"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
