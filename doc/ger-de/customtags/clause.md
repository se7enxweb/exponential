# Klausel (`clause`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine nummerierte Klausel eines Vertrags, einer Richtlinie oder eines Gesetzes.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[clause]
Label=Clause
Description=A numbered clause of a contract, policy or statute.
Family=layout
Since=6.0.15
Icon=file-earmark-text
CustomAttributes[]
CustomAttributes[]=number
CustomAttributes[]=title
AttributeType[number]=text
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.()§ ]{1,16}$
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="clause" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="clause" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="clause" number="xxxxxxxxxxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'clause' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Klausel**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | text | Textfeld (Nummer, höchstens 16 Zeichen) | nein |
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/clause-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-clause" data-exp-tag="clause" aria-labelledby="exp-tag-clause-1"><p class="exp-tag-clause__title" id="exp-tag-clause-1">Title</p><div class="exp-tag-clause__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-clause" data-exp-tag="clause" aria-labelledby="exp-tag-clause-1"><p class="exp-tag-clause__title" id="exp-tag-clause-1">Title</p><div class="exp-tag-clause__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-clause" data-exp-tag="clause" aria-labelledby="exp-tag-clause-1"><p class="exp-tag-clause__title" id="exp-tag-clause-1">Title</p><div class="exp-tag-clause__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "clause",
    "tag": "clause",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": null
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
