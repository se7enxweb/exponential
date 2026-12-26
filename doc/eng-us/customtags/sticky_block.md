# Sticky block (`sticky_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A block that stays in view at the top or bottom while the reader scrolls past its section.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[sticky_block]
Label=Sticky block
Description=A block that stays in view at the top or bottom while the reader scrolls past its section.
Family=layout
Since=6.0.15
Icon=pin
CustomAttributes[]
CustomAttributes[]=position
AttributeType[position]=select
AttributeDefault[position]=top
AttributeOptions[position]=top;bottom
AttributeLabel[position]=Position
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="sticky_block" custom:position="top"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="sticky_block" position="top"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="sticky_block" position="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'sticky_block' at /section/paragraph[1]/custom[1]: The attribute 'position' must be one of: top, bottom.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Sticky block**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `position` | select | drop-down list: top, bottom (default top) | no |

The dialog shows these fields in this order; its screenshot (`images/sticky_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-top" data-exp-tag="sticky_block"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-top" data-exp-tag="sticky_block"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-top" data-exp-tag="sticky_block"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "sticky_block",
    "tag": "sticky_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "position",
        "type": "select",
        "value": "top"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
