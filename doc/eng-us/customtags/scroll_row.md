# Scrolling row (`scroll_row`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A row of items that scrolls sideways when it is wider than the page. A named, focusable region, so keyboard users can scroll it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[scroll_row]
Label=Scrolling row
Description=A row of items that scrolls sideways when it is wider than the page.
Family=layout
Since=6.0.15
Icon=arrows-expand-vertical
CustomAttributes[]
CustomAttributes[]=label
CustomAttributes[]=snap
AttributeType[label]=text
AttributeRequired[label]=true
AttributeMax[label]=80
AttributeLabel[label]=Name for screen readers
AttributeType[snap]=boolean
AttributeDefault[snap]=true
AttributeLabel[snap]=Snap to items
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="scroll_row" custom:label="Name for screen readers" custom:snap="true"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="scroll_row" label="Name for screen readers" snap="true"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="scroll_row" snap="maybe"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'scroll_row' at /section/paragraph[1]/custom[1]: The attribute 'snap' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Scrolling row**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Name for screen readers, at most 80 characters) | yes |
| `snap` | boolean | checkbox (Snap to items) | no |

The dialog shows these fields in this order; its screenshot (`images/scroll_row-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-scroll-row exp-tag-scroll-row--snap" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-scroll-row exp-tag-scroll-row--snap" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-scroll-row exp-tag-scroll-row--snap" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="Name for screen readers"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "scroll_row",
    "tag": "scroll_row",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Name for screen readers"
      },
      {
        "name": "snap",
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
