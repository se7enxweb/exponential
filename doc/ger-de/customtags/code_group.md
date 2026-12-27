# Codegruppe (`code_group`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Dasselbe Beispiel in mehreren Sprachen oder Varianten, einzeln über Reiter gezeigt. ARIA-Reiter mit Pfeiltasten; die gewählte Sprache wird gemerkt. Ohne JavaScript stehen alle Blöcke untereinander. Er nimmt die Tags [`code_block`](code_block.md) auf. Das Modul `customtags/code_group.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[code_group]
Label=Code group
Description=The same example in several languages or variants, shown one at a time by tabs.
Family=layout
Since=6.0.15
Icon=window-stack
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
AllowedChildren[]
AllowedChildren[]=code_block
JavaScript[]
JavaScript[]=customtags/code_group.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="code_group"><paragraph><custom name="code_block" custom:language="php">echo 1;</custom></paragraph><paragraph><custom name="code_block" custom:language="python">print(1)</custom></paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="code_group"><paragraph><custom name="code_block" language="php">echo 1;</custom></paragraph><paragraph><custom name="code_block" language="python">print(1)</custom></paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="code_group" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'code_group' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Codegruppe**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `label` | text | Textfeld (Name für Screenreader, höchstens 80 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/code_group-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group">
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-php" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-php">echo 1;</code></pre></figure>

<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-python" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-python">print(1)</code></pre></figure>
</div>
```

**E-Mail**

```html
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group"><pre>echo 1;</pre>
<pre>print(1)</pre>
</div>
```

**Druck und PDF**

```html
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group">
<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-php" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-php">echo 1;</code></pre></figure>

<figure class="exp-tag exp-tag-code-block exp-tag-code-block--language-python" data-exp-tag="code_block" data-exp-copy="Copy" data-exp-copied="Copied"><pre class="exp-tag-code-block__pre"><code class="language-python">print(1)</code></pre></figure>
</div>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "code_group",
    "tag": "code_group",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "echo 1; print(1)",
    "children": [
      {
        "name": "code_block",
        "tag": "code_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "language",
            "type": "select",
            "value": "php"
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
        "text": "echo 1;",
        "children": []
      },
      {
        "name": "code_block",
        "tag": "code_block",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "language",
            "type": "select",
            "value": "python"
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
        "text": "print(1)",
        "children": []
      }
    ]
  }
]
```
