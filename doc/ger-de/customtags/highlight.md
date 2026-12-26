# Hervorhebung (`highlight`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Markiert eine Textstelle als wichtig, wie mit einem Textmarker.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[highlight]
Label=Highlight
Description=Marks a passage as relevant, like a highlighter pen.
Family=layout
Since=6.0.15
Icon=highlighter
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=color
AttributeType[color]=color
AttributeDefault[color]=warning
AttributeLabel[color]=Color
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="highlight" custom:color="warning">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="highlight" color="warning">Text</custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="highlight" color="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'highlight' at /section/paragraph[1]/custom[1]: The attribute 'color' must be a color token: accent, neutral, info, success, warning, danger.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Hervorhebung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `color` | color | Auswahlliste (Farbe) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/highlight-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-warning" data-exp-tag="highlight">Text</mark>
 B</p>
```

**E-Mail**

```html
<p>A 
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-warning" data-exp-tag="highlight">Text</mark>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-warning" data-exp-tag="highlight">Text</mark>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "highlight",
    "tag": "highlight",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "warning"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
