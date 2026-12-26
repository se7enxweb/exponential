# Terminalsitzung (`terminal_session`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. In einem Terminal eingegebene Befehle und ihre Ausgabe, mit einer Eingabeaufforderung vor jedem Befehl. Beginnen Sie jede Befehlszeile mit der Eingabeaufforderung, wie im Terminal.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[terminal_session]
Label=Terminal session
Description=Commands typed in a terminal and their output, with a prompt before each command.
Family=layout
Since=6.0.15
Icon=terminal
CustomAttributes[]
CustomAttributes[]=prompt
CustomAttributes[]=title
AttributeType[prompt]=text
AttributeDefault[prompt]=$
AttributeMax[prompt]=16
AttributeLabel[prompt]=Prompt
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
<paragraph><custom name="terminal_session" custom:prompt="$" custom:title="Title">Text</custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="terminal_session" prompt="$" title="Title">Text</custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="terminal_session" prompt="xxxxxxxxxxxxxxxxxxxxxxxxxx">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'terminal_session' at /section/paragraph[1]/custom[1]: The attribute 'prompt' must be at most 16 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Terminalsitzung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `prompt` | text | Textfeld (Eingabeaufforderung, höchstens 16 Zeichen) | nein |
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/terminal_session-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<figure class="exp-tag exp-tag-terminal-session" data-exp-tag="terminal_session"><figcaption class="exp-tag-terminal-session__title">Title</figcaption><pre class="exp-tag-terminal-session__pre" data-exp-prompt="$"><samp>Text</samp></pre></figure>
```

**E-Mail**

```html
<p><strong>Title</strong></p><pre>Text</pre>
```

**Druck und PDF**

```html
<figure class="exp-tag exp-tag-terminal-session" data-exp-tag="terminal_session"><figcaption class="exp-tag-terminal-session__title">Title</figcaption><pre class="exp-tag-terminal-session__pre" data-exp-prompt="$"><samp>Text</samp></pre></figure>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "terminal_session",
    "tag": "terminal_session",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "prompt",
        "type": "text",
        "value": "$"
      },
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
