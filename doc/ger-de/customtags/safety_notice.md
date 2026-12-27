# Sicherheitshinweis (`safety_notice`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Gefahrenhinweis mit Signalwort, der Gefahr, ihrer Folge und ihrer Vermeidung. Der Inhalt des Tags sagt, wie man die Gefahr vermeidet. Die Signalwörter folgen ANSI Z535 und ISO 3864. Das Signalwort ist Text; die Stufe hängt nicht an der Farbe.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[safety_notice]
Label=Safety notice
Description=A hazard notice with a signal word, the hazard, its consequence and how to avoid it.
Family=layout
Since=6.0.15
Icon=exclamation-triangle
CustomAttributes[]
CustomAttributes[]=signal
CustomAttributes[]=hazard
CustomAttributes[]=consequence
AttributeType[signal]=select
AttributeDefault[signal]=warning
AttributeOptions[signal]=danger;warning;caution;notice
AttributeLabel[signal]=Signal word
AttributeType[hazard]=text
AttributeRequired[hazard]=true
AttributeMax[hazard]=200
AttributeLabel[hazard]=Hazard
AttributeType[consequence]=text
AttributeMax[consequence]=300
AttributeLabel[consequence]=Consequence
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=hazard
SearchText[]=consequence
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="safety_notice" custom:signal="warning" custom:hazard="Hazard"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="safety_notice" signal="warning" hazard="Hazard"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="safety_notice" signal="purple"><paragraph>x</paragraph></custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'safety_notice' at /section/paragraph[1]/custom[1]: The attribute 'signal' must be one of: danger, warning, caution, notice.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Sicherheitshinweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `signal` | select | Auswahlliste: danger, warning, caution, notice (Standard warning) | nein |
| `hazard` | text | Textfeld (Gefahr, höchstens 200 Zeichen) | ja |
| `consequence` | text | Textfeld (Folge, höchstens 300 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/safety_notice-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-safety-notice exp-tag-safety-notice--signal-warning" data-exp-tag="safety_notice" role="note" aria-labelledby="exp-tag-safety_notice-1"><p class="exp-tag-safety-notice__signal" id="exp-tag-safety_notice-1">WARNING</p><p class="exp-tag-safety-notice__hazard">Hazard</p><div class="exp-tag-safety-notice__body"><p>Text</p></div></div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-safety-notice exp-tag-safety-notice--signal-warning" data-exp-tag="safety_notice" role="note" aria-labelledby="exp-tag-safety_notice-1"><p class="exp-tag-safety-notice__signal" id="exp-tag-safety_notice-1">WARNING</p><p class="exp-tag-safety-notice__hazard">Hazard</p><div class="exp-tag-safety-notice__body"><p>Text</p></div></div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-safety-notice exp-tag-safety-notice--signal-warning" data-exp-tag="safety_notice" role="note" aria-labelledby="exp-tag-safety_notice-1"><p class="exp-tag-safety-notice__signal" id="exp-tag-safety_notice-1">WARNING</p><p class="exp-tag-safety-notice__hazard">Hazard</p><div class="exp-tag-safety-notice__body"><p>Text</p></div></div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "safety_notice",
    "tag": "safety_notice",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "signal",
        "type": "select",
        "value": "warning"
      },
      {
        "name": "hazard",
        "type": "text",
        "value": "Hazard"
      },
      {
        "name": "consequence",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
