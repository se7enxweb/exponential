# Cluster (`cluster`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Small items in a row that wrap onto the next line when space runs out.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[cluster]
Label=Cluster
Description=Small items in a row that wrap onto the next line when space runs out.
Family=layout
Since=6.0.15
Icon=cluster
CustomAttributes[]
CustomAttributes[]=justify
CustomAttributes[]=gap
AttributeType[justify]=select
AttributeDefault[justify]=start
AttributeOptions[justify]=start;center;end;between
AttributeLabel[justify]=Distribution
AttributeType[gap]=select
AttributeDefault[gap]=medium
AttributeOptions[gap]=none;small;medium;large
AttributeLabel[gap]=Spacing
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="cluster" custom:justify="start" custom:gap="medium"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="cluster" justify="start" gap="medium"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="cluster" justify="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'cluster' at /section/paragraph[1]/custom[1]: The attribute 'justify' must be one of: start, center, end, between.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Cluster**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `justify` | select | drop-down list: start, center, end, between (default start) | no |
| `gap` | select | drop-down list: none, small, medium, large (default medium) | no |

- `gap`: Space between the parts.

The dialog shows these fields in this order; its screenshot (`images/cluster-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-start exp-tag-cluster--gap-medium" data-exp-tag="cluster"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-start exp-tag-cluster--gap-medium" data-exp-tag="cluster"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-start exp-tag-cluster--gap-medium" data-exp-tag="cluster"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "cluster",
    "tag": "cluster",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "justify",
        "type": "select",
        "value": "start"
      },
      {
        "name": "gap",
        "type": "select",
        "value": "medium"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
