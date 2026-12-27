# Satz (`theorem`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Satz, Lemma, Korollar, eine Proposition, Definition oder Vermutung in einem mathematischen Text.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[theorem]
Label=Theorem
Description=A theorem, lemma, corollary, proposition, definition or conjecture in a mathematical text.
Family=layout
Since=6.0.15
Icon=infinity
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=number
CustomAttributes[]=title
AttributeType[kind]=select
AttributeDefault[kind]=theorem
AttributeOptions[kind]=theorem;lemma;corollary;proposition;definition;conjecture
AttributeLabel[kind]=Kind
AttributeType[number]=text
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.]{1,16}$
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Name
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="theorem" custom:kind="theorem" custom:title="Name"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="theorem" kind="theorem" title="Name"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="theorem" kind="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'theorem' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: theorem, lemma, corollary, proposition, definition, conjecture.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Satz**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: theorem, lemma, corollary, proposition, definition, conjecture (Standard theorem) | nein |
| `number` | text | Textfeld (Nummer, höchstens 16 Zeichen) | nein |
| `title` | text | Textfeld (Name, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/theorem-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-theorem exp-tag-theorem--kind-theorem" data-exp-tag="theorem"><span class="exp-tag-theorem__head">Theorem (Name).</span><div class="exp-tag-theorem__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-theorem exp-tag-theorem--kind-theorem" data-exp-tag="theorem"><span class="exp-tag-theorem__head">Theorem (Name).</span><div class="exp-tag-theorem__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-theorem exp-tag-theorem--kind-theorem" data-exp-tag="theorem"><span class="exp-tag-theorem__head">Theorem (Name).</span><div class="exp-tag-theorem__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "theorem",
    "tag": "theorem",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "theorem"
      },
      {
        "name": "number",
        "type": "text",
        "value": null
      },
      {
        "name": "title",
        "type": "text",
        "value": "Name"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
