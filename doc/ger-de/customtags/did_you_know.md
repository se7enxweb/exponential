# Wussten Sie schon (`did_you_know`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Eine überraschende oder nützliche Zusatzinformation neben dem Haupttext.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[did_you_know]
Label=Did you know
Description=A surprising or useful extra fact beside the main text.
Family=layout
Since=6.0.15
Icon=lightbulb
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
<paragraph><custom name="did_you_know"><paragraph>The first web page is still online.</paragraph></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<custom name="did_you_know"><paragraph>The first web page is still online.</paragraph></custom>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="did_you_know" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'did_you_know' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Wussten Sie schon**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Wussten Sie schon?“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/did_you_know-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<aside class="exp-tag exp-tag-did-you-know" data-exp-tag="did_you_know" role="note" aria-labelledby="exp-tag-did_you_know-1"><p class="exp-tag-did-you-know__title" id="exp-tag-did_you_know-1">Did you know?</p><div class="exp-tag-did-you-know__body"><p>The first web page is still online.</p></div></aside>
```

**E-Mail**

```html
<aside class="exp-tag exp-tag-did-you-know" data-exp-tag="did_you_know" role="note" aria-labelledby="exp-tag-did_you_know-1"><p class="exp-tag-did-you-know__title" id="exp-tag-did_you_know-1">Did you know?</p><div class="exp-tag-did-you-know__body"><p>The first web page is still online.</p></div></aside>
```

**Druck und PDF**

```html
<aside class="exp-tag exp-tag-did-you-know" data-exp-tag="did_you_know" role="note" aria-labelledby="exp-tag-did_you_know-1"><p class="exp-tag-did-you-know__title" id="exp-tag-did_you_know-1">Did you know?</p><div class="exp-tag-did-you-know__body"><p>The first web page is still online.</p></div></aside>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "did_you_know",
    "tag": "did_you_know",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "The first web page is still online.",
    "children": []
  }
]
```
