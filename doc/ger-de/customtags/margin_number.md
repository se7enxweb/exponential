# Randnummer (`margin_number`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Absatznummer am Rand, wie in Kommentaren und Rechtstexten, die andere zitieren können.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[margin_number]
Label=Margin number
Description=A paragraph number in the margin, as in commentaries and legal texts, that others can cite.
Family=layout
Since=6.0.15
Icon=layout-sidebar
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=text
AttributeRequired[number]=true
AttributeDefault[number]=1
AttributeMax[number]=8
AttributeValidation[number]=^[0-9]{1,6}[a-z]?$
AttributeLabel[number]=Number
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="margin_number" custom:number="1"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="margin_number" number="1"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="margin_number" number="xxxxxxxxxxxxxxxxxx">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'margin_number' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 8 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Randnummer**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `number` | text | Textfeld (Nummer, höchstens 8 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/margin_number-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-margin-number" data-exp-tag="margin_number" id="rn-1"><span class="exp-tag-sr">Margin number </span>1</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-margin-number" data-exp-tag="margin_number" id="rn-1"><span class="exp-tag-sr">Margin number </span>1</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-margin-number" data-exp-tag="margin_number" id="rn-1"><span class="exp-tag-sr">Margin number </span>1</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "margin_number",
    "tag": "margin_number",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
