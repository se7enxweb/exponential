# Nummernmarke (`number_marker`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine eingekreiste Zahl, die auf eine passende Stelle in einem Bild, Codebeispiel oder einer Legende zeigt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[number_marker]
Label=Number marker
Description=A circled number that points to a matching place in a picture, a code example or a legend.
Family=layout
Since=6.0.15
Icon=number
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=number
AttributeRequired[number]=true
AttributeDefault[number]=1
AttributeMin[number]=1
AttributeMax[number]=99
AttributeLabel[number]=Number
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="number_marker" custom:number="1"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="number_marker" number="1"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="number_marker" number="ten">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'number_marker' at /section/paragraph[1]/custom[1]: The attribute 'number' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Nummernmarke**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | number | Zahlenfeld (Nummer, 1-99) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/number_marker-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-number-marker" data-exp-tag="number_marker">1</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-number-marker" data-exp-tag="number_marker">1</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-number-marker" data-exp-tag="number_marker">1</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "number_marker",
    "tag": "number_marker",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "number",
        "type": "number",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
