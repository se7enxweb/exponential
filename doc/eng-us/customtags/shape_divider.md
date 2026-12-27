# Shape divider (`shape_divider`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A decorative wave, slant or curve between two sections.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[shape_divider]
Label=Shape divider
Description=A decorative wave, slant or curve between two sections.
Family=layout
Since=6.0.15
Icon=water
CustomAttributes[]
CustomAttributes[]=shape
CustomAttributes[]=color
AttributeType[shape]=select
AttributeDefault[shape]=wave
AttributeOptions[shape]=wave;slant;curve;zigzag
AttributeLabel[shape]=Shape
AttributeType[color]=color
AttributeDefault[color]=neutral
AttributeLabel[color]=Color
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="shape_divider" custom:shape="wave" custom:color="neutral"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="shape_divider" shape="wave" color="neutral"></custom>
```

An invalid value is refused; for example

```xml
<custom name="shape_divider" shape="purple"></custom>
```

gives

> Custom tag 'shape_divider' at /section/paragraph[1]/custom[1]: The attribute 'shape' must be one of: wave, slant, curve, zigzag.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Shape divider**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `shape` | select | drop-down list: wave, slant, curve, zigzag (default wave) | no |
| `color` | color | drop-down list (Color) | no |

The dialog shows these fields in this order; its screenshot (`images/shape_divider-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-shape-divider exp-tag-shape-divider--shape-wave exp-tag-shape-divider--color-neutral" data-exp-tag="shape_divider" aria-hidden="true"></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-shape-divider exp-tag-shape-divider--shape-wave exp-tag-shape-divider--color-neutral" data-exp-tag="shape_divider" aria-hidden="true"></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-shape-divider exp-tag-shape-divider--shape-wave exp-tag-shape-divider--color-neutral" data-exp-tag="shape_divider" aria-hidden="true"></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "shape_divider",
    "tag": "shape_divider",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "shape",
        "type": "select",
        "value": "wave"
      },
      {
        "name": "color",
        "type": "color",
        "value": "neutral"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
