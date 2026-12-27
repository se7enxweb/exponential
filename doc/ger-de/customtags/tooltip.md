# Kurzinfo (`tooltip`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Wort oder eine Wendung mit kurzer Erklärung, die sich öffnet, wenn der Leser sie aktiviert. Ein natives Popover an einer Schaltfläche: öffnet mit Enter oder Klick, schließt mit Escape.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[tooltip]
Label=Tooltip
Description=A word or phrase with a short explanation that opens when the reader activates it.
Family=layout
Since=6.0.15
Icon=chat-square-dots
CustomAttributes[]
CustomAttributes[]=tip
AttributeType[tip]=text
AttributeRequired[tip]=true
AttributeDefault[tip]=Explanation
AttributeMax[tip]=300
AttributeLabel[tip]=Explanation
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=tip
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="tooltip" custom:tip="Explanation">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="tooltip" tip="Explanation">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="tooltip" tip="xxxxxxxxxxxx...">x</custom>  <!-- 310 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'tooltip' at /section/paragraph[1]/custom[1]: The attribute 'tip' must be at most 300 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Kurzinfo**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `tip` | text | Textfeld (Erklärung, höchstens 300 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/tooltip-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-tooltip" data-exp-tag="tooltip"><button type="button" class="exp-tag-tooltip__trigger" popovertarget="exp-tag-tooltip-1">Text</button><span class="exp-tag-tooltip__tip" id="exp-tag-tooltip-1" popover>Explanation</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
Text (Explanation)
 B</p>
```

**Druck und PDF**

```html
<p>A 
Text (Explanation)
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "tooltip",
    "tag": "tooltip",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "tip",
        "type": "text",
        "value": "Explanation"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
