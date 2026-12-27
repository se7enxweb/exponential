# Card (`card`)

A block custom tag of the family layout, in the default set since 6.0.15. A self-contained card with a heading and text, optionally linked as a whole. The whole card is clickable through the title link only, so screen readers hear one link.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[card]
Label=Card
Description=A self-contained card with a heading and text, optionally linked as a whole.
Family=layout
Since=6.0.15
Icon=card-text
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=eyebrow
CustomAttributes[]=url
CustomAttributes[]=variant
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[eyebrow]=text
AttributeMax[eyebrow]=60
AttributeLabel[eyebrow]=Label above the title
AttributeType[url]=text
AttributeLabel[url]=Address
AttributeType[variant]=select
AttributeDefault[variant]=bordered
AttributeOptions[variant]=bordered;raised;tinted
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
<paragraph><custom name="card" custom:title="Title" custom:variant="bordered"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="card" title="Title" variant="bordered"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="card" variant="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'card' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: bordered, raised, tinted.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Card**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | yes |
| `eyebrow` | text | text field (Label above the title, at most 60 characters) | no |
| `url` | text | text field (Address) | no |
| `variant` | select | drop-down list: bordered, raised, tinted (default bordered) | no |

The dialog shows these fields in this order; its screenshot (`images/card-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<article class="exp-tag exp-tag-card exp-tag-card--bordered" data-exp-tag="card" aria-labelledby="exp-tag-card-1"><h3 class="exp-tag-card__title" id="exp-tag-card-1">Title</h3><div class="exp-tag-card__body"><p>Text</p></div></article>
```

**E-mail**

```html
<article class="exp-tag exp-tag-card exp-tag-card--bordered" data-exp-tag="card" aria-labelledby="exp-tag-card-1"><h3 class="exp-tag-card__title" id="exp-tag-card-1">Title</h3><div class="exp-tag-card__body"><p>Text</p></div></article>
```

**Print and PDF**

```html
<article class="exp-tag exp-tag-card exp-tag-card--bordered" data-exp-tag="card" aria-labelledby="exp-tag-card-1"><h3 class="exp-tag-card__title" id="exp-tag-card-1">Title</h3><div class="exp-tag-card__body"><p>Text</p></div></article>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "card",
    "tag": "card",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "eyebrow",
        "type": "text",
        "value": null
      },
      {
        "name": "url",
        "type": "text",
        "value": null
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
