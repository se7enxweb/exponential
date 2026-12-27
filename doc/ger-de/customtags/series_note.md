# Serienhinweis (`series_note`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Sagt, dass der Text Teil einer Serie ist, welcher Teil er ist, und verlinkt die Serie.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[series_note]
Label=Series note
Description=Says that the text is part of a series, which part it is and links to the series.
Family=layout
Since=6.0.15
Icon=collection
CustomAttributes[]
CustomAttributes[]=series
CustomAttributes[]=part
CustomAttributes[]=total
CustomAttributes[]=url
AttributeType[series]=text
AttributeRequired[series]=true
AttributeDefault[series]=Series
AttributeMax[series]=160
AttributeLabel[series]=Series name
AttributeType[part]=number
AttributeRequired[part]=true
AttributeDefault[part]=1
AttributeMin[part]=1
AttributeMax[part]=999
AttributeLabel[part]=Part
AttributeType[total]=number
AttributeMin[total]=1
AttributeMax[total]=999
AttributeLabel[total]=Number of parts
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=series
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="series_note" custom:series="Series" custom:part="1"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="series_note" series="Series" part="1"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="series_note" part="ten"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'series_note' at /section/paragraph[1]/custom[1]: The attribute 'part' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Serienhinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `series` | text | Textfeld (Name der Serie, höchstens 160 Zeichen) | ja |
| `part` | number | Zahlenfeld (Teil, 1-999) | ja |
| `total` | number | Zahlenfeld (Anzahl der Teile, 1-999) | nein |
| `url` | text | Textfeld (Adresse) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/series_note-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-series-note" data-exp-tag="series_note">Part 1 of the series <strong>Series</strong></p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-series-note" data-exp-tag="series_note">Part 1 of the series <strong>Series</strong></p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-series-note" data-exp-tag="series_note">Part 1 of the series <strong>Series</strong></p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "series_note",
    "tag": "series_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "series",
        "type": "text",
        "value": "Series"
      },
      {
        "name": "part",
        "type": "number",
        "value": "1"
      },
      {
        "name": "total",
        "type": "number",
        "value": null
      },
      {
        "name": "url",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
