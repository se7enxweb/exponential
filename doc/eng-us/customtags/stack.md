# Stack (`stack`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Blocks one below the other with an even space between them.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[stack]
Label=Stack
Description=Blocks one below the other with an even space between them.
Family=layout
Since=6.0.15
Icon=stack
CustomAttributes[]
CustomAttributes[]=gap
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="stack" custom:gap="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="stack" gap="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="stack" gap="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'stack' at /section/paragraph[1]/custom[1]: The attribute 'gap' must be one of: small, medium, large.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Stack**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `gap` | select | drop-down list: small, medium, large (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/stack-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-medium" data-exp-tag="stack"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-medium" data-exp-tag="stack"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-medium" data-exp-tag="stack"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "stack",
    "tag": "stack",
    "library": true,
    "inline": false,
    "attributes": [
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
