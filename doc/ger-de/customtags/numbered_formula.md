# Nummerierte Formel (`numbered_formula`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Formel in eigener Zeile mit einer Nummer, auf die der Text verweisen kann. Verweisen Sie mit einem Link auf `#formula-` und die Nummer auf die Formel.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[numbered_formula]
Label=Numbered formula
Description=A formula on its own line with a number that the text can refer to.
Family=layout
Since=6.0.15
Icon=calculator
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=text
AttributeRequired[number]=true
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.]{1,16}$
AttributeLabel[number]=Number
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="numbered_formula" custom:number="1">a² + b² = c²</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="numbered_formula" number="1">a² + b² = c²</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="numbered_formula" number="xxxxxxxxxxxxxxxxxxxxxxxxxx">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'numbered_formula' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Nummerierte Formel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | text | Textfeld (Nummer, höchstens 16 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/numbered_formula-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-1"><span class="exp-tag-numbered-formula__body">a² + b² = c²</span> <span class="exp-tag-numbered-formula__number">(1)</span></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-1"><span class="exp-tag-numbered-formula__body">a² + b² = c²</span> <span class="exp-tag-numbered-formula__number">(1)</span></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-1"><span class="exp-tag-numbered-formula__body">a² + b² = c²</span> <span class="exp-tag-numbered-formula__number">(1)</span></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "numbered_formula",
    "tag": "numbered_formula",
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
    "text": "a² + b² = c²",
    "children": []
  }
]
```
