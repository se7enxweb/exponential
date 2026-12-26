# Zeitbedarf (`time_estimate`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Wie lange eine Aufgabe oder Anleitung dauert, etwa „15 Min.“.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[time_estimate]
Label=Time estimate
Description=How long a task or guide takes, such as "15 min".
Family=layout
Since=6.0.15
Icon=clock
CustomAttributes[]
CustomAttributes[]=minutes
AttributeType[minutes]=number
AttributeRequired[minutes]=true
AttributeDefault[minutes]=15
AttributeMin[minutes]=1
AttributeMax[minutes]=1440
AttributeLabel[minutes]=Minutes
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="time_estimate" custom:minutes="15"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="time_estimate" minutes="15"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="time_estimate" minutes="ten">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'time_estimate' at /section/paragraph[1]/custom[1]: The attribute 'minutes' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Zeitbedarf**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `minutes` | number | Zahlenfeld (Minuten, 1-1440) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/time_estimate-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT15M">15 min</time></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT15M">15 min</time></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-time-estimate" data-exp-tag="time_estimate"><time datetime="PT15M">15 min</time></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "time_estimate",
    "tag": "time_estimate",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "minutes",
        "type": "number",
        "value": "15"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
