# Deckblock (`cover_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein hoher Block mit vertikal zentriertem Inhalt, für eine einleitende Aussage.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[cover_block]
Label=Cover block
Description=A tall block whose content is centered vertically, for an opening statement.
Family=layout
Since=6.0.15
Icon=cover
CustomAttributes[]
CustomAttributes[]=height
AttributeType[height]=select
AttributeDefault[height]=medium
AttributeOptions[height]=small;medium;large;screen
AttributeLabel[height]=Minimum height
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="cover_block" custom:height="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="cover_block" height="medium"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="cover_block" height="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'cover_block' at /section/paragraph[1]/custom[1]: The attribute 'height' must be one of: small, medium, large, screen.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Deckblock**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `height` | select | Auswahlliste: small, medium, large, screen (Standard medium) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/cover_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-cover-block exp-tag-cover-block--height-medium" data-exp-tag="cover_block"><div class="exp-tag-cover-block__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-cover-block exp-tag-cover-block--height-medium" data-exp-tag="cover_block"><div class="exp-tag-cover-block__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-cover-block exp-tag-cover-block--height-medium" data-exp-tag="cover_block"><div class="exp-tag-cover-block__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "cover_block",
    "tag": "cover_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "height",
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
