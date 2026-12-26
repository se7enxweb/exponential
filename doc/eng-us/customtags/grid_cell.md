# Grid cell (`grid_cell`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A cell of a grid that can span several columns or rows.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[grid_cell]
Label=Grid cell
Description=A cell of a grid that can span several columns or rows.
Family=layout
Since=6.0.15
Icon=grid-cell
CustomAttributes[]
CustomAttributes[]=span
CustomAttributes[]=row_span
AttributeType[span]=select
AttributeDefault[span]=one
AttributeOptions[span]=one;two;three;full
AttributeLabel[span]=Columns to span
AttributeType[row_span]=select
AttributeDefault[row_span]=one
AttributeOptions[row_span]=one;two;three
AttributeLabel[row_span]=Rows to span
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="grid"><paragraph><custom name="grid_cell" custom:span="two"><paragraph>A wide cell.</paragraph></custom></paragraph><paragraph>A cell.</paragraph><paragraph>A cell.</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="grid"><paragraph><custom name="grid_cell" span="two"><paragraph>A wide cell.</paragraph></custom></paragraph><paragraph>A cell.</paragraph><paragraph>A cell.</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="grid_cell" span="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'grid_cell' at /section/paragraph[1]/custom[1]: The attribute 'span' must be one of: one, two, three, full.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Grid cell**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `span` | select | drop-down list: one, two, three, full (default one) | no |
| `row_span` | select | drop-down list: one, two, three (default one) | no |

The dialog shows these fields in this order; its screenshot (`images/grid_cell-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid">
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-two exp-tag-grid-cell--row-span-one" data-exp-tag="grid_cell"><p>A wide cell.</p></div>
<p>A cell.</p><p>A cell.</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid">
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-two exp-tag-grid-cell--row-span-one" data-exp-tag="grid_cell"><p>A wide cell.</p></div>
<p>A cell.</p><p>A cell.</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-medium exp-tag-grid--gap-medium" data-exp-tag="grid">
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-two exp-tag-grid-cell--row-span-one" data-exp-tag="grid_cell"><p>A wide cell.</p></div>
<p>A cell.</p><p>A cell.</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "grid",
    "tag": "grid",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "min_width",
        "type": "select",
        "value": "medium"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "A wide cell. A cell. A cell.",
    "children": [
      {
        "name": "grid_cell",
        "tag": "grid_cell",
        "library": true,
        "inline": false,
        "attributes": [
          {
            "name": "span",
            "type": "select",
            "value": "two"
          },
          {
            "name": "row_span",
            "type": "select",
            "value": "one"
          }
        ],
        "errors": [],
        "text": "A wide cell.",
        "children": []
      }
    ]
  }
]
```
