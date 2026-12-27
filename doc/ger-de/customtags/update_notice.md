# Aktualisierung (`update_notice`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein datierter Hinweis, dass der Text aktualisiert wurde, mit dem Geänderten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[update_notice]
Label=Update
Description=A dated notice that the text was updated, with what changed.
Family=layout
Since=6.0.15
Icon=arrow-clockwise
CustomAttributes[]
CustomAttributes[]=date
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="update_notice" custom:date="2026-01-01"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="update_notice" date="2026-01-01"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="update_notice" date="tomorrow"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'update_notice' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Aktualisierung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `date` | date | Textfeld (Datum) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/update_notice-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-update-notice" data-exp-tag="update_notice" role="note" aria-labelledby="exp-tag-update_notice-1"><p class="exp-tag-update-notice__title" id="exp-tag-update_notice-1">Update <time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-update-notice__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-update-notice" data-exp-tag="update_notice" role="note" aria-labelledby="exp-tag-update_notice-1"><p class="exp-tag-update-notice__title" id="exp-tag-update_notice-1">Update <time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-update-notice__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-update-notice" data-exp-tag="update_notice" role="note" aria-labelledby="exp-tag-update_notice-1"><p class="exp-tag-update-notice__title" id="exp-tag-update_notice-1">Update <time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-update-notice__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "update_notice",
    "tag": "update_notice",
    "library": true,
    "inline": false,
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
