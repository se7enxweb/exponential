# Abkürzung (`abbreviation`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Abkürzung oder ein Akronym mit der vollen Form. Die volle Form steht im `title` eines `abbr`; schreiben Sie sie bei der ersten Verwendung auch im Text aus.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[abbreviation]
Label=Abbreviation
Description=An abbreviation or acronym with its full form.
Family=layout
Since=6.0.15
Icon=abbr
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeRequired[title]=true
AttributeDefault[title]=Full form
AttributeMax[title]=200
AttributeLabel[title]=Full form
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="abbreviation" custom:title="Full form">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="abbreviation" title="Full form">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="abbreviation" title="xxxxxxxxxxxx...">x</custom>  <!-- 210 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'abbreviation' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 200 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Abkürzung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Volle Form, höchstens 200 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/abbreviation-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<abbr class="exp-tag exp-tag-abbreviation" data-exp-tag="abbreviation" title="Full form">Text</abbr>
 B</p>
```

**E-Mail**

```html
<p>A 
<abbr class="exp-tag exp-tag-abbreviation" data-exp-tag="abbreviation" title="Full form">Text</abbr>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<abbr class="exp-tag exp-tag-abbreviation" data-exp-tag="abbreviation" title="Full form">Text</abbr>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "abbreviation",
    "tag": "abbreviation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Full form"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
