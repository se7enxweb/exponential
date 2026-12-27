# Befehlsübersicht (`command_synopsis`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Syntax eines Befehls mit seinen Optionen und Argumenten. Schreiben Sie optionale Teile in [eckige Klammern] und Platzhalter in spitze Klammern, wie in Handbuchseiten.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[command_synopsis]
Label=Command synopsis
Description=The syntax of a command with its options and arguments.
Family=layout
Since=6.0.15
Icon=terminal
CustomAttributes[]
CustomAttributes[]=command
AttributeType[command]=text
AttributeRequired[command]=true
AttributeDefault[command]=console
AttributeMax[command]=80
AttributeLabel[command]=Command
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=command
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="command_synopsis" custom:command="console">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="command_synopsis" command="console">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="command_synopsis" command="xxxxxxxxxxxx...">x</custom>  <!-- 90 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'command_synopsis' at /section/paragraph[1]/custom[1]: The attribute 'command' must be at most 80 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Befehlsübersicht**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `command` | text | Textfeld (Befehl, höchstens 80 Zeichen) | ja |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/command_synopsis-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<pre class="exp-tag exp-tag-command-synopsis" data-exp-tag="command_synopsis"><code><strong class="exp-tag-command-synopsis__command">console</strong> Text</code></pre>
```

**E-Mail**

```html
<pre class="exp-tag exp-tag-command-synopsis" data-exp-tag="command_synopsis"><code><strong class="exp-tag-command-synopsis__command">console</strong> Text</code></pre>
```

**Druck und PDF**

```html
<pre class="exp-tag exp-tag-command-synopsis" data-exp-tag="command_synopsis"><code><strong class="exp-tag-command-synopsis__command">console</strong> Text</code></pre>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "command_synopsis",
    "tag": "command_synopsis",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "command",
        "type": "text",
        "value": "console"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
