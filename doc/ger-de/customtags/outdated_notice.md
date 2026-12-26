# Hinweis auf Alter (`outdated_notice`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Sagt Lesern, dass ein Text älter als eine festgelegte Zahl von Jahren ist, berechnet beim Anzeigen. Seiten werden zwischengespeichert; der Hinweis erscheint mit dem nächsten Rendern nach dem Stichtag.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[outdated_notice]
Label=Outdated notice
Description=Tells readers that a text is older than a set number of years, worked out when the page is shown.
Family=layout
Since=6.0.15
Icon=calendar-old
CustomAttributes[]
CustomAttributes[]=date
CustomAttributes[]=years
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date of the text
AttributeType[years]=number
AttributeDefault[years]=2
AttributeMin[years]=1
AttributeMax[years]=20
AttributeLabel[years]=After how many years
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="outdated_notice" custom:date="2026-01-01" custom:years="2"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="outdated_notice" date="2026-01-01" years="2"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="outdated_notice" years="ten"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'outdated_notice' at /section/paragraph[1]/custom[1]: The attribute 'years' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Hinweis auf Alter**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `date` | date | Textfeld (Datum des Textes) | ja |
| `years` | number | Zahlenfeld (Nach wie vielen Jahren, 1-20) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/outdated_notice-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<span class="exp-tag exp-tag-outdated-notice" data-exp-tag="outdated_notice" hidden></span>
```

**E-Mail**

```html
<span class="exp-tag exp-tag-outdated-notice" data-exp-tag="outdated_notice" hidden></span>
```

**Druck und PDF**

```html
<span class="exp-tag exp-tag-outdated-notice" data-exp-tag="outdated_notice" hidden></span>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "outdated_notice",
    "tag": "outdated_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      },
      {
        "name": "years",
        "type": "number",
        "value": "2"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
