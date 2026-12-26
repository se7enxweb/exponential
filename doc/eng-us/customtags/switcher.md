# Switcher (`switcher`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Equal parts in one row that switch to one column below a chosen width.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[switcher]
Label=Switcher
Description=Equal parts in one row that switch to one column below a chosen width.
Family=layout
Since=6.0.15
Icon=switcher
CustomAttributes[]
CustomAttributes[]=threshold
AttributeType[threshold]=select
AttributeDefault[threshold]=medium
AttributeOptions[threshold]=narrow;medium;wide
AttributeLabel[threshold]=Switch below
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="switcher" custom:threshold="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="switcher" threshold="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="switcher" threshold="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'switcher' at /section/paragraph[1]/custom[1]: The attribute 'threshold' must be one of: narrow, medium, wide.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Switcher**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `threshold` | select | drop-down list: narrow, medium, wide (default medium) | no |

The dialog shows these fields in this order; its screenshot (`images/switcher-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-medium" data-exp-tag="switcher"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-medium" data-exp-tag="switcher"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-medium" data-exp-tag="switcher"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "switcher",
    "tag": "switcher",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "threshold",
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
