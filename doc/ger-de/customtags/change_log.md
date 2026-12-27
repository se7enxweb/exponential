# Änderungsprotokoll (`change_log`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Liste von Änderungen, nach Version gruppiert, die neueste zuerst. Er nimmt die Tags [`change_entry`](change_entry.md) auf.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[change_log]
Label=Change log
Description=A list of changes grouped by version, newest first.
Family=layout
Since=6.0.15
Icon=clock-history
CustomAttributes[]
CustomAttributes[]=version
CustomAttributes[]=date
AttributeType[version]=text
AttributeMax[version]=32
AttributeValidation[version]=^[0-9][0-9A-Za-z.+-]{0,31}$
AttributeLabel[version]=Version
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
AllowedChildren[]
AllowedChildren[]=change_entry
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=version
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="change_log" custom:version="6.0.15" custom:date="2026-12-26"><paragraph><custom name="change_entry" custom:kind="added"><paragraph>The custom tag library.</paragraph></custom></paragraph><paragraph><custom name="change_entry" custom:kind="fixed"><paragraph>A typo.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="change_log" version="6.0.15" date="2026-12-26"><paragraph><custom name="change_entry" kind="added"><paragraph>The custom tag library.</paragraph></custom></paragraph><paragraph><custom name="change_entry" kind="fixed"><paragraph>A typo.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="change_log" date="tomorrow"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'change_log' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Änderungsprotokoll**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `version` | text | Textfeld (Version, höchstens 32 Zeichen) | nein |
| `date` | date | Textfeld (Datum) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/change_log-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<section class="exp-tag exp-tag-change-log" data-exp-tag="change_log" aria-labelledby="exp-tag-change_log-1"><h3 class="exp-tag-change-log__title" id="exp-tag-change_log-1">6.0.15 <time datetime="2026-12-26">2026-12-26</time></h3><div class="exp-tag-change-log__body">
<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-added" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Added</span><div class="exp-tag-change-entry__body"><p>The custom tag library.</p></div></div>

<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-fixed" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Fixed</span><div class="exp-tag-change-entry__body"><p>A typo.</p></div></div>
</div></section>
```

**E-Mail**

```html
<section class="exp-tag exp-tag-change-log" data-exp-tag="change_log" aria-labelledby="exp-tag-change_log-1"><h3 class="exp-tag-change-log__title" id="exp-tag-change_log-1">6.0.15 <time datetime="2026-12-26">2026-12-26</time></h3><div class="exp-tag-change-log__body">
<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-added" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Added</span><div class="exp-tag-change-entry__body"><p>The custom tag library.</p></div></div>

<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-fixed" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Fixed</span><div class="exp-tag-change-entry__body"><p>A typo.</p></div></div>
</div></section>
```

**Druck und PDF**

```html
<section class="exp-tag exp-tag-change-log" data-exp-tag="change_log" aria-labelledby="exp-tag-change_log-1"><h3 class="exp-tag-change-log__title" id="exp-tag-change_log-1">6.0.15 <time datetime="2026-12-26">2026-12-26</time></h3><div class="exp-tag-change-log__body">
<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-added" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Added</span><div class="exp-tag-change-entry__body"><p>The custom tag library.</p></div></div>

<div class="exp-tag exp-tag-change-entry exp-tag-change-entry--kind-fixed" data-exp-tag="change_entry"><span class="exp-tag-change-entry__kind">Fixed</span><div class="exp-tag-change-entry__body"><p>A typo.</p></div></div>
</div></section>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "change_log",
    "tag": "change_log",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "version",
        "type": "text",
        "value": "6.0.15"
      },
      {
        "name": "date",
        "type": "date",
        "value": "2026-12-26"
      }
    ],
    "errors": [],
    "text": "The custom tag library. A typo.",
    "children": [
      {
        "name": "change_entry",
        "tag": "change_entry",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "added"
          },
          {
            "name": "version",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "The custom tag library.",
        "children": []
      },
      {
        "name": "change_entry",
        "tag": "change_entry",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "kind",
            "type": "select",
            "value": "fixed"
          },
          {
            "name": "version",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "A typo.",
        "children": []
      }
    ]
  }
]
```
