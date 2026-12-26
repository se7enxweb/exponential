# Unterschrift (`signature_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Schluss eines Briefs oder einer Erklärung mit Name, Funktion, Ort und Datum.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[signature_block]
Label=Signature
Description=The closing of a letter or statement with name, role, place and date.
Family=layout
Since=6.0.15
Icon=signature
CustomAttributes[]
CustomAttributes[]=name
CustomAttributes[]=role
CustomAttributes[]=place
CustomAttributes[]=date
AttributeType[name]=text
AttributeRequired[name]=true
AttributeMax[name]=120
AttributeLabel[name]=Name
AttributeType[role]=text
AttributeMax[role]=120
AttributeLabel[role]=Position
AttributeType[place]=text
AttributeMax[place]=80
AttributeLabel[place]=Place
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=name
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="signature_block" custom:name="Name"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="signature_block" name="Name"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="signature_block" date="tomorrow"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'signature_block' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Unterschrift**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `name` | text | Textfeld (Name, höchstens 120 Zeichen) | ja |
| `role` | text | Textfeld (Funktion, höchstens 120 Zeichen) | nein |
| `place` | text | Textfeld (Ort, höchstens 80 Zeichen) | nein |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/signature_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-signature-block" data-exp-tag="signature_block"><div class="exp-tag-signature-block__body"><p>Text</p></div><p class="exp-tag-signature-block__name">Name</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-signature-block" data-exp-tag="signature_block"><div class="exp-tag-signature-block__body"><p>Text</p></div><p class="exp-tag-signature-block__name">Name</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-signature-block" data-exp-tag="signature_block"><div class="exp-tag-signature-block__body"><p>Text</p></div><p class="exp-tag-signature-block__name">Name</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "signature_block",
    "tag": "signature_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "name",
        "type": "text",
        "value": "Name"
      },
      {
        "name": "role",
        "type": "text",
        "value": null
      },
      {
        "name": "place",
        "type": "text",
        "value": null
      },
      {
        "name": "date",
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
