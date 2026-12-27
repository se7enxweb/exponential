# Schlusszeichen (`end_mark`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kleines Symbol, das das Ende eines Artikels markiert, wie in Zeitschriften.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[end_mark]
Label=End mark
Description=A small symbol that marks the end of an article, as in magazines.
Family=layout
Since=6.0.15
Icon=stop-circle
CustomAttributes[]
CustomAttributes[]=symbol
AttributeType[symbol]=select
AttributeDefault[symbol]=square
AttributeOptions[symbol]=square;diamond;logo_dot
AttributeLabel[symbol]=Symbol
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="end_mark" custom:symbol="square"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="end_mark" symbol="square"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="end_mark" symbol="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'end_mark' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: square, diamond, logo_dot.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Schlusszeichen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `symbol` | select | Auswahlliste: square, diamond, logo_dot (Standard square) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/end_mark-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-end-mark exp-tag-end-mark--symbol-square" data-exp-tag="end_mark" aria-hidden="true"></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-end-mark exp-tag-end-mark--symbol-square" data-exp-tag="end_mark" aria-hidden="true"></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-end-mark exp-tag-end-mark--symbol-square" data-exp-tag="end_mark" aria-hidden="true"></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "end_mark",
    "tag": "end_mark",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "symbol",
        "type": "select",
        "value": "square"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
