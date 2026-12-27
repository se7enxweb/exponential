# Geschwärzter Text (`redacted`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine geschwärzte Lücke, die zeigt, wo Text zurückgehalten wurde.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[redacted]
Label=Redacted text
Description=A blacked-out gap that shows where text was withheld.
Family=layout
Since=6.0.15
Icon=eraser
CustomAttributes[]
CustomAttributes[]=length
CustomAttributes[]=reason
AttributeType[length]=number
AttributeDefault[length]=8
AttributeMin[length]=1
AttributeMax[length]=60
AttributeLabel[length]=Length in characters
AttributeType[reason]=text
AttributeMax[reason]=120
AttributeLabel[reason]=Reason
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="redacted" custom:length="8"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="redacted" length="8"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="redacted" length="ten">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'redacted' at /section/paragraph[1]/custom[1]: The attribute 'length' must be a number.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Geschwärzter Text**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `length` | number | Zahlenfeld (Länge in Zeichen, 1-60) | nein |
| `reason` | text | Textfeld (Grund, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/redacted-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;</span><span class="exp-tag-sr">redacted</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;</span><span class="exp-tag-sr">redacted</span></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;</span><span class="exp-tag-sr">redacted</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "redacted",
    "tag": "redacted",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "length",
        "type": "number",
        "value": "8"
      },
      {
        "name": "reason",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
