# Content width (`content_width`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Limits the line length of a passage to a comfortable reading width.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[content_width]
Label=Content width
Description=Limits the line length of a passage to a comfortable reading width.
Family=layout
Since=6.0.15
Icon=arrows
CustomAttributes[]
CustomAttributes[]=width
AttributeType[width]=select
AttributeDefault[width]=text
AttributeOptions[width]=narrow;text;wide
AttributeLabel[width]=Width
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="content_width" custom:width="text"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="content_width" width="text"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="content_width" width="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'content_width' at /section/paragraph[1]/custom[1]: The attribute 'width' must be one of: narrow, text, wide.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Content width**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `width` | select | drop-down list: narrow, text, wide (default text) | no |

The dialog shows these fields in this order; its screenshot (`images/content_width-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-content-width exp-tag-content-width--width-text" data-exp-tag="content_width"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-content-width exp-tag-content-width--width-text" data-exp-tag="content_width"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-content-width exp-tag-content-width--width-text" data-exp-tag="content_width"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "content_width",
    "tag": "content_width",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "width",
        "type": "select",
        "value": "text"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
