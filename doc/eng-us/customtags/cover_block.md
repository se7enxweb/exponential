# Cover block (`cover_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A tall block whose content is centered vertically, for an opening statement.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[cover_block]
Label=Cover block
Description=A tall block whose content is centered vertically, for an opening statement.
Family=layout
Since=6.0.15
Icon=cover
CustomAttributes[]
CustomAttributes[]=height
AttributeType[height]=select
AttributeDefault[height]=medium
AttributeOptions[height]=small;medium;large;screen
AttributeLabel[height]=Minimum height
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="cover_block" custom:height="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="cover_block" height="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="cover_block" height="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'cover_block' at /section/paragraph[1]/custom[1]: The attribute 'height' must be one of: small, medium, large, screen.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Cover block**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `height` | select | drop-down list: small, medium, large, screen (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/cover_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-cover-block exp-tag-cover-block--height-medium" data-exp-tag="cover_block"><div class="exp-tag-cover-block__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-cover-block exp-tag-cover-block--height-medium" data-exp-tag="cover_block"><div class="exp-tag-cover-block__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-cover-block exp-tag-cover-block--height-medium" data-exp-tag="cover_block"><div class="exp-tag-cover-block__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "cover_block",
    "tag": "cover_block",
    "library": true,
    "inline": false,
    "attributes": [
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
