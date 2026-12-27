# Accordion (`accordion`)

A block custom tag of the family layout, in the default set since 6.0.15. A group of collapsible items, optionally with only one open at a time. Built on `details` and `summary`, which keyboards and screen readers know; works without JavaScript. It holds the tags [`accordion_item`](accordion_item.md). The module `customtags/accordion.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[accordion]
Label=Accordion
Description=A group of collapsible items, optionally with only one open at a time.
Family=layout
Since=6.0.15
Icon=menu-button-wide
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=exclusive
AttributeType[exclusive]=boolean
AttributeDefault[exclusive]=false
AttributeLabel[exclusive]=Only one open at a time
Contains=block
AllowedChildren[]
AllowedChildren[]=accordion_item
JavaScript[]
JavaScript[]=customtags/accordion.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="accordion" custom:exclusive="true"><paragraph><custom name="accordion_item" custom:title="Delivery"><paragraph>Within three days.</paragraph></custom></paragraph><paragraph><custom name="accordion_item" custom:title="Returns"><paragraph>Within 30 days.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="accordion" exclusive="true"><paragraph><custom name="accordion_item" title="Delivery"><paragraph>Within three days.</paragraph></custom></paragraph><paragraph><custom name="accordion_item" title="Returns"><paragraph>Within 30 days.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="accordion" exclusive="maybe"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'accordion' at /section/paragraph[1]/custom[1]: The attribute 'exclusive' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Accordion**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `exclusive` | boolean | checkbox (Only one open at a time) | no |

The dialog shows these fields in this order; its screenshot (`images/accordion-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion" data-exp-exclusive="exp-tag-accordion-1">
<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Delivery</summary><div class="exp-tag-accordion-item__body"><p>Within three days.</p></div></details>

<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Returns</summary><div class="exp-tag-accordion-item__body"><p>Within 30 days.</p></div></details>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion" data-exp-exclusive="exp-tag-accordion-1">
<div><p><strong>Delivery</strong></p><p>Within three days.</p></div>

<div><p><strong>Returns</strong></p><p>Within 30 days.</p></div>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion" data-exp-exclusive="exp-tag-accordion-1">
<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Delivery</summary><div class="exp-tag-accordion-item__body"><p>Within three days.</p></div></details>

<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"><summary class="exp-tag-accordion-item__summary">Returns</summary><div class="exp-tag-accordion-item__body"><p>Within 30 days.</p></div></details>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "accordion",
    "tag": "accordion",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "exclusive",
        "type": "boolean",
        "value": "true"
      }
    ],
    "errors": [],
    "text": "Within three days. Within 30 days.",
    "children": [
      {
        "name": "accordion_item",
        "tag": "accordion_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Delivery"
          },
          {
            "name": "open",
            "type": "boolean",
            "value": "false"
          }
        ],
        "errors": [],
        "text": "Within three days.",
        "children": []
      },
      {
        "name": "accordion_item",
        "tag": "accordion_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Returns"
          },
          {
            "name": "open",
            "type": "boolean",
            "value": "false"
          }
        ],
        "errors": [],
        "text": "Within 30 days.",
        "children": []
      }
    ]
  }
]
```
