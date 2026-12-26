# Ranked list (`ranked_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A ranking of items with large numbers, counting up or down. It holds the tags [`ranked_item`](ranked_item.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[ranked_list]
Label=Ranked list
Description=A ranking of items with large numbers, counting up or down.
Family=layout
Since=6.0.15
Icon=ranking
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=order
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[order]=select
AttributeDefault[order]=ascending
AttributeOptions[order]=ascending;descending
AttributeLabel[order]=Order
Contains=block
AllowedChildren[]
AllowedChildren[]=ranked_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="ranked_list" custom:title="Top three"><paragraph><custom name="ranked_item" custom:title="First place"><paragraph>Why it won.</paragraph></custom></paragraph><paragraph><custom name="ranked_item" custom:title="Second place"><paragraph>Close behind.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="ranked_list" title="Top three"><paragraph><custom name="ranked_item" title="First place"><paragraph>Why it won.</paragraph></custom></paragraph><paragraph><custom name="ranked_item" title="Second place"><paragraph>Close behind.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="ranked_list" order="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'ranked_list' at /section/paragraph[1]/custom[1]: The attribute 'order' must be one of: ascending, descending.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Ranked list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |
| `order` | select | drop-down list: ascending, descending (default ascending) | no |

The dialog shows these fields in this order; its screenshot (`images/ranked_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-ranked-list exp-tag-ranked-list--order-ascending" data-exp-tag="ranked_list" aria-labelledby="exp-tag-ranked_list-1"><p class="exp-tag-ranked-list__title" id="exp-tag-ranked_list-1">Top three</p><ol class="exp-tag-ranked-list__list">
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">First place</h3><div class="exp-tag-ranked-item__body"><p>Why it won.</p></div></li>

<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">Second place</h3><div class="exp-tag-ranked-item__body"><p>Close behind.</p></div></li>
</ol></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-ranked-list exp-tag-ranked-list--order-ascending" data-exp-tag="ranked_list" aria-labelledby="exp-tag-ranked_list-1"><p class="exp-tag-ranked-list__title" id="exp-tag-ranked_list-1">Top three</p><ol class="exp-tag-ranked-list__list">
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">First place</h3><div class="exp-tag-ranked-item__body"><p>Why it won.</p></div></li>

<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">Second place</h3><div class="exp-tag-ranked-item__body"><p>Close behind.</p></div></li>
</ol></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-ranked-list exp-tag-ranked-list--order-ascending" data-exp-tag="ranked_list" aria-labelledby="exp-tag-ranked_list-1"><p class="exp-tag-ranked-list__title" id="exp-tag-ranked_list-1">Top three</p><ol class="exp-tag-ranked-list__list">
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">First place</h3><div class="exp-tag-ranked-item__body"><p>Why it won.</p></div></li>

<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">Second place</h3><div class="exp-tag-ranked-item__body"><p>Close behind.</p></div></li>
</ol></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "ranked_list",
    "tag": "ranked_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Top three"
      },
      {
        "name": "order",
        "type": "select",
        "value": "ascending"
      }
    ],
    "errors": [],
    "text": "Why it won. Close behind.",
    "children": [
      {
        "name": "ranked_item",
        "tag": "ranked_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "First place"
          }
        ],
        "errors": [],
        "text": "Why it won.",
        "children": []
      },
      {
        "name": "ranked_item",
        "tag": "ranked_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "title",
            "type": "text",
            "value": "Second place"
          }
        ],
        "errors": [],
        "text": "Close behind.",
        "children": []
      }
    ]
  }
]
```
