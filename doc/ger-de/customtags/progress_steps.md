# Fortschrittsanzeige (`progress_steps`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Zeigt, bei welchem Schritt einer mehrteiligen Anleitung oder eines Ablaufs der Leser ist. Der Schritt steht als Text da; der Balken ist Schmuck.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[progress_steps]
Label=Progress steps
Description=Shows which step of a multi-part guide or process the reader is on.
Family=layout
Since=6.0.15
Icon=bar-chart-steps
CustomAttributes[]
CustomAttributes[]=current
CustomAttributes[]=total
AttributeType[current]=number
AttributeRequired[current]=true
AttributeDefault[current]=1
AttributeMin[current]=1
AttributeMax[current]=20
AttributeLabel[current]=Current step
AttributeType[total]=number
AttributeRequired[total]=true
AttributeDefault[total]=3
AttributeMin[total]=2
AttributeMax[total]=20
AttributeLabel[total]=Number of steps
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="progress_steps" custom:current="1" custom:total="3"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="progress_steps" current="1" total="3"></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="progress_steps" current="ten"></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'progress_steps' at /section/paragraph[1]/custom[1]: The attribute 'current' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fortschrittsanzeige**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `current` | number | Zahlenfeld (Aktueller Schritt, 1-20) | ja |
| `total` | number | Zahlenfeld (Anzahl der Schritte, 2-20) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/progress_steps-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p class="exp-tag exp-tag-progress-steps" data-exp-tag="progress_steps">Step 1 of 3<span class="exp-tag-progress-steps__bar" aria-hidden="true"><span class="exp-tag-progress-steps__segment exp-tag-progress-steps__segment--done"></span><span class="exp-tag-progress-steps__segment"></span><span class="exp-tag-progress-steps__segment"></span></span></p>
```

**E-Mail**

```html
<p class="exp-tag exp-tag-progress-steps" data-exp-tag="progress_steps">Step 1 of 3<span class="exp-tag-progress-steps__bar" aria-hidden="true"><span class="exp-tag-progress-steps__segment exp-tag-progress-steps__segment--done"></span><span class="exp-tag-progress-steps__segment"></span><span class="exp-tag-progress-steps__segment"></span></span></p>
```

**Druck und PDF**

```html
<p class="exp-tag exp-tag-progress-steps" data-exp-tag="progress_steps">Step 1 of 3<span class="exp-tag-progress-steps__bar" aria-hidden="true"><span class="exp-tag-progress-steps__segment exp-tag-progress-steps__segment--done"></span><span class="exp-tag-progress-steps__segment"></span><span class="exp-tag-progress-steps__segment"></span></span></p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "progress_steps",
    "tag": "progress_steps",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "current",
        "type": "number",
        "value": "1"
      },
      {
        "name": "total",
        "type": "number",
        "value": "3"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
