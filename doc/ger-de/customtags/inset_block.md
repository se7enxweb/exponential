# Eingerückter Block (`inset_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Rückt einen Abschnitt beidseitig ein, um ihn vom umgebenden Text abzusetzen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[inset_block]
Label=Inset block
Description=Indents a passage from both sides to set it apart from the surrounding text.
Family=layout
Since=6.0.15
Icon=indent
CustomAttributes[]
CustomAttributes[]=size
AttributeType[size]=select
AttributeDefault[size]=medium
AttributeOptions[size]=small;medium;large
AttributeLabel[size]=Size
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="inset_block" custom:size="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="inset_block" size="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="inset_block" size="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'inset_block' at /section/paragraph[1]/custom[1]: The attribute 'size' must be one of: small, medium, large.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Eingerückter Block**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `size` | select | Auswahlliste: small, medium, large (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/inset_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-medium" data-exp-tag="inset_block"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-medium" data-exp-tag="inset_block"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-medium" data-exp-tag="inset_block"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "inset_block",
    "tag": "inset_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "size",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
