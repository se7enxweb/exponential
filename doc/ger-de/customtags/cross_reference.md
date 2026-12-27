# Querverweis (`cross_reference`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Link zu einem nummerierten Element an anderer Stelle im Text, etwa „siehe Abbildung 3“.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[cross_reference]
Label=Cross-reference
Description=A link to a numbered item elsewhere in the text, such as "see Figure 3".
Family=layout
Since=6.0.15
Icon=link-45deg
CustomAttributes[]
CustomAttributes[]=target
AttributeType[target]=text
AttributeRequired[target]=true
AttributeDefault[target]=section
AttributeMax[target]=64
AttributeValidation[target]=^[A-Za-z][A-Za-z0-9_-]{0,63}$
AttributeLabel[target]=Target anchor
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="cross_reference" custom:target="section">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="cross_reference" target="section">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="cross_reference" target="xxxxxxxxxxxx...">x</custom>  <!-- 74 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'cross_reference' at /section/paragraph[1]/custom[1]: The attribute 'target' must be at most 64 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Querverweis**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `target` | text | Textfeld (Ziel-Sprungmarke, höchstens 64 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/cross_reference-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#section">Text</a>
 B</p>
```

**E-Mail**

```html
<p>A 
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#section">Text</a>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#section">Text</a>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "cross_reference",
    "tag": "cross_reference",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "target",
        "type": "text",
        "value": "section"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
