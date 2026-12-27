# Icon box (`icon_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short text with a heading and a symbol above it, for features or key points.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[icon_box]
Label=Icon box
Description=A short text with a heading and a symbol above it, for features or key points.
Family=layout
Since=6.0.15
Icon=info-square
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=symbol
CustomAttributes[]=color
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[symbol]=select
AttributeDefault[symbol]=star
AttributeOptions[symbol]=star;check;info;bolt;heart;shield;globe;clock;leaf;chat
AttributeLabel[symbol]=Symbol
AttributeType[color]=color
AttributeDefault[color]=accent
AttributeLabel[color]=Color
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="icon_box" custom:title="Title" custom:symbol="star" custom:color="accent"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="icon_box" title="Title" symbol="star" color="accent"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="icon_box" symbol="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'icon_box' at /section/paragraph[1]/custom[1]: The attribute 'symbol' must be one of: star, check, info, bolt, heart, shield, globe, clock, leaf, chat.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Icon box**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | yes |
| `symbol` | select | drop-down list: star, check, info, bolt, heart, shield, globe, clock, leaf, chat (default star) | no |
| `color` | color | drop-down list (Color) | no |

The dialog shows these fields in this order; its screenshot (`images/icon_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-icon-box exp-tag-icon-box--symbol-star exp-tag-icon-box--color-accent" data-exp-tag="icon_box"><span class="exp-tag-icon-box__symbol" aria-hidden="true"></span><h3 class="exp-tag-icon-box__title">Title</h3><div class="exp-tag-icon-box__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-icon-box exp-tag-icon-box--symbol-star exp-tag-icon-box--color-accent" data-exp-tag="icon_box"><span class="exp-tag-icon-box__symbol" aria-hidden="true"></span><h3 class="exp-tag-icon-box__title">Title</h3><div class="exp-tag-icon-box__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-icon-box exp-tag-icon-box--symbol-star exp-tag-icon-box--color-accent" data-exp-tag="icon_box"><span class="exp-tag-icon-box__symbol" aria-hidden="true"></span><h3 class="exp-tag-icon-box__title">Title</h3><div class="exp-tag-icon-box__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "icon_box",
    "tag": "icon_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "symbol",
        "type": "select",
        "value": "star"
      },
      {
        "name": "color",
        "type": "color",
        "value": "accent"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
