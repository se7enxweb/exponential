# Anmerkung der Übersetzung (`translator_note`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine Anmerkung zur Übersetzung, etwa zu einem Wort, einem Wortspiel oder einer Anspielung, die sich nicht übertragen lässt.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[translator_note]
Label=Translator's note
Description=A note from the translator about a word, a pun or a reference that does not carry over.
Family=layout
Since=6.0.15
Icon=translate-note
CustomAttributes[]
CustomAttributes[]=translator
AttributeType[translator]=text
AttributeMax[translator]=120
AttributeLabel[translator]=Translated by
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=translator
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph><custom name="translator_note"><paragraph>The original plays on two meanings of the word.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="translator_note"><paragraph>The original plays on two meanings of the word.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="translator_note" translator="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'translator_note' at /section/paragraph[1]/custom[1]: The attribute 'translator' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Anmerkung der Übersetzung**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `translator` | text | Textfeld (Übersetzt von, höchstens 120 Zeichen) | nein |

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/translator_note-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-translator-note" data-exp-tag="translator_note" role="note" aria-labelledby="exp-tag-translator_note-1"><p class="exp-tag-translator-note__title" id="exp-tag-translator_note-1">Translator’s note</p><div class="exp-tag-translator-note__body"><p>The original plays on two meanings of the word.</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-translator-note" data-exp-tag="translator_note" role="note" aria-labelledby="exp-tag-translator_note-1"><p class="exp-tag-translator-note__title" id="exp-tag-translator_note-1">Translator’s note</p><div class="exp-tag-translator-note__body"><p>The original plays on two meanings of the word.</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-translator-note" data-exp-tag="translator_note" role="note" aria-labelledby="exp-tag-translator_note-1"><p class="exp-tag-translator-note__title" id="exp-tag-translator_note-1">Translator’s note</p><div class="exp-tag-translator-note__body"><p>The original plays on two meanings of the word.</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "translator_note",
    "tag": "translator_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "translator",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "The original plays on two meanings of the word.",
    "children": []
  }
]
```
