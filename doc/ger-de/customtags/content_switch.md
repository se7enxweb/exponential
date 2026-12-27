# Inhaltsumschalter (`content_switch`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Lässt den Leser zwischen Fassungen desselben Inhalts wechseln, etwa metrisch und imperial oder Einsteiger und Profi. Eine echte Optionsgruppe in einem Fieldset; ohne JavaScript stehen alle Fassungen mit Titel da. Er nimmt die Tags [`content_option`](content_option.md) auf. Das Modul `customtags/content_switch.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[content_switch]
Label=Content switch
Description=Lets the reader switch between versions of the same content, such as metric and imperial or beginner and expert.
Family=layout
Since=6.0.15
Icon=toggles
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeRequired[label]=true
AttributeDefault[label]=Version
AttributeMax[label]=80
AttributeLabel[label]=Choice label
Contains=block
AllowedChildren[]
AllowedChildren[]=content_option
JavaScript[]
JavaScript[]=customtags/content_switch.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="content_switch" custom:label="Units"><paragraph><custom name="content_option" custom:title="Metric"><paragraph>2 km</paragraph></custom></paragraph><paragraph><custom name="content_option" custom:title="Imperial"><paragraph>1.2 miles</paragraph></custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="content_switch" label="Units"><paragraph><custom name="content_option" title="Metric"><paragraph>2 km</paragraph></custom></paragraph><paragraph><custom name="content_option" title="Imperial"><paragraph>1.2 miles</paragraph></custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="content_switch" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'content_switch' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Inhaltsumschalter**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Beschriftung der Auswahl, höchstens 80 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/content_switch-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="Units">
<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Metric</p><div class="exp-tag-content-option__body"><p>2 km</p></div></div>

<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Imperial</p><div class="exp-tag-content-option__body"><p>1.2 miles</p></div></div>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="Units">
<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Metric</p><div class="exp-tag-content-option__body"><p>2 km</p></div></div>

<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Imperial</p><div class="exp-tag-content-option__body"><p>1.2 miles</p></div></div>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="Units">
<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Metric</p><div class="exp-tag-content-option__body"><p>2 km</p></div></div>

<div class="exp-tag exp-tag-content-option" data-exp-tag="content_option"><p class="exp-tag-content-option__title">Imperial</p><div class="exp-tag-content-option__body"><p>1.2 miles</p></div></div>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "content_switch",
    "tag": "content_switch",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Units"
      }
    ],
    "errors": [],
    "text": "2 km 1.2 miles",
    "children": [
      {
        "name": "content_option",
        "tag": "content_option",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Metric"
          }
        ],
        "errors": [],
        "text": "2 km",
        "children": []
      },
      {
        "name": "content_option",
        "tag": "content_option",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Imperial"
          }
        ],
        "errors": [],
        "text": "1.2 miles",
        "children": []
      }
    ]
  }
]
```
