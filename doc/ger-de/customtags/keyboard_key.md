# Taste (`keyboard_key`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Taste oder Tastenkombination, die der Leser drückt, etwa Strg+C. Schreiben Sie Kombinationen mit + zwischen den Tasten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[keyboard_key]
Label=Keyboard key
Description=A key or key combination the reader presses, such as Ctrl+C.
Family=layout
Since=6.0.15
Icon=keyboard
InDefaultSet=true
CustomAttributes[]
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="keyboard_key">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="keyboard_key">Text</custom> B</paragraph>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="keyboard_key" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Taste**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<kbd class="exp-tag exp-tag-keyboard-key" data-exp-tag="keyboard_key">Text</kbd>
 B</p>
```

**E-Mail**

```html
<p>A 
<kbd class="exp-tag exp-tag-keyboard-key" data-exp-tag="keyboard_key">Text</kbd>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<kbd class="exp-tag exp-tag-keyboard-key" data-exp-tag="keyboard_key">Text</kbd>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "keyboard_key",
    "tag": "keyboard_key",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
