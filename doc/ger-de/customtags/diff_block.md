# Codeänderungen (`diff_block`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Änderungen einer Datei als Diff, mit markierten hinzugefügten und entfernten Zeilen. Hinzugefügte und entfernte Zeilen werden `ins` und `del`; ihre Bedeutung hängt nicht nur an der Farbe. Das Modul `customtags/diff_block.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[diff_block]
Label=Code changes
Description=Changes to a file as a diff, with added and removed lines marked.
Family=layout
Since=6.0.15
Icon=file-diff
CustomAttributes[]
CustomAttributes[]=filename
AttributeType[filename]=text
AttributeMax[filename]=200
AttributeLabel[filename]=File name
Contains=text
JavaScript[]
JavaScript[]=customtags/diff_block.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="diff_block">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="diff_block">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="diff_block" filename="xxxxxxxxxxxx...">x</custom>  <!-- 210 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'diff_block' at /section/paragraph[1]/custom[1]: The attribute 'filename' must be at most 200 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Codeänderungen**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `filename` | text | Textfeld (Dateiname, höchstens 200 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/diff_block-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-diff-block" data-exp-tag="diff_block"><pre class="exp-tag-diff-block__pre"><code class="language-diff">Text</code></pre></figure>
```

**E-Mail**

```html
<pre>Text</pre>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-diff-block" data-exp-tag="diff_block"><pre class="exp-tag-diff-block__pre"><code class="language-diff">Text</code></pre></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "diff_block",
    "tag": "diff_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "filename",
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
