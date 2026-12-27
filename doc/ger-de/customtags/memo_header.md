# Memokopf (`memo_header`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Kopf eines Memos: an, von, Datum und Betreff.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[memo_header]
Label=Memo header
Description=The header of a memo: to, from, date and subject.
Family=layout
Since=6.0.15
Icon=sticky
CustomAttributes[]
CustomAttributes[]=to
CustomAttributes[]=from
CustomAttributes[]=date
CustomAttributes[]=subject
AttributeType[to]=text
AttributeMax[to]=160
AttributeLabel[to]=To
AttributeType[from]=text
AttributeMax[from]=160
AttributeLabel[from]=From
AttributeType[date]=date
AttributeLabel[date]=Date
AttributeType[subject]=text
AttributeRequired[subject]=true
AttributeMax[subject]=200
AttributeLabel[subject]=Subject
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=subject
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="memo_header" custom:subject="Subject"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="memo_header" subject="Subject"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="memo_header" date="tomorrow"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'memo_header' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Memokopf**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `to` | text | Textfeld (An, höchstens 160 Zeichen) | nein |
| `from` | text | Textfeld (Von, höchstens 160 Zeichen) | nein |
| `date` | date | Textfeld (Datum) | nein |
| `subject` | text | Textfeld (Betreff, höchstens 200 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/memo_header-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<dl class="exp-tag exp-tag-memo-header" data-exp-tag="memo_header"><div><dt>Subject</dt><dd>Subject</dd></div></dl>
```

**E-Mail**

```html
<dl class="exp-tag exp-tag-memo-header" data-exp-tag="memo_header"><div><dt>Subject</dt><dd>Subject</dd></div></dl>
```

**Druck und PDF**

```html
<dl class="exp-tag exp-tag-memo-header" data-exp-tag="memo_header"><div><dt>Subject</dt><dd>Subject</dd></div></dl>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "memo_header",
    "tag": "memo_header",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "to",
        "type": "text",
        "value": null
      },
      {
        "name": "from",
        "type": "text",
        "value": null
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      },
      {
        "name": "subject",
        "type": "text",
        "value": "Subject"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
