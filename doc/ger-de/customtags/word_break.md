# Trennstelle (`word_break`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Stelle, an der ein langes Wort oder eine Adresse umbrechen darf, mit oder ohne Bindestrich.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[word_break]
Label=Word break opportunity
Description=A place where a long word or address may break onto the next line, with or without a hyphen.
Family=layout
Since=6.0.15
Icon=hyphen
CustomAttributes[]
CustomAttributes[]=hyphen
AttributeType[hyphen]=boolean
AttributeDefault[hyphen]=true
AttributeLabel[hyphen]=Show a hyphen
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="word_break" custom:hyphen="true"></custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="word_break" hyphen="true"></custom> B</paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="word_break" hyphen="maybe">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'word_break' at /section/paragraph[1]/custom[1]: The attribute 'hyphen' must be true or false.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Trennstelle**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `hyphen` | boolean | Kontrollkästchen (Bindestrich zeigen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/word_break-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">&shy;</span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">&shy;</span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">&shy;</span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "word_break",
    "tag": "word_break",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "hyphen",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
