# Panel (`panel`)

A block custom tag of the family layout, in the default set since 6.0.15. A framed box that groups related content.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[panel]
Label=Panel
Description=A framed box that groups related content.
Family=layout
Since=6.0.15
Icon=window
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=variant
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[variant]=select
AttributeDefault[variant]=bordered
AttributeOptions[variant]=bordered;plain;raised;tinted
AttributeLabel[variant]=Style
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="panel" custom:title="Title" custom:variant="bordered"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="panel" title="Title" variant="bordered"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="panel" variant="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'panel' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: bordered, plain, raised, tinted.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Panel**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |
| `variant` | select | drop-down list: bordered, plain, raised, tinted (default bordered) | no |

The dialog shows these fields in this order; its screenshot (`images/panel-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-panel exp-tag-panel--bordered" data-exp-tag="panel"><p class="exp-tag-panel__title" id="exp-tag-panel-1">Title</p><div class="exp-tag-panel__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-panel exp-tag-panel--bordered" data-exp-tag="panel"><p class="exp-tag-panel__title" id="exp-tag-panel-1">Title</p><div class="exp-tag-panel__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-panel exp-tag-panel--bordered" data-exp-tag="panel"><p class="exp-tag-panel__title" id="exp-tag-panel-1">Title</p><div class="exp-tag-panel__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "panel",
    "tag": "panel",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "variant",
        "type": "select",
        "value": "bordered"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
