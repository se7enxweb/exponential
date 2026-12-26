# Footnote list (`footnote_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The place where the footnotes of the text are listed.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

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

An invalid value is refused; for example

```xml
<custom name="footnote_list" title="xxxxxxxxxxxx..."></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'footnote_list' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Footnote list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Notes".

The dialog shows these fields in this order; its screenshot (`images/footnote_list-dialog.png`) is added once a site runs 6.0.15.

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
