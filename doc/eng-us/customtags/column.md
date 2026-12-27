# Column (`column`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One column of a columns layout.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[column]
Label=Column
Description=One column of a columns layout.
Family=layout
Since=6.0.15
Icon=layout-split
CustomAttributes[]
CustomAttributes[]=alignment
AttributeType[alignment]=select
AttributeDefault[alignment]=stretch
AttributeOptions[alignment]=start;center;end;stretch
AttributeLabel[alignment]=Vertical alignment
Contains=block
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

An attribute the tag does not have is refused; for example

```xml
<custom name="column" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Column**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `alignment` | select | drop-down list: start, center, end, stretch (default stretch) | no |

The dialog shows these fields in this order; its screenshot (`images/column-dialog.png`) is added once a site runs 6.0.15.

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
