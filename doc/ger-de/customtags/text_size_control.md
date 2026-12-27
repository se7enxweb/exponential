# Schriftgrößenregler (`text_size_control`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Schaltflächen, mit denen der Leser den Text größer oder kleiner stellt. Ergänzt den Browser-Zoom, der weiter funktioniert (WCAG 1.4.4). Das Modul `customtags/text_size_control.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[text_size_control]
Label=Text size control
Description=Buttons that let the reader make the text larger or smaller.
Family=layout
Since=6.0.15
Icon=fonts
CustomAttributes[]
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/text_size_control.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="text_size_control"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="text_size_control"></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="text_size_control" colour="red"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schriftgrößenregler**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-text-size-control" data-exp-tag="text_size_control" role="group" aria-label="Text size" hidden><button type="button" class="exp-tag-text-size-control__button" data-exp-step="-1">A&minus;</button><button type="button" class="exp-tag-text-size-control__button" data-exp-step="0">A</button><button type="button" class="exp-tag-text-size-control__button" data-exp-step="1">A+</button></div>
```

**E-Mail**

```html
(leer)
```

**Druck und PDF**

```html
(leer)
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "text_size_control",
    "tag": "text_size_control",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
