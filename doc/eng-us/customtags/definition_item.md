# Definition (`definition_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One term and its explanation in a definition list.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[definition_item]
Label=Definition
Description=One term and its explanation in a definition list.
Family=layout
Since=6.0.15
Icon=journal-text
CustomAttributes[]
CustomAttributes[]=term
AttributeType[term]=text
AttributeRequired[term]=true
AttributeMax[term]=160
AttributeLabel[term]=Term
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=term
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="definition_list" custom:layout="stacked"><paragraph><custom name="definition_item" custom:term="Siteaccess"><paragraph>A configured entry to the site.</paragraph></custom></paragraph><paragraph><custom name="definition_item" custom:term="Node"><paragraph>A place in the content tree.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="definition_list" layout="stacked"><paragraph><custom name="definition_item" term="Siteaccess"><paragraph>A configured entry to the site.</paragraph></custom></paragraph><paragraph><custom name="definition_item" term="Node"><paragraph>A place in the content tree.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="definition_item" term="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'definition_item' at /section/paragraph[1]/custom[1]: The attribute 'term' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Definition**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `term` | text | text field (Term, at most 160 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/definition_item-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<dl class="exp-tag exp-tag-definition-list exp-tag-definition-list--layout-stacked" data-exp-tag="definition_list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Siteaccess</dt><dd class="exp-tag-definition-item__text"><p>A configured entry to the site.</p></dd></div>

<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Node</dt><dd class="exp-tag-definition-item__text"><p>A place in the content tree.</p></dd></div>
</dl>
```

**E-mail**

```html
<dl class="exp-tag exp-tag-definition-list exp-tag-definition-list--layout-stacked" data-exp-tag="definition_list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Siteaccess</dt><dd class="exp-tag-definition-item__text"><p>A configured entry to the site.</p></dd></div>

<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Node</dt><dd class="exp-tag-definition-item__text"><p>A place in the content tree.</p></dd></div>
</dl>
```

**Print and PDF**

```html
<dl class="exp-tag exp-tag-definition-list exp-tag-definition-list--layout-stacked" data-exp-tag="definition_list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Siteaccess</dt><dd class="exp-tag-definition-item__text"><p>A configured entry to the site.</p></dd></div>

<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Node</dt><dd class="exp-tag-definition-item__text"><p>A place in the content tree.</p></dd></div>
</dl>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "definition_list",
    "tag": "definition_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "layout",
        "type": "select",
        "value": "stacked"
      }
    ],
    "errors": [],
    "text": "A configured entry to the site. A place in the content tree.",
    "children": [
      {
        "name": "definition_item",
        "tag": "definition_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "term",
            "type": "text",
            "value": "Siteaccess"
          }
        ],
        "errors": [],
        "text": "A configured entry to the site.",
        "children": []
      },
      {
        "name": "definition_item",
        "tag": "definition_item",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "term",
            "type": "text",
            "value": "Node"
          }
        ],
        "errors": [],
        "text": "A place in the content tree.",
        "children": []
      }
    ]
  }
]
```
