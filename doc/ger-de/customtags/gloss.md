# Glosse (`gloss`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein Wort, gefolgt von seiner Bedeutung in Anführungszeichen, wie im Sprachunterricht.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[gloss]
Label=Gloss
Description=A word followed by its meaning in quotation marks, as in language teaching.
Family=layout
Since=6.0.15
Icon=chat-left-text
CustomAttributes[]
CustomAttributes[]=meaning
AttributeType[meaning]=text
AttributeRequired[meaning]=true
AttributeDefault[meaning]=meaning
AttributeMax[meaning]=200
AttributeLabel[meaning]=Meaning
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=meaning
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="gloss" custom:meaning="meaning">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="gloss" meaning="meaning">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="gloss" meaning="xxxxxxxxxxxx...">x</custom>  <!-- 210 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'gloss' at /section/paragraph[1]/custom[1]: The attribute 'meaning' must be at most 200 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Glosse**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `meaning` | text | Textfeld (Bedeutung, höchstens 200 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/gloss-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-gloss" data-exp-tag="gloss">Text <span class="exp-tag-gloss__meaning">‘meaning’</span></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-gloss" data-exp-tag="gloss">Text <span class="exp-tag-gloss__meaning">‘meaning’</span></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-gloss" data-exp-tag="gloss">Text <span class="exp-tag-gloss__meaning">‘meaning’</span></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "gloss",
    "tag": "gloss",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "meaning",
        "type": "text",
        "value": "meaning"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
