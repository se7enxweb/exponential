# Centered block (`centered_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A narrower block centered in the text column, for a short statement or a call to read on.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[centered_block]
Label=Centered block
Description=A narrower block centered in the text column, for a short statement or a call to read on.
Family=layout
Since=6.0.15
Icon=align-center
CustomAttributes[]
CustomAttributes[]=width
CustomAttributes[]=text_center
AttributeType[width]=select
AttributeDefault[width]=medium
AttributeOptions[width]=small;medium;large
AttributeLabel[width]=Width
AttributeType[text_center]=boolean
AttributeDefault[text_center]=true
AttributeLabel[text_center]=Center the text
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="centered_block" custom:width="medium" custom:text_center="true"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="centered_block" width="medium" text_center="true"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="centered_block" width="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'centered_block' at /section/paragraph[1]/custom[1]: The attribute 'width' must be one of: small, medium, large.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Centered block**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `width` | select | drop-down list: small, medium, large (default medium) | no |
| `text_center` | boolean | checkbox (Center the text) | no |

The dialog shows these fields in this order; its screenshot (`images/centered_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-medium exp-tag-centered-block--text-center" data-exp-tag="centered_block"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-medium exp-tag-centered-block--text-center" data-exp-tag="centered_block"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-medium exp-tag-centered-block--text-center" data-exp-tag="centered_block"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "centered_block",
    "tag": "centered_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "width",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "text_center",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
