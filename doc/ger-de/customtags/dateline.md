# Ortsmarke (`dateline`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ort und Datum am Anfang einer Meldung, etwa „HAMBURG, 26. Dezember –“.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[dateline]
Label=Dateline
Description=The place and date at the start of a news story, such as "HAMBURG, 26 December –".
Family=layout
Since=6.0.15
Icon=calendar-event
CustomAttributes[]
CustomAttributes[]=place
CustomAttributes[]=date
AttributeType[place]=text
AttributeRequired[place]=true
AttributeDefault[place]=Hamburg
AttributeMax[place]=80
AttributeLabel[place]=Place
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=place
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="dateline" custom:place="Hamburg"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="dateline" place="Hamburg"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="dateline" date="tomorrow">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'dateline' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Ortsmarke**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `place` | text | Textfeld (Ort, höchstens 80 Zeichen) | ja |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/dateline-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">Hamburg &ndash; </span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">Hamburg &ndash; </span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">Hamburg &ndash; </span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "dateline",
    "tag": "dateline",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "place",
        "type": "text",
        "value": "Hamburg"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
