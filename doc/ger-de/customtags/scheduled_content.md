# Zeitgesteuerter Inhalt (`scheduled_content`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Abschnitt, der nur ab einem Startdatum und bis zu einem Enddatum gezeigt wird. Seiten werden zwischengespeichert; die Änderung erscheint mit dem nächsten Rendern nach dem Stichtag. Leeren Sie bei Bedarf den Ansichtscache der Seite zum Stichtag.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[scheduled_content]
Label=Scheduled content
Description=A passage shown only from a start date and until an end date.
Family=layout
Since=6.0.15
Icon=schedule
CustomAttributes[]
CustomAttributes[]=start
CustomAttributes[]=end
AttributeType[start]=date
AttributeLabel[start]=Show from
AttributeType[end]=date
AttributeLabel[end]=Show until
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="scheduled_content"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="scheduled_content"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="scheduled_content" start="tomorrow"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'scheduled_content' at /section/paragraph[1]/custom[1]: The attribute 'start' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zeitgesteuerter Inhalt**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `start` | date | Textfeld (Zeigen ab) | nein |
| `end` | date | Textfeld (Zeigen bis) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/scheduled_content-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-scheduled-content" data-exp-tag="scheduled_content"><p>Text</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-scheduled-content" data-exp-tag="scheduled_content"><p>Text</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-scheduled-content" data-exp-tag="scheduled_content"><p>Text</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "scheduled_content",
    "tag": "scheduled_content",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "start",
        "type": "date",
        "value": null
      },
      {
        "name": "end",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
