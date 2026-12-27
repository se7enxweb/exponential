# Umschrift (`transliteration`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Wort in lateinischen Buchstaben, das aus einer anderen Schrift stammt, mit der Sprache dieser Schrift.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[transliteration]
Label=Transliteration
Description=A word in Latin letters that comes from another script, with that script's language.
Family=layout
Since=6.0.15
Icon=alphabet-uppercase
CustomAttributes[]
CustomAttributes[]=lang
AttributeType[lang]=text
AttributeRequired[lang]=true
AttributeDefault[lang]=ru-Latn
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}-Latn$
AttributeLabel[lang]=Language code
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="transliteration" custom:lang="ru-Latn">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="transliteration" lang="ru-Latn">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="transliteration" lang="xxxxxxxxxxxx...">x</custom>  <!-- 45 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'transliteration' at /section/paragraph[1]/custom[1]: The attribute 'lang' must be at most 35 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Umschrift**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | ja |

- `lang`: Ein Sprachcode mit der Endung -Latn, etwa ru-Latn.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/transliteration-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<i class="exp-tag exp-tag-transliteration" data-exp-tag="transliteration" lang="ru-Latn">Text</i>
 B</p>
```

**E-Mail**

```html
<p>A 
<i class="exp-tag exp-tag-transliteration" data-exp-tag="transliteration" lang="ru-Latn">Text</i>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<i class="exp-tag exp-tag-transliteration" data-exp-tag="transliteration" lang="ru-Latn">Text</i>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "transliteration",
    "tag": "transliteration",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "lang",
        "type": "text",
        "value": "ru-Latn"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
