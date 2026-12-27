# Zentrierter Block (`centered_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein schmalerer, in der Textspalte zentrierter Block für eine kurze Aussage.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[centered_block]
Label=Centered block
Description=A narrower block centered in the text column, for a short statement or a call to read on.
Family=layout
Since=6.0.15
Icon=align-center
CustomAttributes[]
CustomAttributes[]=width
CustomAttributes[]=text_center
AttributeType[width]=select
AttributeDefault[width]=medium
AttributeOptions[width]=small;medium;large
AttributeLabel[width]=Width
AttributeType[text_center]=boolean
AttributeDefault[text_center]=true
AttributeLabel[text_center]=Center the text
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="centered_block" custom:width="medium" custom:text_center="true"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="centered_block" width="medium" text_center="true"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="centered_block" width="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'centered_block' at /section/paragraph[1]/custom[1]: The attribute 'width' must be one of: small, medium, large.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zentrierter Block**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `width` | select | Auswahlliste: small, medium, large (Standard medium) | nein |
| `text_center` | boolean | Kontrollkästchen (Text zentrieren) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/centered_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-medium exp-tag-centered-block--text-center" data-exp-tag="centered_block"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-medium exp-tag-centered-block--text-center" data-exp-tag="centered_block"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-medium exp-tag-centered-block--text-center" data-exp-tag="centered_block"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "centered_block",
    "tag": "centered_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "width",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "text_center",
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
