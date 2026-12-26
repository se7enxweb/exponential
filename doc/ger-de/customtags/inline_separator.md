# Trennzeichen (`inline_separator`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kleines Trennzeichen zwischen Elementen in einer Zeile, etwa ein Mittelpunkt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[inline_separator]
Label=Inline separator
Description=A small separator between items on one line, such as a middle dot.
Family=layout
Since=6.0.15
Icon=separator-dot
CustomAttributes[]
CustomAttributes[]=symbol
AttributeType[symbol]=select
AttributeDefault[symbol]=dot
AttributeOptions[symbol]=dot;bar;slash;bullet;dash
AttributeLabel[symbol]=Symbol
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="inline_separator" custom:symbol="dot"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="inline_separator" symbol="dot"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="inline_separator" symbol="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'inline_separator' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: dot, bar, slash, bullet, dash.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Trennzeichen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `symbol` | select | Auswahlliste: dot, bar, slash, bullet, dash (Standard dot) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/inline_separator-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-inline-separator exp-tag-inline-separator--symbol-dot" data-exp-tag="inline_separator" aria-hidden="true"></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-inline-separator exp-tag-inline-separator--symbol-dot" data-exp-tag="inline_separator" aria-hidden="true"></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-inline-separator exp-tag-inline-separator--symbol-dot" data-exp-tag="inline_separator" aria-hidden="true"></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "inline_separator",
    "tag": "inline_separator",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "symbol",
        "type": "select",
        "value": "dot"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
