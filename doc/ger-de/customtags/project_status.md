# Projektstatus (`project_status`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Der Stand eines Projekts oder Arbeitspakets: im Plan, gefährdet oder außer Plan, mit Zusammenfassung.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[project_status]
Label=Project status
Description=The state of a project or work stream: on track, at risk or off track, with a summary.
Family=layout
Since=6.0.15
Icon=traffic-light
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=status
CustomAttributes[]=date
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[status]=select
AttributeDefault[status]=on_track
AttributeOptions[status]=on_track;at_risk;off_track;done
AttributeLabel[status]=Status
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="project_status" custom:title="Title" custom:status="on_track"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="project_status" title="Title" status="on_track"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="project_status" status="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'project_status' at /section/paragraph[1]/custom[1]: The attribute 'status' must be one of: on_track, at_risk, off_track, done.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Projektstatus**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 160 Zeichen) | ja |
| `status` | select | Auswahlliste: on_track, at_risk, off_track, done (Standard on_track) | nein |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/project_status-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-project-status exp-tag-project-status--status-on_track" data-exp-tag="project_status" aria-labelledby="exp-tag-project_status-1"><p class="exp-tag-project-status__title" id="exp-tag-project_status-1">Title <span class="exp-tag-project-status__status">On track</span></p><div class="exp-tag-project-status__body"><p>Text</p></div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-project-status exp-tag-project-status--status-on_track" data-exp-tag="project_status" aria-labelledby="exp-tag-project_status-1"><p class="exp-tag-project-status__title" id="exp-tag-project_status-1">Title <span class="exp-tag-project-status__status">On track</span></p><div class="exp-tag-project-status__body"><p>Text</p></div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-project-status exp-tag-project-status--status-on_track" data-exp-tag="project_status" aria-labelledby="exp-tag-project_status-1"><p class="exp-tag-project-status__title" id="exp-tag-project_status-1">Title <span class="exp-tag-project-status__status">On track</span></p><div class="exp-tag-project-status__body"><p>Text</p></div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "project_status",
    "tag": "project_status",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "status",
        "type": "select",
        "value": "on_track"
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
