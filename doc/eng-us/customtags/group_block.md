# Group (`group_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Groups several blocks so they move, nest and are styled together, without a visible frame.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[group_block]
Label=Group
Description=Groups several blocks so they move, nest and are styled together, without a visible frame.
Family=layout
Since=6.0.15
Icon=collection
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="group_block"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="group_block"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="group_block" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'group_block' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Group**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | no |

- `label`: Only when the group should be announced as a group.

The dialog shows these fields in this order; its screenshot (`images/group_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "group_block",
    "tag": "group_block",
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
    "text": "Text",
    "children": []
  }
]
```
