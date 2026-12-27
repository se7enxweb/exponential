# Beispielausgabe (`sample_output`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzes Stück Programmausgabe im Satz.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[sample_output]
Label=Sample output
Description=A short piece of program output inside a sentence.
Family=layout
Since=6.0.15
Icon=terminal
CustomAttributes[]
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="sample_output">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="sample_output">Text</custom> B</paragraph>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="sample_output" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Beispielausgabe**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<samp class="exp-tag exp-tag-sample-output" data-exp-tag="sample_output">Text</samp>
 B</p>
```

**E-Mail**

```html
<p>A 
<samp class="exp-tag exp-tag-sample-output" data-exp-tag="sample_output">Text</samp>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<samp class="exp-tag exp-tag-sample-output" data-exp-tag="sample_output">Text</samp>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "sample_output",
    "tag": "sample_output",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
