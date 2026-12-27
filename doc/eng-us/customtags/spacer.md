# Spacer (`spacer`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Empty vertical space between two blocks.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[spacer]
Label=Spacer
Description=Empty vertical space between two blocks.
Family=layout
Since=6.0.15
Icon=arrows-vertical
CustomAttributes[]
CustomAttributes[]=size
AttributeType[size]=select
AttributeDefault[size]=medium
AttributeOptions[size]=small;medium;large;xlarge
AttributeLabel[size]=Size
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="spacer" custom:size="medium"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="spacer" size="medium"></custom>
```

An invalid value is refused; for example

```xml
<custom name="spacer" size="purple"></custom>
```

gives

> Custom tag 'spacer' at /section/paragraph[1]/custom[1]: The attribute 'size' must be one of: small, medium, large, xlarge.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Spacer**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `size` | select | drop-down list: small, medium, large, xlarge (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/spacer-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-spacer exp-tag-spacer--size-medium" data-exp-tag="spacer" aria-hidden="true"></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-spacer exp-tag-spacer--size-medium" data-exp-tag="spacer" aria-hidden="true"></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-spacer exp-tag-spacer--size-medium" data-exp-tag="spacer" aria-hidden="true"></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "spacer",
    "tag": "spacer",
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
    "text": "",
    "children": []
  }
]
```
