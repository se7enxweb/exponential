# Denkanstoß (`reflection_prompt`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Frage, die den Leser einlädt, innezuhalten und über das Gelesene nachzudenken.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[reflection_prompt]
Label=Reflection prompt
Description=A question that invites the reader to stop and think about what they read.
Family=layout
Since=6.0.15
Icon=question
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="reflection_prompt" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="reflection_prompt" title="Title"><paragraph>Text</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="reflection_prompt" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'reflection_prompt' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Denkanstoß**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Denken Sie darüber nach“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/reflection_prompt-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-reflection-prompt" data-exp-tag="reflection_prompt" role="note" aria-labelledby="exp-tag-reflection_prompt-1"><p class="exp-tag-reflection-prompt__title" id="exp-tag-reflection_prompt-1">Title</p><div class="exp-tag-reflection-prompt__body"><p>Text</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-reflection-prompt" data-exp-tag="reflection_prompt" role="note" aria-labelledby="exp-tag-reflection_prompt-1"><p class="exp-tag-reflection-prompt__title" id="exp-tag-reflection_prompt-1">Title</p><div class="exp-tag-reflection-prompt__body"><p>Text</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-reflection-prompt" data-exp-tag="reflection_prompt" role="note" aria-labelledby="exp-tag-reflection_prompt-1"><p class="exp-tag-reflection-prompt__title" id="exp-tag-reflection_prompt-1">Title</p><div class="exp-tag-reflection-prompt__body"><p>Text</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "reflection_prompt",
    "tag": "reflection_prompt",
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
