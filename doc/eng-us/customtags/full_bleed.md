# Full-width band (`full_bleed`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A band that runs across the full width of the window, outside the text column.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[full_bleed]
Label=Full-width band
Description=A band that runs across the full width of the window, outside the text column.
Family=layout
Since=6.0.15
Icon=arrows-fullscreen
CustomAttributes[]
CustomAttributes[]=background
AttributeType[background]=select
AttributeDefault[background]=surface
AttributeOptions[background]=none;surface;accent;neutral
AttributeLabel[background]=Background
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="full_bleed" custom:background="surface"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="full_bleed" background="surface"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="full_bleed" background="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'full_bleed' at /section/paragraph[1]/custom[1]: The attribute 'background' must be one of: none, surface, accent, neutral.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Full-width band**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `background` | select | drop-down list: none, surface, accent, neutral (default surface) | no |

The dialog shows these fields in this order; its screenshot (`images/full_bleed-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-surface" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-surface" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-surface" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "full_bleed",
    "tag": "full_bleed",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "background",
        "type": "select",
        "value": "surface"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
