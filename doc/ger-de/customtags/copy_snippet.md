# Kopierbarer Text (`copy_snippet`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Ein kurzer Text, etwa ein Befehl oder ein Code, mit einer Schaltfläche zum Kopieren. Das Modul `customtags/copy_snippet.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[copy_snippet]
Label=Copyable text
Description=A short text, such as a command or a code, with a button that copies it.
Family=layout
Since=6.0.15
Icon=copy
CustomAttributes[]
Contains=text
JavaScript[]
JavaScript[]=customtags/copy_snippet.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A <custom name="copy_snippet">Text</custom> B</paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A <custom name="copy_snippet">Text</custom> B</paragraph>
```

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="copy_snippet" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Kopierbarer Text**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-copy-snippet" data-exp-tag="copy_snippet" data-exp-copy="Copy" data-exp-copied="Copied"><code class="exp-tag-copy-snippet__text">Text</code></span>
 B</p>
```

**E-Mail**

```html
<p>A 
<span class="exp-tag exp-tag-copy-snippet" data-exp-tag="copy_snippet" data-exp-copy="Copy" data-exp-copied="Copied"><code class="exp-tag-copy-snippet__text">Text</code></span>
 B</p>
```

**Druck und PDF**

```html
<p>A 
<span class="exp-tag exp-tag-copy-snippet" data-exp-tag="copy_snippet" data-exp-copy="Copy" data-exp-copied="Copied"><code class="exp-tag-copy-snippet__text">Text</code></span>
 B</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "copy_snippet",
    "tag": "copy_snippet",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
