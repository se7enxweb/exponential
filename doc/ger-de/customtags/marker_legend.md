# Legende der Nummernmarken (`marker_legend`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Erklärt die Nummernmarken eines Bildes oder Codebeispiels, eine Zeile je Nummer. Legen Sie eine nummerierte Liste hinein; Eintrag 1 erklärt Marke 1 usw.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[marker_legend]
Label=Marker legend
Description=Explains the numbered markers of a picture or code example, one line per number.
Family=layout
Since=6.0.15
Icon=palette
CustomAttributes[]
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="marker_legend"><ol><li><paragraph>The menu</paragraph></li><li><paragraph>The search field</paragraph></li></ol></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="marker_legend"><ol><li><paragraph>The menu</paragraph></li><li><paragraph>The search field</paragraph></li></ol></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="marker_legend" colour="red"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Legende der Nummernmarken**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-marker-legend" data-exp-tag="marker_legend">
<ol>

<li>The menu</li>

<li>The search field</li>

</ol>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-marker-legend" data-exp-tag="marker_legend">
<ol>

<li>The menu</li>

<li>The search field</li>

</ol>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-marker-legend" data-exp-tag="marker_legend">
<ol>

<li>The menu</li>

<li>The search field</li>

</ol>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "marker_legend",
    "tag": "marker_legend",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "The menu The search field",
    "children": []
  }
]
```
