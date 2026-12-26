# Übung (`exercise`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Aufgabe, mit der der Leser das Erklärte übt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[exercise]
Label=Exercise
Description=A task for the reader to practise what was explained.
Family=layout
Since=6.0.15
Icon=exercise
CustomAttributes[]
CustomAttributes[]=number
CustomAttributes[]=title
AttributeType[number]=text
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.]{1,16}$
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeMax[title]=120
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
<paragraph><custom name="exercise" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="exercise" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="exercise" number="xxxxxxxxxxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'exercise' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Übung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | text | Textfeld (Nummer, höchstens 16 Zeichen) | nein |
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/exercise-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-exercise" data-exp-tag="exercise" aria-labelledby="exp-tag-exercise-1"><p class="exp-tag-exercise__title" id="exp-tag-exercise-1">Exercise: Title</p><div class="exp-tag-exercise__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-exercise" data-exp-tag="exercise" aria-labelledby="exp-tag-exercise-1"><p class="exp-tag-exercise__title" id="exp-tag-exercise-1">Exercise: Title</p><div class="exp-tag-exercise__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-exercise" data-exp-tag="exercise" aria-labelledby="exp-tag-exercise-1"><p class="exp-tag-exercise__title" id="exp-tag-exercise-1">Exercise: Title</p><div class="exp-tag-exercise__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "exercise",
    "tag": "exercise",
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
