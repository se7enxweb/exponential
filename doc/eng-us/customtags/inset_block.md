# Inset block (`inset_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Indents a passage from both sides to set it apart from the surrounding text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[inset_block]
Label=Inset block
Description=Indents a passage from both sides to set it apart from the surrounding text.
Family=layout
Since=6.0.15
Icon=indent
CustomAttributes[]
CustomAttributes[]=size
AttributeType[size]=select
AttributeDefault[size]=medium
AttributeOptions[size]=small;medium;large
AttributeLabel[size]=Size
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="inset_block" custom:size="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="inset_block" size="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="inset_block" size="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'inset_block' at /section/paragraph[1]/custom[1]: The attribute 'size' must be one of: small, medium, large.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Inset block**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `size` | select | drop-down list: small, medium, large (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/inset_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-medium" data-exp-tag="inset_block"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-medium" data-exp-tag="inset_block"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-medium" data-exp-tag="inset_block"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "inset_block",
    "tag": "inset_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "size",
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
