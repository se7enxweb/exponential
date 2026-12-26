# Reference list (`reference_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The list of sources a text cites. It holds the tags [`reference_item`](reference_item.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[reference_list]
Label=Reference list
Description=The list of sources a text cites.
Family=layout
Since=6.0.15
Icon=bibliography
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=reference_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="reference_list"><paragraph><custom name="reference_item" custom:key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="reference_list"><paragraph><custom name="reference_item" key="smith2020">Smith, J. (2020). A book.</custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="reference_list" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'reference_list' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Reference list**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "References".

The dialog shows these fields in this order; its screenshot (`images/reference_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-1"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-1">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-1"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-1">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-reference-list" data-exp-tag="reference_list" role="doc-bibliography" aria-labelledby="exp-tag-reference_list-1"><h2 class="exp-tag-reference-list__title" id="exp-tag-reference_list-1">References</h2><ol class="exp-tag-reference-list__list">
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-smith2020">Smith, J. (2020). A book.</li>
</ol></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "reference_list",
    "tag": "reference_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Smith, J. (2020). A book.",
    "children": [
      {
        "name": "reference_item",
        "tag": "reference_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "key",
            "type": "text",
            "value": "smith2020"
          },
          {
            "name": "url",
            "type": "text",
            "value": null
          }
        ],
        "errors": [],
        "text": "Smith, J. (2020). A book.",
        "children": []
      }
    ]
  }
]
```
