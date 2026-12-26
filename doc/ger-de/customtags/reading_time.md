# Lesezeit (`reading_time`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Schätzung, wie lange das Lesen des Textes dauert, im Browser gezählt. Das Modul `customtags/reading_time.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[reading_time]
Label=Reading time
Description=An estimate of how long the text takes to read, counted in the browser.
Family=layout
Since=6.0.15
Icon=reading-time
CustomAttributes[]
CustomAttributes[]=words_per_minute
AttributeType[words_per_minute]=number
AttributeDefault[words_per_minute]=200
AttributeMin[words_per_minute]=100
AttributeMax[words_per_minute]=400
AttributeLabel[words_per_minute]=Words per minute
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/reading_time.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="reading_time" custom:words_per_minute="200"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="reading_time" words_per_minute="200"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="reading_time" words_per_minute="ten"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'reading_time' at /section/paragraph[1]/custom[1]: The attribute 'words_per_minute' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Lesezeit**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `words_per_minute` | number | Zahlenfeld (Wörter pro Minute, 100-400) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/reading_time-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-reading-time" data-exp-tag="reading_time" data-exp-wpm="200" data-exp-format="%minutes min read" hidden></p>
```

**E-Mail**

```html
(leer)
```

**Druck und PDF**

```html
(leer)
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "reading_time",
    "tag": "reading_time",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "words_per_minute",
        "type": "number",
        "value": "200"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
