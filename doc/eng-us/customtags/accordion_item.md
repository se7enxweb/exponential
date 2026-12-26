# Accordion item (`accordion_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One collapsible item of an accordion.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[accordion_item]
Label=Accordion item
Description=One collapsible item of an accordion.
Family=layout
Since=6.0.15
Icon=accordion-item
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=open
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Heading
AttributeType[open]=boolean
AttributeDefault[open]=false
AttributeLabel[open]=Open at first
Contains=block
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
<paragraph><custom name="accordion" custom:exclusive="true"><paragraph><custom name="accordion_item" custom:title="Delivery"><paragraph>Within three days.</paragraph></custom></paragraph><paragraph><custom name="accordion_item" custom:title="Returns"><paragraph>Within 30 days.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="accordion" exclusive="true"><paragraph><custom name="accordion_item" title="Delivery"><paragraph>Within three days.</paragraph></custom></paragraph><paragraph><custom name="accordion_item" title="Returns"><paragraph>Within 30 days.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="accordion_item" open="maybe"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'accordion_item' at /section/paragraph[1]/custom[1]: The attribute 'open' must be true or false.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Accordion item**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Heading, at most 200 characters) | yes |
| `open` | boolean | checkbox (Open at first) | no |

The dialog shows these fields in this order; its screenshot (`images/accordion_item-dialog.png`) is added once a site runs 6.0.15.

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
