# Programmausgabe (`code_output`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Ausgabe eines Programms oder Befehls, vom Code abgesetzt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[code_output]
Label=Program output
Description=The output a program or command produced, set apart from the code.
Family=layout
Since=6.0.15
Icon=terminal
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="code_output" custom:title="Title">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="code_output" title="Title">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="code_output" title="xxxxxxxxxxxx...">x</custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'code_output' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Programmausgabe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Ausgabe“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/code_output-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-code-output" data-exp-tag="code_output"><figcaption class="exp-tag-code-output__title">Title</figcaption><pre class="exp-tag-code-output__pre"><samp>Text</samp></pre></figure>
```

**E-Mail**

```html
<p><strong>Title</strong></p><pre>Text</pre>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-code-output" data-exp-tag="code_output"><figcaption class="exp-tag-code-output__title">Title</figcaption><pre class="exp-tag-code-output__pre"><samp>Text</samp></pre></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "code_output",
    "tag": "code_output",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
