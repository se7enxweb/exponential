# Dialog box (`dialog_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Content that opens in a dialog window from a button, such as terms or a longer explanation. A modal `dialog` (focus moves in, Escape closes, focus returns to the button). Without JavaScript the content is shown in place. The module `customtags/dialog_box.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[dialog_box]
Label=Dialog box
Description=Content that opens in a dialog window from a button, such as terms or a longer explanation.
Family=layout
Since=6.0.15
Icon=window
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=button_label
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeLabel[title]=Dialog heading
AttributeType[button_label]=text
AttributeMax[button_label]=60
AttributeLabel[button_label]=Button text
Contains=block
JavaScript[]
JavaScript[]=customtags/dialog_box.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="dialog_box" custom:title="Dialog heading"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="dialog_box" title="Dialog heading"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="dialog_box" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'dialog_box' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Dialog box**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Dialog heading, at most 120 characters) | yes |
| `button_label` | text | text field (Button text, at most 60 characters) | no |

- `button_label`: Default: the dialog heading.

The dialog shows these fields in this order; its screenshot (`images/dialog_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-dialog-box" data-exp-tag="dialog_box" aria-labelledby="exp-tag-dialog_box-1" role="region" data-exp-close="Close"><button type="button" class="exp-tag-dialog-box__open" hidden>Dialog heading</button><div class="exp-tag-dialog-box__panel"><h3 class="exp-tag-dialog-box__title" id="exp-tag-dialog_box-1">Dialog heading</h3><div class="exp-tag-dialog-box__body"><p>Text</p></div></div></div>
```

**E-mail**

```html
<div><p><strong>Dialog heading</strong></p><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-dialog-box" data-exp-tag="dialog_box" aria-labelledby="exp-tag-dialog_box-1" role="region" data-exp-close="Close"><button type="button" class="exp-tag-dialog-box__open" hidden>Dialog heading</button><div class="exp-tag-dialog-box__panel"><h3 class="exp-tag-dialog-box__title" id="exp-tag-dialog_box-1">Dialog heading</h3><div class="exp-tag-dialog-box__body"><p>Text</p></div></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "dialog_box",
    "tag": "dialog_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Dialog heading"
      },
      {
        "name": "button_label",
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
