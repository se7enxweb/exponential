# Back to top (`back_to_top`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A link that takes the reader back to the top of the page.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[back_to_top]
Label=Back to top
Description=A link that takes the reader back to the top of the page.
Family=layout
Since=6.0.15
Icon=arrow-up
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Link text
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="back_to_top"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="back_to_top"></custom>
```

An invalid value is refused; for example

```xml
<custom name="back_to_top" label="xxxxxxxxxxxx..."></custom>  <!-- 70 characters -->
```

gives

> Custom tag 'back_to_top' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Back to top**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Link text, at most 60 characters) | no |

- `label`: Default: "Back to top".

The dialog shows these fields in this order; its screenshot (`images/back_to_top-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-back-to-top" data-exp-tag="back_to_top"><a class="exp-tag-back-to-top__link" href="#top">Back to top</a></p>
```

**E-mail**

```html
(empty)
```

**Print and PDF**

```html
(empty)
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "back_to_top",
    "tag": "back_to_top",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
