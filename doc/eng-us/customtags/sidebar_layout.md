# Sidebar layout (`sidebar_layout`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A narrow side part next to a wide main part; the first block inside is the side part.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[sidebar_layout]
Label=Sidebar layout
Description=A narrow side part next to a wide main part; the first block inside is the side part.
Family=layout
Since=6.0.15
Icon=layout-sidebar
CustomAttributes[]
CustomAttributes[]=side
CustomAttributes[]=side_width
AttributeType[side]=select
AttributeDefault[side]=start
AttributeOptions[side]=start;end
AttributeLabel[side]=Side
AttributeType[side_width]=select
AttributeDefault[side_width]=medium
AttributeOptions[side_width]=narrow;medium;wide
AttributeLabel[side_width]=Side width
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="sidebar_layout"><paragraph>Side part.</paragraph><paragraph>Main part with the longer text.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="sidebar_layout"><paragraph>Side part.</paragraph><paragraph>Main part with the longer text.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="sidebar_layout" side="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'sidebar_layout' at /section/paragraph[1]/custom[1]: The attribute 'side' must be one of: start, end.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Sidebar layout**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `side` | select | drop-down list: start, end (default start) | no |
| `side_width` | select | drop-down list: narrow, medium, wide (default medium) | no |

- `side`: Where the side part appears on wide screens.

The dialog shows these fields in this order; its screenshot (`images/sidebar_layout-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-start exp-tag-sidebar-layout--side-width-medium" data-exp-tag="sidebar_layout"><p>Side part.</p><p>Main part with the longer text.</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-start exp-tag-sidebar-layout--side-width-medium" data-exp-tag="sidebar_layout"><p>Side part.</p><p>Main part with the longer text.</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-start exp-tag-sidebar-layout--side-width-medium" data-exp-tag="sidebar_layout"><p>Side part.</p><p>Main part with the longer text.</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "sidebar_layout",
    "tag": "sidebar_layout",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "side",
        "type": "select",
        "value": "start"
      },
      {
        "name": "side_width",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Side part. Main part with the longer text.",
    "children": []
  }
]
```
