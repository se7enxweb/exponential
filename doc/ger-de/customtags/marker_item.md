# Eintrag einer Symbolliste (`marker_item`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Eintrag einer Liste mit Symbolen.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[marker_item]
Label=Marker list item
Description=One item of a marker list.
Family=layout
Since=6.0.15
Icon=list-item
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="marker_list" custom:marker="check"><paragraph><custom name="marker_item">Fast</custom></paragraph><paragraph><custom name="marker_item">Accessible</custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="marker_list" marker="check"><paragraph><custom name="marker_item">Fast</custom></paragraph><paragraph><custom name="marker_item">Accessible</custom></paragraph></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="marker_item" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Eintrag einer Symbolliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-check exp-tag-marker-list--color-accent" data-exp-tag="marker_list">
<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Fast</li>

<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Accessible</li>
</ul>
```

**E-Mail**

```html
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-check exp-tag-marker-list--color-accent" data-exp-tag="marker_list">
<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Fast</li>

<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Accessible</li>
</ul>
```

**Druck und PDF**

```html
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-check exp-tag-marker-list--color-accent" data-exp-tag="marker_list">
<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Fast</li>

<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Accessible</li>
</ul>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "marker_list",
    "tag": "marker_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "marker",
        "type": "select",
        "value": "check"
      },
      {
        "name": "color",
        "type": "color",
        "value": "accent"
      }
    ],
    "errors": [],
    "text": "Fast Accessible",
    "children": [
      {
        "name": "marker_item",
        "tag": "marker_item",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Fast",
        "children": []
      },
      {
        "name": "marker_item",
        "tag": "marker_item",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Accessible",
        "children": []
      }
    ]
  }
]
```
