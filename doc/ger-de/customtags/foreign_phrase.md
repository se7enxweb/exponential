# Fremdsprachige Wendung (`foreign_phrase`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Ein Wort oder eine Wendung in einer anderen Sprache, damit Screenreader sie richtig aussprechen. Erfüllt WCAG 3.1.2 (Sprache von Teilen).

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[foreign_phrase]
Label=Foreign phrase
Description=A word or phrase in another language, so screen readers pronounce it correctly.
Family=layout
Since=6.0.15
Icon=translate
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=lang
CustomAttributes[]=italic
AttributeType[lang]=text
AttributeRequired[lang]=true
AttributeDefault[lang]=en
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
AttributeType[italic]=boolean
AttributeDefault[italic]=true
AttributeLabel[italic]=In italics
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="foreign_phrase" custom:lang="en" custom:italic="true">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="foreign_phrase" lang="en" italic="true">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="foreign_phrase" italic="maybe">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'foreign_phrase' at /section/paragraph[1]/custom[1]: The attribute 'italic' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fremdsprachige Wendung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | ja |
| `italic` | boolean | Kontrollkästchen (Kursiv) | nein |

- `lang`: Ein Sprachcode wie fr, de oder pt-BR.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/foreign_phrase-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-foreign-phrase exp-tag-foreign-phrase--italic" data-exp-tag="foreign_phrase" lang="en">Text</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-foreign-phrase exp-tag-foreign-phrase--italic" data-exp-tag="foreign_phrase" lang="en">Text</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-foreign-phrase exp-tag-foreign-phrase--italic" data-exp-tag="foreign_phrase" lang="en">Text</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "foreign_phrase",
    "tag": "foreign_phrase",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": "en"
      },
      {
        "name": "italic",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
