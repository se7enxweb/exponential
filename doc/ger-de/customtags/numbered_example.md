# Nummeriertes Beispiel (`numbered_example`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein mit (1), (2) ... nummerierter Beispielsatz, auf den der Text verweisen kann, wie in der Sprachwissenschaft.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[numbered_example]
Label=Numbered example
Description=An example sentence numbered (1), (2) ... so the text can refer to it, as in linguistics.
Family=layout
Since=6.0.15
Icon=example-number
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=text
AttributeRequired[number]=true
AttributeDefault[number]=1
AttributeMax[number]=8
AttributeValidation[number]=^[0-9]{1,4}[a-z]?$
AttributeLabel[number]=Number
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="numbered_example" custom:number="1"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="numbered_example" number="1"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="numbered_example" number="xxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'numbered_example' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 8 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Nummeriertes Beispiel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | text | Textfeld (Nummer, höchstens 8 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/numbered_example-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-1"><span class="exp-tag-numbered-example__number">(1)</span><div class="exp-tag-numbered-example__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-1"><span class="exp-tag-numbered-example__number">(1)</span><div class="exp-tag-numbered-example__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-1"><span class="exp-tag-numbered-example__number">(1)</span><div class="exp-tag-numbered-example__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "numbered_example",
    "tag": "numbered_example",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
