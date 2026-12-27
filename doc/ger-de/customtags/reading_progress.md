# Lesefortschritt (`reading_progress`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein schmaler Balken oben im Fenster, der zeigt, wie weit der Leser durch den Text gescrollt hat. Nur Schmuck (`aria-hidden`); die Bildlaufleiste des Browsers bleibt die zugängliche Anzeige. Das Modul `customtags/reading_progress.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[reading_progress]
Label=Reading progress
Description=A thin bar at the top of the window that shows how far the reader has scrolled through the text.
Family=layout
Since=6.0.15
Icon=bar-chart-steps
CustomAttributes[]
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/reading_progress.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="reading_progress"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="reading_progress"></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="reading_progress" colour="red"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Lesefortschritt**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-reading-progress" data-exp-tag="reading_progress" hidden aria-hidden="true"><span class="exp-tag-reading-progress__bar"></span></div>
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
    "name": "reading_progress",
    "tag": "reading_progress",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
