# Reiterfeld (`tab_panel`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Feld eines Reiter-Tags; sein Titel wird zum Reiter.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[tab_panel]
Label=Tab panel
Description=One panel of a tabs tag; its title becomes the tab.
Family=layout
Since=6.0.15
Icon=segmented-nav
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=80
AttributeLabel[title]=Tab label
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="tabs" custom:label="Install"><paragraph><custom name="tab_panel" custom:title="Linux"><paragraph>apt install ...</paragraph></custom></paragraph><paragraph><custom name="tab_panel" custom:title="Windows"><paragraph>Run the installer.</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="tabs" label="Install"><paragraph><custom name="tab_panel" title="Linux"><paragraph>apt install ...</paragraph></custom></paragraph><paragraph><custom name="tab_panel" title="Windows"><paragraph>Run the installer.</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="tab_panel" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'tab_panel' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Reiterfeld**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Reiterbeschriftung, höchstens 80 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/tab_panel-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs" aria-label="Install">
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-2" aria-labelledby="exp-tag-tab_panel-2-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-2-title">Linux</h3><div class="exp-tag-tab-panel__body"><p>apt install ...</p></div></section>

<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-3" aria-labelledby="exp-tag-tab_panel-3-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-3-title">Windows</h3><div class="exp-tag-tab-panel__body"><p>Run the installer.</p></div></section>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs" aria-label="Install">
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-2" aria-labelledby="exp-tag-tab_panel-2-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-2-title">Linux</h3><div class="exp-tag-tab-panel__body"><p>apt install ...</p></div></section>

<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-3" aria-labelledby="exp-tag-tab_panel-3-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-3-title">Windows</h3><div class="exp-tag-tab-panel__body"><p>Run the installer.</p></div></section>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs" aria-label="Install">
<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-2" aria-labelledby="exp-tag-tab_panel-2-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-2-title">Linux</h3><div class="exp-tag-tab-panel__body"><p>apt install ...</p></div></section>

<section class="exp-tag exp-tag-tab-panel" data-exp-tag="tab_panel" id="exp-tag-tab_panel-3" aria-labelledby="exp-tag-tab_panel-3-title"><h3 class="exp-tag-tab-panel__title" id="exp-tag-tab_panel-3-title">Windows</h3><div class="exp-tag-tab-panel__body"><p>Run the installer.</p></div></section>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "tabs",
    "tag": "tabs",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Install"
      }
    ],
    "errors": [],
    "text": "apt install ... Run the installer.",
    "children": [
      {
        "name": "tab_panel",
        "tag": "tab_panel",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Linux"
          }
        ],
        "errors": [],
        "text": "apt install ...",
        "children": []
      },
      {
        "name": "tab_panel",
        "tag": "tab_panel",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Windows"
          }
        ],
        "errors": [],
        "text": "Run the installer.",
        "children": []
      }
    ]
  }
]
```
