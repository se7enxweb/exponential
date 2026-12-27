# Float box (`float_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A box beside which the following text flows, on the left or the right. End the flow with `clear_float`.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[float_box]
Label=Float box
Description=A box beside which the following text flows, on the left or the right.
Family=layout
Since=6.0.15
Icon=layout-text-sidebar
CustomAttributes[]
CustomAttributes[]=side
CustomAttributes[]=width
AttributeType[side]=select
AttributeDefault[side]=end
AttributeOptions[side]=end;start
AttributeLabel[side]=Side
AttributeType[width]=select
AttributeDefault[width]=medium
AttributeOptions[width]=small;medium;large
AttributeLabel[width]=Width
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="float_box" custom:side="end" custom:width="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="float_box" side="end" width="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="float_box" side="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'float_box' at /section/paragraph[1]/custom[1]: The attribute 'side' must be one of: end, start.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Float box**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `side` | select | drop-down list: end, start (default end) | no |
| `width` | select | drop-down list: small, medium, large (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/float_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-end exp-tag-float-box--width-medium" data-exp-tag="float_box"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-end exp-tag-float-box--width-medium" data-exp-tag="float_box"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-end exp-tag-float-box--width-medium" data-exp-tag="float_box"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "float_box",
    "tag": "float_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "side",
        "type": "select",
        "value": "end"
      },
      {
        "name": "width",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
