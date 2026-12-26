# Columns (`columns`)

A block custom tag of the family layout, in the default set since 6.0.15. Content side by side in two to six columns that stack on small screens. Put one `column` tag inside for each column. Below 40rem the columns stack in their order, so the reading order stays the same. The reading order is the source order at every width. It holds the tags [`column`](column.md).

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[columns]
Label=Columns
Description=Content side by side in two to six columns that stack on small screens.
Family=layout
Since=6.0.15
Icon=columns
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=count
CustomAttributes[]=ratio
CustomAttributes[]=gap
AttributeType[count]=select
AttributeDefault[count]=two
AttributeOptions[count]=two;three;four;five;six
AttributeLabel[count]=Number of columns
AttributeType[ratio]=select
AttributeDefault[ratio]=equal
AttributeOptions[ratio]=equal;wide_start;wide_end
AttributeLabel[ratio]=Column widths
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=none;small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
AllowedChildren[]
AllowedChildren[]=column
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="columns" custom:count="two"><paragraph><custom name="column"><paragraph>First column.</paragraph></custom></paragraph><paragraph><custom name="column"><paragraph>Second column.</paragraph></custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="columns" count="two"><paragraph><custom name="column"><paragraph>First column.</paragraph></custom></paragraph><paragraph><custom name="column"><paragraph>Second column.</paragraph></custom></paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="columns" count="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'columns' at /section/paragraph[1]/custom[1]: The attribute 'count' must be one of: two, three, four, five, six.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Columns**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `count` | select | drop-down list: two, three, four, five, six (default two) | no |
| `ratio` | select | drop-down list: equal, wide_start, wide_end (default equal) | no |
| `gap` | select | drop-down list: none, small, medium, large (default medium) | no |

- `ratio`: wide_start and wide_end make the first or the last column twice as wide (two columns only).
- `gap`: Space between the parts.

The dialog shows these fields in this order; its screenshot (`images/columns-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-columns exp-tag-columns--count-two exp-tag-columns--ratio-equal exp-tag-columns--gap-medium" data-exp-tag="columns">
<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>First column.</p></div>

<div class="exp-tag exp-tag-column exp-tag-column--align-" data-exp-tag="column"><p>Second column.</p></div>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "columns",
    "tag": "columns",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "count",
        "type": "select",
        "value": "two"
      },
      {
        "name": "ratio",
        "type": "select",
        "value": "equal"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "First column. Second column.",
    "children": [
      {
        "name": "column",
        "tag": "column",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "First column.",
        "children": []
      },
      {
        "name": "column",
        "tag": "column",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Second column.",
        "children": []
      }
    ]
  }
]
```
