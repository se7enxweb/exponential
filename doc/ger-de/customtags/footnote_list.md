# Fußnotenliste (`footnote_list`)

Ein Block-Custom-Tag der Familie layout, seit 6.0.15, eingeschaltet mit `[CustomTagSettings] EnabledLibraryTags[]`. Die Stelle, an der die Fußnoten des Textes aufgelistet werden.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[footnote_list]
Label=Footnote list
Description=The place where the footnotes of the text are listed.
Family=layout
Since=6.0.15
Icon=footnotes
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=none
Interactive=true
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Gespeicherte Form (ezxml)

Der Tag im gespeicherten Rich Text, seine Attribute im Namensraum `custom:` (§12 der Referenz):

```xml
<paragraph>A claim<custom name="footnote">The source of the claim.</custom> in the text.</paragraph><paragraph><custom name="footnote_list"></custom></paragraph>
```

## Von Hand schreiben

In der vereinfachten XML-Eingabe (Importe, die REST- und GraphQL-Content-APIs, `exp:content`-Skripte), ohne das Präfix:

```xml
<paragraph>A claim<custom name="footnote">The source of the claim.</custom> in the text.</paragraph><paragraph><custom name="footnote_list"></custom></paragraph>
```

Ein ungültiger Wert wird abgelehnt; zum Beispiel

```xml
<custom name="footnote_list" title="xxxxxxxxxxxx..."></custom>  <!-- 130 Zeichen -->
```

ergibt (in der Sprache der Oberfläche)

> Custom tag 'footnote_list' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fußnotenliste**.
3. Füllen Sie den Dialog aus und wählen Sie **OK**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

| Attribut | Typ | Feld im Dialog | Pflicht |
|---|---|---|---|
| `title` | text | Textfeld (Titel, höchstens 120 Zeichen) | nein |

- `title`: Standard: „Anmerkungen“.

Der Dialog zeigt diese Felder in dieser Reihenfolge; sein Screenshot (`images/footnote_list-dialog.png`) kommt hinzu, sobald eine Site 6.0.15 ausführt.

## Ausgaben

Das HTML, das jede Ausgabe für das gespeicherte Beispiel oben erhält (ohne die Stylesheet- und Skript-Links, die im Web einmal pro Text ausgegeben werden):

**Web**

```html
<p>A claim
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="exp-tag-footnote-1"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">The source of the claim.</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>
 in the text.</p>
<aside class="exp-tag exp-tag-footnote-list" data-exp-tag="footnote_list" role="doc-endnotes" aria-labelledby="exp-tag-footnote_list-2" data-exp-back="Back to the text" hidden><p class="exp-tag-footnote-list__title" id="exp-tag-footnote_list-2">Notes</p><div class="exp-tag-footnote-list__body"></div></aside>
```

**E-Mail**

```html
<p>A claim
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="exp-tag-footnote-1"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">The source of the claim.</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>
 in the text.</p>
```

**Druck und PDF**

```html
<p>A claim
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="exp-tag-footnote-1"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">The source of the claim.</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>
 in the text.</p>
```

**API** (`customTags` des Rich-Text-Felds in REST und GraphQL, neben dem HTML):

```json
[
  {
    "name": "footnote",
    "tag": "footnote",
    "library": true,
    "inline": true,
    "attributes": [],
    "errors": [],
    "text": "The source of the claim.",
    "children": []
  },
  {
    "name": "footnote_list",
    "tag": "footnote_list",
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
    "text": "",
    "children": []
  }
]
```
