# Watermark (`watermark_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Shows a word such as "Draft" or "Sample" faintly behind a block.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[watermark_block]
Label=Watermark
Description=Shows a word such as "Draft" or "Sample" faintly behind a block.
Family=layout
Since=6.0.15
Icon=droplet-half
CustomAttributes[]
CustomAttributes[]=word
AttributeType[word]=select
AttributeDefault[word]=draft
AttributeOptions[word]=draft;sample;copy;confidential;void
AttributeLabel[word]=Word
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="watermark_block" custom:word="draft"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="watermark_block" word="draft"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="watermark_block" word="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'watermark_block' at /section/paragraph[1]/custom[1]: The attribute 'word' must be one of: draft, sample, copy, confidential, void.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Watermark**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `word` | select | drop-down list: draft, sample, copy, confidential, void (default draft) | no |

The dialog shows these fields in this order; its screenshot (`images/watermark_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-watermark-block exp-tag-watermark-block--word-draft" data-exp-tag="watermark_block" data-exp-watermark="Draft"><p class="exp-tag-sr">Draft</p><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-watermark-block exp-tag-watermark-block--word-draft" data-exp-tag="watermark_block" data-exp-watermark="Draft"><p class="exp-tag-sr">Draft</p><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-watermark-block exp-tag-watermark-block--word-draft" data-exp-tag="watermark_block" data-exp-watermark="Draft"><p class="exp-tag-sr">Draft</p><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "watermark_block",
    "tag": "watermark_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "word",
        "type": "select",
        "value": "draft"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
