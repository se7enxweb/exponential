# Fußnote (`footnote`)

Ein Inline-Custom-Tag der Familie layout, seit 6.0.15 in der Standardauswahl. Eine Anmerkung zu einer Textstelle, gesammelt als nummerierte Liste am Ende des Textes. Setzen Sie eine `footnote_list` dorthin, wo die Fußnoten stehen sollen; ohne sie kommen sie ans Ende des Textes. Nummerierte Verweise (`doc-noteref`) verlinken zu den Fußnoten und zurück. Ohne JavaScript steht die Fußnote in Klammern im Text. Das Modul `customtags/footnote.js` verbessert ihn nur; ohne es ist er lesbar.

Das Format jedes Teils: [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md); die Familie: [Übersicht](README.md).

## Definition

```ini
[footnote]
Label=Footnote
Description=A note to a passage, gathered as a numbered list at the end of the text.
Family=layout
Since=6.0.15
Icon=superscript
InDefaultSet=true
CustomAttributes[]
Contains=inline
JavaScript[]
JavaScript[]=customtags/footnote.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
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

Ein Attribut, das der Tag nicht hat, wird abgelehnt; zum Beispiel

```xml
<custom name="footnote" colour="red">x</custom>
```

ergibt (in der Sprache der Oberfläche)

> Attribute 'custom:colour' is not allowed in <custom> element.

## Mit dem Online-Editor einfügen

1. Setzen Sie den Cursor an die Stelle, an die der Tag kommt; markieren Sie zuerst den Text, den er umschließt.
2. Wählen Sie in der Werkzeugleiste die Custom-Tag-Schaltfläche, dann **Fußnote**.
3. Füllen Sie den Dialog aus und wählen Sie **Einfügen**. Ein Doppelklick auf den Tag öffnet den Dialog erneut.

Der Tag hat keine Attribute; der Dialog fügt ihn direkt ein.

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
