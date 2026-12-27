# Dokumentstatus (`document_status`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Prüfstand eines Dokuments: Entwurf, in Prüfung, freigegeben oder veraltet.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[document_status]
Label=Document status
Description=The review state of a document: draft, in review, approved or obsolete.
Family=layout
Since=6.0.15
Icon=file-earmark-check
CustomAttributes[]
CustomAttributes[]=status
CustomAttributes[]=date
CustomAttributes[]=owner
AttributeType[status]=select
AttributeDefault[status]=draft
AttributeOptions[status]=draft;in_review;approved;obsolete
AttributeLabel[status]=Status
AttributeType[date]=date
AttributeLabel[date]=Date
AttributeType[owner]=text
AttributeMax[owner]=120
AttributeLabel[owner]=Responsible
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="document_status" custom:status="draft"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="document_status" status="draft"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="document_status" status="purple"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'document_status' at /section/paragraph[1]/custom[1]: The attribute 'status' must be one of: draft, in_review, approved, obsolete.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Dokumentstatus**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `status` | select | Auswahlliste: draft, in_review, approved, obsolete (Standard draft) | nein |
| `date` | date | Textfeld (Datum) | nein |
| `owner` | text | Textfeld (Verantwortlich, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/document_status-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-document-status exp-tag-document-status--status-draft" data-exp-tag="document_status"><strong>Draft</strong></p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-document-status exp-tag-document-status--status-draft" data-exp-tag="document_status"><strong>Draft</strong></p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-document-status exp-tag-document-status--status-draft" data-exp-tag="document_status"><strong>Draft</strong></p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "document_status",
    "tag": "document_status",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "status",
        "type": "select",
        "value": "draft"
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      },
      {
        "name": "owner",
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
