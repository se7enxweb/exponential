# Ruby-Annotation (`ruby_annotation`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine kleine Lesehilfe über Schriftzeichen, etwa Furigana über japanischen Kanji.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[ruby_annotation]
Label=Ruby annotation
Description=A small reading aid above characters, such as furigana for Japanese kanji.
Family=layout
Since=6.0.15
Icon=translate
CustomAttributes[]
CustomAttributes[]=reading
AttributeType[reading]=text
AttributeRequired[reading]=true
AttributeDefault[reading]=a
AttributeMax[reading]=120
AttributeLabel[reading]=Reading
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=reading
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="ruby_annotation" custom:reading="a">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="ruby_annotation" reading="a">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="ruby_annotation" reading="xxxxxxxxxxxx...">x</custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'ruby_annotation' at /section/paragraph[1]/custom[1]: The attribute 'reading' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Ruby-Annotation**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `reading` | text | Textfeld (Lesung, höchstens 120 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/ruby_annotation-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">Text<rp>(</rp><rt>a</rt><rp>)</rp></ruby>
 B</p>
```

**E-Mail**

```html
<p>A 
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">Text<rp>(</rp><rt>a</rt><rp>)</rp></ruby>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<ruby class="exp-tag exp-tag-ruby-annotation" data-exp-tag="ruby_annotation">Text<rp>(</rp><rt>a</rt><rp>)</rp></ruby>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "ruby_annotation",
    "tag": "ruby_annotation",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "reading",
        "type": "text",
        "value": "a"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
