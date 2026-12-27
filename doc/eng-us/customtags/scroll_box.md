# Scroll box (`scroll_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A box of limited height whose content scrolls, for long lists or legal text. A named, focusable region, so keyboard users can scroll it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[scroll_box]
Label=Scroll box
Description=A box of limited height whose content scrolls, for long lists or legal text.
Family=layout
Since=6.0.15
Icon=arrows-vertical
CustomAttributes[]
CustomAttributes[]=label
CustomAttributes[]=height
AttributeType[label]=text
AttributeRequired[label]=true
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
AttributeType[height]=select
AttributeDefault[height]=medium
AttributeOptions[height]=small;medium;large
AttributeLabel[height]=Height
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="scroll_box" custom:label="Name for screen readers" custom:height="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="scroll_box" label="Name for screen readers" height="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="scroll_box" height="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'scroll_box' at /section/paragraph[1]/custom[1]: The attribute 'height' must be one of: small, medium, large.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Scroll box**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | yes |
| `height` | select | drop-down list: small, medium, large (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/scroll_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-medium" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-medium" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-medium" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "scroll_box",
    "tag": "scroll_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Name for screen readers"
      },
      {
        "name": "height",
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
