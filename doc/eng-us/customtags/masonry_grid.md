# Masonry grid (`masonry_grid`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Blocks of different heights packed into columns without gaps, like a pinboard. The reading order goes down each column; keep related blocks in order.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[masonry_grid]
Label=Masonry grid
Description=Blocks of different heights packed into columns without gaps, like a pinboard.
Family=layout
Since=6.0.15
Icon=columns-gap
CustomAttributes[]
CustomAttributes[]=columns
AttributeType[columns]=select
AttributeDefault[columns]=three
AttributeOptions[columns]=two;three;four
AttributeLabel[columns]=Columns
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="masonry_grid" custom:columns="three"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="masonry_grid" columns="three"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="masonry_grid" columns="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'masonry_grid' at /section/paragraph[1]/custom[1]: The attribute 'columns' must be one of: two, three, four.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Masonry grid**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `columns` | select | drop-down list: two, three, four (default three) | no |

The dialog shows these fields in this order; its screenshot (`images/masonry_grid-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-three" data-exp-tag="masonry_grid"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-three" data-exp-tag="masonry_grid"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-three" data-exp-tag="masonry_grid"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "masonry_grid",
    "tag": "masonry_grid",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "columns",
        "type": "select",
        "value": "three"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
