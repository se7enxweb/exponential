# Senkrechter Text (`vertical_text`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Von oben nach unten gesetzter Text, wie in traditionellen chinesischen, japanischen oder koreanischen Layouts.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[vertical_text]
Label=Vertical text
Description=Text set top to bottom, as in traditional Chinese, Japanese or Korean layouts.
Family=layout
Since=6.0.15
Icon=arrows-vertical
CustomAttributes[]
CustomAttributes[]=lang
AttributeType[lang]=text
AttributeMax[lang]=35
AttributeValidation[lang]=^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$
AttributeLabel[lang]=Language code
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="vertical_text"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="vertical_text"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="vertical_text" lang="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 45 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'vertical_text' at /section/paragraph[1]/custom[1]: The attribute 'lang' must be at most 35 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Senkrechter Text**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lang` | text | Textfeld (Sprachcode, höchstens 35 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/vertical_text-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "vertical_text",
    "tag": "vertical_text",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lang",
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
