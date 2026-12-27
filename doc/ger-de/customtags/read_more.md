# Weiterlesen (`read_more`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Zeigt die ersten Zeilen eines langen Abschnitts und den Rest, wenn der Leser es wünscht. Der ganze Text steht in der Seite; ohne JavaScript wird er vollständig gezeigt. Das Modul `customtags/read_more.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[read_more]
Label=Read more
Description=Shows the first lines of a long passage and the rest after the reader asks for it.
Family=layout
Since=6.0.15
Icon=arrow-right-circle
CustomAttributes[]
CustomAttributes[]=lines
CustomAttributes[]=label
AttributeType[lines]=select
AttributeDefault[lines]=five
AttributeOptions[lines]=three;five;eight
AttributeLabel[lines]=Lines shown first
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Button text
Contains=block
JavaScript[]
JavaScript[]=customtags/read_more.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="read_more" custom:lines="five"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="read_more" lines="five"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="read_more" lines="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'read_more' at /section/paragraph[1]/custom[1]: The attribute 'lines' must be one of: three, five, eight.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Weiterlesen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `lines` | select | Auswahlliste: three, five, eight (Standard five) | nein |
| `label` | text | Textfeld (Schaltflächentext, höchstens 60 Zeichen) | nein |

- `label`: Standard: „Weiterlesen“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/read_more-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-read-more exp-tag-read-more--lines-five" data-exp-tag="read_more" id="exp-tag-read_more-1"><div class="exp-tag-read-more__body"><p>Text</p></div><button type="button" class="exp-tag-read-more__toggle" aria-expanded="false" aria-controls="exp-tag-read_more-1" hidden>Read more</button></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-read-more exp-tag-read-more--lines-five" data-exp-tag="read_more" id="exp-tag-read_more-1"><div class="exp-tag-read-more__body"><p>Text</p></div><button type="button" class="exp-tag-read-more__toggle" aria-expanded="false" aria-controls="exp-tag-read_more-1" hidden>Read more</button></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-read-more exp-tag-read-more--lines-five" data-exp-tag="read_more" id="exp-tag-read_more-1"><div class="exp-tag-read-more__body"><p>Text</p></div><button type="button" class="exp-tag-read-more__toggle" aria-expanded="false" aria-controls="exp-tag-read_more-1" hidden>Read more</button></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "read_more",
    "tag": "read_more",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lines",
        "type": "select",
        "value": "five"
      },
      {
        "name": "label",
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
