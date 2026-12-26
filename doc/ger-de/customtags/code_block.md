# Codeblock (`code_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Programmcode in Festbreitenschrift, mit Sprache, Dateiname und Kopierschaltfläche. Die Kopierschaltfläche meldet ihr Ergebnis in ihrer Beschriftung; der Code bleibt auswählbarer Text. Das Modul `customtags/code_block.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[code_block]
Label=Code block
Description=Program code shown in a fixed-width font, with its language, a file name and a copy button.
Family=layout
Since=6.0.15
Icon=code
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=language
CustomAttributes[]=filename
CustomAttributes[]=line_numbers
CustomAttributes[]=highlight
AttributeType[language]=select
AttributeDefault[language]=plain
AttributeOptions[language]=plain;bash;shell;powershell;php;javascript;typescript;json;yaml;ini;xml;html;css;sql;python;ruby;go;rust;java;kotlin;csharp;c;cpp;swift;dockerfile;nginx;apache;diff;markdown;twig;smarty
AttributeLabel[language]=Language
AttributeType[filename]=text
AttributeMax[filename]=200
AttributeLabel[filename]=File name
AttributeType[line_numbers]=boolean
AttributeDefault[line_numbers]=false
AttributeLabel[line_numbers]=Line numbers
AttributeType[highlight]=text
AttributeMax[highlight]=64
AttributeValidation[highlight]=^[0-9]+(-[0-9]+)?(,[0-9]+(-[0-9]+)?)*$
AttributeLabel[highlight]=Highlighted lines
Contains=text
JavaScript[]
JavaScript[]=customtags/code_block.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="code_block" custom:language="plain" custom:line_numbers="false">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="code_block" language="plain" line_numbers="false">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="code_block" language="purple">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'code_block' at /section/paragraph[1]/custom[1]: The attribute 'language' must be one of: plain, bash, shell, powershell, php, javascript, typescript, json, yaml, ini, xml, html, css, sql, python, ruby, go, rust, java, kotlin, csharp, c, cpp, swift, dockerfile, nginx, apache, diff, markdown, twig, smarty.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Codeblock**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `language` | select | Auswahlliste: plain, bash, shell, powershell, php, javascript, typescript, json, yaml, ini, xml, html, css, sql, python, ruby, go, rust, java, kotlin, csharp, c, cpp, swift, dockerfile, nginx, apache, diff, markdown, twig, smarty (Standard plain) | nein |
| `filename` | text | Textfeld (Dateiname, höchstens 200 Zeichen) | nein |
| `line_numbers` | boolean | Kontrollkästchen (Zeilennummern) | nein |
| `highlight` | text | Textfeld (Hervorgehobene Zeilen, höchstens 64 Zeichen) | nein |

- `highlight`: Zeilennummern und Bereiche, etwa 2,5-7.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/code_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-plain" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-plain">Text</code></pre></figure>
```

**E-Mail**

```html
<pre>Text</pre>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-plain" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-plain">Text</code></pre></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "code_block",
    "tag": "code_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "language",
        "type": "select",
        "value": "plain"
      },
      {
        "name": "filename",
        "type": "text",
        "value": null
      },
      {
        "name": "line_numbers",
        "type": "boolean",
        "value": "false"
      },
      {
        "name": "highlight",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
