# Fortsetzungshinweis (`continuation_note`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Sagt dem Leser, wo ein Text weitergeht oder woher er fortgesetzt wird.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[continuation_note]
Label=Continuation note
Description=Tells the reader where a text continues or where it was continued from.
Family=layout
Since=6.0.15
Icon=arrow-right-circle
CustomAttributes[]
CustomAttributes[]=direction
CustomAttributes[]=url
CustomAttributes[]=label
AttributeType[direction]=select
AttributeDefault[direction]=continued_on
AttributeOptions[direction]=continued_on;continued_from
AttributeLabel[direction]=Direction
AttributeType[url]=text
AttributeRequired[url]=true
AttributeDefault[url]=/
AttributeLabel[url]=Address
AttributeType[label]=text
AttributeRequired[label]=true
AttributeDefault[label]=Part 2
AttributeMax[label]=120
AttributeLabel[label]=Link text
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="continuation_note" custom:direction="continued_on" custom:url="/" custom:label="Part 2"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="continuation_note" direction="continued_on" url="/" label="Part 2"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="continuation_note" direction="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'continuation_note' at /section/paragraph[1]/custom[1]: The attribute 'direction' must be one of: continued_on, continued_from.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fortsetzungshinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `direction` | select | Auswahlliste: continued_on, continued_from (Standard continued_on) | nein |
| `url` | text | Textfeld (Adresse) | ja |
| `label` | text | Textfeld (Linktext, höchstens 120 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/continuation_note-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-continuation-note exp-tag-continuation-note--direction-continued_on" data-exp-tag="continuation_note">Continued on <a href="/">Part 2</a></p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-continuation-note exp-tag-continuation-note--direction-continued_on" data-exp-tag="continuation_note">Continued on <a href="/">Part 2</a></p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-continuation-note exp-tag-continuation-note--direction-continued_on" data-exp-tag="continuation_note">Continued on <a href="/">Part 2</a></p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "continuation_note",
    "tag": "continuation_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "direction",
        "type": "select",
        "value": "continued_on"
      },
      {
        "name": "url",
        "type": "text",
        "value": "/"
      },
      {
        "name": "label",
        "type": "text",
        "value": "Part 2"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
