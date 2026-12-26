# Glossary (`glossary`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A section that explains the special terms of a text in alphabetical order. It holds the tags [`definition_item`](definition_item.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[glossary]
Label=Glossary
Description=A section that explains the special terms of a text in alphabetical order.
Family=layout
Since=6.0.15
Icon=glossary
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
AllowedChildren[]
AllowedChildren[]=definition_item
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="glossary"><paragraph><custom name="definition_item" custom:term="Cache"><paragraph>Stored output for reuse.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="glossary"><paragraph><custom name="definition_item" term="Cache"><paragraph>Stored output for reuse.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="glossary" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'glossary' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Glossary**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Glossary".

The dialog shows these fields in this order; its screenshot (`images/glossary-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-glossary" data-exp-tag="glossary" role="doc-glossary" aria-labelledby="exp-tag-glossary-1"><h2 class="exp-tag-glossary__title" id="exp-tag-glossary-1">Glossary</h2><dl class="exp-tag-glossary__list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Cache</dt><dd class="exp-tag-definition-item__text"><p>Stored output for reuse.</p></dd></div>
</dl></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-glossary" data-exp-tag="glossary" role="doc-glossary" aria-labelledby="exp-tag-glossary-1"><h2 class="exp-tag-glossary__title" id="exp-tag-glossary-1">Glossary</h2><dl class="exp-tag-glossary__list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Cache</dt><dd class="exp-tag-definition-item__text"><p>Stored output for reuse.</p></dd></div>
</dl></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-glossary" data-exp-tag="glossary" role="doc-glossary" aria-labelledby="exp-tag-glossary-1"><h2 class="exp-tag-glossary__title" id="exp-tag-glossary-1">Glossary</h2><dl class="exp-tag-glossary__list">
<div class="exp-tag exp-tag-definition-item" data-exp-tag="definition_item"><dt class="exp-tag-definition-item__term">Cache</dt><dd class="exp-tag-definition-item__text"><p>Stored output for reuse.</p></dd></div>
</dl></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "glossary",
    "tag": "glossary",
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
    "text": "Stored output for reuse.",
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
            "value": "Cache"
          }
        ],
        "errors": [],
        "text": "Stored output for reuse.",
        "children": []
      }
    ]
  }
]
```
