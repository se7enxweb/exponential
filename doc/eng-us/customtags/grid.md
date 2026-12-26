# Grid (`grid`)

A block custom tag of the family layout, in the default set since 6.0.15. A responsive grid that fits as many cells in a row as the width allows. Each block inside becomes a cell; use `grid_cell` when a cell spans more than one column.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[grid]
Label=Grid
Description=A responsive grid that fits as many cells in a row as the width allows.
Family=layout
Since=6.0.15
Icon=grid
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=min_width
CustomAttributes[]=gap
AttributeType[min_width]=select
AttributeDefault[min_width]=medium
AttributeOptions[min_width]=narrow;medium;wide
AttributeLabel[min_width]=Minimum cell width
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=none;small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="grid" custom:min_width="medium" custom:gap="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="grid" min_width="medium" gap="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="grid" min_width="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'grid' at /section/paragraph[1]/custom[1]: The attribute 'min_width' must be one of: narrow, medium, wide.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Grid**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `min_width` | select | drop-down list: narrow, medium, wide (default medium) | no |
| `gap` | select | drop-down list: none, small, medium, large (default medium) | no |

- `gap`: Space between the parts.

The dialog shows these fields in this order; its screenshot (`images/grid-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "grid",
    "tag": "grid",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "min_width",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "gap",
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
