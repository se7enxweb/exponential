# Seitenverhältnis-Box (`aspect_box`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Box mit festem Verhältnis von Breite zu Höhe, für ein Bild oder einen kurzen Text. Ein Bild füllt die Box und wird auf ihr Verhältnis zugeschnitten. Die Box wächst, wenn ihr Text mehr Platz braucht; kein Text wird abgeschnitten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[aspect_box]
Label=Aspect ratio box
Description=A box that keeps a fixed ratio of width to height, for a picture or a short text.
Family=layout
Since=6.0.15
Icon=aspect-ratio
CustomAttributes[]
CustomAttributes[]=ratio
AttributeType[ratio]=select
AttributeDefault[ratio]=wide
AttributeOptions[ratio]=wide;standard;square;portrait
AttributeLabel[ratio]=Ratio
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="aspect_box" custom:ratio="wide"><paragraph>A short statement in a wide box.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="aspect_box" ratio="wide"><paragraph>A short statement in a wide box.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="aspect_box" ratio="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'aspect_box' at /section/paragraph[1]/custom[1]: The attribute 'ratio' must be one of: wide, standard, square, portrait.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Seitenverhältnis-Box**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `ratio` | select | Auswahlliste: wide, standard, square, portrait (Standard wide) | nein |

- `ratio`: `wide` ist 16:9, `standard` 4:3, `square` 1:1, `portrait` 3:4.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/aspect_box-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-wide" data-exp-tag="aspect_box"><p>A short statement in a wide box.</p></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-wide" data-exp-tag="aspect_box"><p>A short statement in a wide box.</p></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-wide" data-exp-tag="aspect_box"><p>A short statement in a wide box.</p></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "aspect_box",
    "tag": "aspect_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "ratio",
        "type": "select",
        "value": "wide"
      }
    ],
    "errors": [],
    "text": "A short statement in a wide box.",
    "children": []
  }
]
```
