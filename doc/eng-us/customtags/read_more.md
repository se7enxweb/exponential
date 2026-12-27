# Read more (`read_more`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Shows the first lines of a long passage and the rest after the reader asks for it. The whole text is in the page; without JavaScript it is shown in full. The module `customtags/read_more.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[read_more]
Label=Read more
Description=Shows the first lines of a long passage and the rest after the reader asks for it.
Family=layout
Since=6.0.15
Icon=arrow-right-circle
CustomAttributes[]
CustomAttributes[]=lines
CustomAttributes[]=label
AttributeType[lines]=select
AttributeDefault[lines]=five
AttributeOptions[lines]=three;five;eight
AttributeLabel[lines]=Lines shown first
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Button text
Contains=block
JavaScript[]
JavaScript[]=customtags/read_more.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="read_more" custom:lines="five"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="read_more" lines="five"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="read_more" lines="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'read_more' at /section/paragraph[1]/custom[1]: The attribute 'lines' must be one of: three, five, eight.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Read more**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `lines` | select | drop-down list: three, five, eight (default five) | no |
| `label` | text | text field (Button text, at most 60 characters) | no |

- `label`: Default: "Read more".

The dialog shows these fields in this order; its screenshot (`images/read_more-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-read-more exp-tag-read-more--lines-five" data-exp-tag="read_more" id="exp-tag-read_more-1"><div class="exp-tag-read-more__body"><p>Text</p></div><button type="button" class="exp-tag-read-more__toggle" aria-expanded="false" aria-controls="exp-tag-read_more-1" hidden>Read more</button></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-read-more exp-tag-read-more--lines-five" data-exp-tag="read_more" id="exp-tag-read_more-1"><div class="exp-tag-read-more__body"><p>Text</p></div><button type="button" class="exp-tag-read-more__toggle" aria-expanded="false" aria-controls="exp-tag-read_more-1" hidden>Read more</button></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-read-more exp-tag-read-more--lines-five" data-exp-tag="read_more" id="exp-tag-read_more-1"><div class="exp-tag-read-more__body"><p>Text</p></div><button type="button" class="exp-tag-read-more__toggle" aria-expanded="false" aria-controls="exp-tag-read_more-1" hidden>Read more</button></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "read_more",
    "tag": "read_more",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "lines",
        "type": "select",
        "value": "five"
      },
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
