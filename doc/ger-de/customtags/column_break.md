# Spaltenumbruch (`column_break`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Beginnt eine neue Spalte innerhalb von Textspalten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[column_break]
Label=Column break
Description=Starts a new column inside text columns.
Family=layout
Since=6.0.15
Icon=layout-three-columns
CustomAttributes[]
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="column_break"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="column_break"></custom>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="column_break" colour="red"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Spaltenumbruch**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-column-break" data-exp-tag="column_break" aria-hidden="true"></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-column-break" data-exp-tag="column_break" aria-hidden="true"></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-column-break" data-exp-tag="column_break" aria-hidden="true"></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "column_break",
    "tag": "column_break",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
