# Footnote (`footnote`)

An inline custom tag of the family layout, in the default set since 6.0.15. A note to a passage, gathered as a numbered list at the end of the text. Place a `footnote_list` where the notes should appear; without one they go to the end of the text. Numbered references (`doc-noteref`) link to the notes and back. Without JavaScript the note stays in brackets in the text. The module `customtags/footnote.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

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

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A claim<custom name="footnote">The source of the claim.</custom> in the text.</paragraph><paragraph><custom name="footnote_list"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A claim<custom name="footnote">The source of the claim.</custom> in the text.</paragraph><paragraph><custom name="footnote_list"></custom></paragraph>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="footnote" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Footnote**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A claim
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="exp-tag-footnote-1"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">The source of the claim.</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>
 in the text.</p>
<aside class="exp-tag exp-tag-footnote-list" data-exp-tag="footnote_list" role="doc-endnotes" aria-labelledby="exp-tag-footnote_list-2" data-exp-back="Back to the text" hidden><p class="exp-tag-footnote-list__title" id="exp-tag-footnote_list-2">Notes</p><div class="exp-tag-footnote-list__body"></div></aside>
```

**E-mail**

```html
<p>A claim
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="exp-tag-footnote-1"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">The source of the claim.</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>
 in the text.</p>
```

**Print and PDF**

```html
<p>A claim
<span class="exp-tag exp-tag-footnote" data-exp-tag="footnote" id="exp-tag-footnote-1"><span class="exp-tag-footnote__open" aria-hidden="true"> (</span><span class="exp-tag-footnote__text" role="doc-footnote">The source of the claim.</span><span class="exp-tag-footnote__close" aria-hidden="true">)</span></span>
 in the text.</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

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
