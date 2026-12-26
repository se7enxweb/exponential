# Interlineare Glossierung (`interlinear_gloss`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein sprachwissenschaftliches Beispiel mit Originalzeile, Wort-für-Wort-Glossierung und freier Übersetzung. Folgt den Leipzig Glossing Rules.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[interlinear_gloss]
Label=Interlinear gloss
Description=A linguistic example with the original line, a word-by-word gloss and a free translation.
Family=layout
Since=6.0.15
Icon=interlinear
CustomAttributes[]
CustomAttributes[]=original
CustomAttributes[]=gloss
CustomAttributes[]=translation
CustomAttributes[]=lang
AttributeType[original]=text
AttributeRequired[original]=true
AttributeDefault[original]=original
AttributeMax[original]=300
AttributeLabel[original]=Original line
AttributeType[gloss]=text
AttributeRequired[gloss]=true
AttributeDefault[gloss]=gloss
AttributeMax[gloss]=300
AttributeLabel[gloss]=Word-by-word gloss
AttributeType[translation]=text
AttributeMax[translation]=300
AttributeLabel[translation]=Translation
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=original
SearchText[]=translation
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="interlinear_gloss" custom:original="original" custom:gloss="gloss"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="interlinear_gloss" original="original" gloss="gloss"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="interlinear_gloss" original="xxxxxxxxxxxx..."></custom>  <!-- 310 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'interlinear_gloss' at /section/paragraph[1]/custom[1]: The attribute 'original' must be at most 300 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Interlineare Glossierung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `original` | text | Textfeld (Originalzeile, höchstens 300 Zeichen) | ja |
| `gloss` | text | Textfeld (Wort-für-Wort-Glossierung, höchstens 300 Zeichen) | ja |
| `translation` | text | Textfeld (Übersetzung, höchstens 300 Zeichen) | nein |
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | nein |

- `lang`: Sprache der Originalzeile.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/interlinear_gloss-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-interlinear-gloss" data-exp-tag="interlinear_gloss"><p class="exp-tag-interlinear-gloss__original">original</p><p class="exp-tag-interlinear-gloss__gloss">gloss</p></figure>
```

**E-Mail**

```html
<figure class="exp-tag exp-tag-interlinear-gloss" data-exp-tag="interlinear_gloss"><p class="exp-tag-interlinear-gloss__original">original</p><p class="exp-tag-interlinear-gloss__gloss">gloss</p></figure>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-interlinear-gloss" data-exp-tag="interlinear_gloss"><p class="exp-tag-interlinear-gloss__original">original</p><p class="exp-tag-interlinear-gloss__gloss">gloss</p></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "interlinear_gloss",
    "tag": "interlinear_gloss",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "original",
        "type": "text",
        "value": "original"
      },
      {
        "name": "gloss",
        "type": "text",
        "value": "gloss"
      },
      {
        "name": "translation",
        "type": "text",
        "value": null
      },
      {
        "name": "lang",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
