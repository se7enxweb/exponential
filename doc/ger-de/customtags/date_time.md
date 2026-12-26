# Datum (`date_time`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Datum im Text, maschinenlesbar für Kalender und Suchmaschinen. Schreiben Sie das Datum so in das Tag, wie es erscheinen soll, oder lassen Sie es leer, um das Datum im Format der Website zu zeigen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[date_time]
Label=Date
Description=A date in the text, machine-readable for calendars and search engines.
Family=layout
Since=6.0.15
Icon=calendar
CustomAttributes[]
CustomAttributes[]=date
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="date_time" custom:date="2026-01-01">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="date_time" date="2026-01-01">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="date_time" date="tomorrow">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'date_time' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Datum**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `date` | date | Textfeld (Datum) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/date_time-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="2026-01-01">Text</time>
 B</p>
```

**E-Mail**

```html
<p>A 
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="2026-01-01">Text</time>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="2026-01-01">Text</time>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "date_time",
    "tag": "date_time",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
