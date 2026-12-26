# Aspect ratio box (`aspect_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A box that keeps a fixed ratio of width to height, for a picture or a short text. A picture fills the box and is cropped to its ratio. The box grows when its text needs more room, so no text is cut off.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[aspect_box]
Label=Aspect ratio box
Description=A box that keeps a fixed ratio of width to height, for a picture or a short text.
Family=layout
Since=6.0.15
Icon=aspect-ratio
CustomAttributes[]
CustomAttributes[]=ratio
AttributeType[ratio]=select
AttributeDefault[ratio]=wide
AttributeOptions[ratio]=wide;standard;square;portrait
AttributeLabel[ratio]=Ratio
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="aspect_box" custom:ratio="wide"><paragraph>A short statement in a wide box.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="aspect_box" ratio="wide"><paragraph>A short statement in a wide box.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="aspect_box" ratio="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'aspect_box' at /section/paragraph[1]/custom[1]: The attribute 'ratio' must be one of: wide, standard, square, portrait.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Aspect ratio box**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `ratio` | select | drop-down list: wide, standard, square, portrait (default wide) | no |

- `ratio`: `wide` is 16:9, `standard` 4:3, `square` 1:1, `portrait` 3:4.

The dialog shows these fields in this order; its screenshot (`images/aspect_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-wide" data-exp-tag="aspect_box"><p>A short statement in a wide box.</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-wide" data-exp-tag="aspect_box"><p>A short statement in a wide box.</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-wide" data-exp-tag="aspect_box"><p>A short statement in a wide box.</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "aspect_box",
    "tag": "aspect_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "ratio",
        "type": "select",
        "value": "wide"
      }
    ],
    "errors": [],
    "text": "A short statement in a wide box.",
    "children": []
  }
]
```
