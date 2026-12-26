# Textspalten (`text_columns`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Lässt einen langen Abschnitt in mehreren Zeitungsspalten fließen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_columns]
Label=Text columns
Description=Flows a long passage over several newspaper-style columns.
Family=layout
Since=6.0.15
Icon=text-columns
CustomAttributes[]
CustomAttributes[]=count
CustomAttributes[]=rule
AttributeType[count]=select
AttributeDefault[count]=two
AttributeOptions[count]=two;three;four
AttributeLabel[count]=Number of columns
AttributeType[rule]=boolean
AttributeDefault[rule]=false
AttributeLabel[rule]=Line between columns
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="text_columns" custom:count="two" custom:rule="false"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="text_columns" count="two" rule="false"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="text_columns" count="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'text_columns' at /section/paragraph[1]/custom[1]: The attribute 'count' must be one of: two, three, four.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Textspalten**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `count` | select | Auswahlliste: two, three, four (Standard two) | nein |
| `rule` | boolean | Kontrollkästchen (Linie zwischen den Spalten) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/text_columns-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-two" data-exp-tag="text_columns"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-two" data-exp-tag="text_columns"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-two" data-exp-tag="text_columns"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_columns",
    "tag": "text_columns",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "count",
        "type": "select",
        "value": "two"
      },
      {
        "name": "rule",
        "type": "boolean",
        "value": "false"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
