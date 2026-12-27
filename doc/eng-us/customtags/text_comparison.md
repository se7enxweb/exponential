# Text comparison (`text_comparison`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. An old and a new wording side by side, as in a synopsis of amendments. Put the old wording first and the new wording second.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_comparison]
Label=Text comparison
Description=An old and a new wording side by side, as in a synopsis of amendments.
Family=layout
Since=6.0.15
Icon=layout-split
CustomAttributes[]
CustomAttributes[]=old_label
CustomAttributes[]=new_label
AttributeType[old_label]=text
AttributeMax[old_label]=60
AttributeLabel[old_label]=Label of the old version
AttributeType[new_label]=text
AttributeMax[new_label]=60
AttributeLabel[new_label]=Label of the new version
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="text_comparison"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="text_comparison"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="text_comparison" old_label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 70 characters -->
```

gives

> Custom tag 'text_comparison' at /section/paragraph[1]/custom[1]: The attribute 'old_label' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Text comparison**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `old_label` | text | text field (Label of the old version, at most 60 characters) | no |
| `new_label` | text | text field (Label of the new version, at most 60 characters) | no |

- `old_label`: Default: "Old version".
- `new_label`: Default: "New version".

The dialog shows these fields in this order; its screenshot (`images/text_comparison-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-text-comparison" data-exp-tag="text_comparison"><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--old">Old version</p><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--new">New version</p><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-text-comparison" data-exp-tag="text_comparison"><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--old">Old version</p><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--new">New version</p><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-text-comparison" data-exp-tag="text_comparison"><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--old">Old version</p><p class="exp-tag-text-comparison__label exp-tag-text-comparison__label--new">New version</p><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_comparison",
    "tag": "text_comparison",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "old_label",
        "type": "text",
        "value": null
      },
      {
        "name": "new_label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
