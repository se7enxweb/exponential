# Änderungseintrag (`change_entry`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Eintrag eines Änderungsprotokolls: hinzugefügt, aktualisiert, entfernt, umbenannt, behoben oder Sicherheit.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[change_entry]
Label=Change entry
Description=One entry of a change log: added, updated, removed, renamed, fixed or security.
Family=layout
Since=6.0.15
Icon=clock-history
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=version
AttributeType[kind]=select
AttributeDefault[kind]=added
AttributeOptions[kind]=added;updated;removed;renamed;fixed;security
AttributeLabel[kind]=Kind
AttributeType[version]=text
AttributeMax[version]=32
AttributeValidation[version]=^[0-9][0-9A-Za-z.+-]{0,31}$
AttributeLabel[version]=Version
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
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
<custom name="change_entry" kind="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'change_entry' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: added, updated, removed, renamed, fixed, security.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Änderungseintrag**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `kind` | select | Auswahlliste: added, updated, removed, renamed, fixed, security (Standard added) | nein |
| `version` | text | Textfeld (Version, höchstens 32 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/change_entry-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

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
