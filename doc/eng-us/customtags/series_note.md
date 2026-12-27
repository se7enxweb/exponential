# Series note (`series_note`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Says that the text is part of a series, which part it is and links to the series.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[series_note]
Label=Series note
Description=Says that the text is part of a series, which part it is and links to the series.
Family=layout
Since=6.0.15
Icon=collection
CustomAttributes[]
CustomAttributes[]=series
CustomAttributes[]=part
CustomAttributes[]=total
CustomAttributes[]=url
AttributeType[series]=text
AttributeRequired[series]=true
AttributeDefault[series]=Series
AttributeMax[series]=160
AttributeLabel[series]=Series name
AttributeType[part]=number
AttributeRequired[part]=true
AttributeDefault[part]=1
AttributeMin[part]=1
AttributeMax[part]=999
AttributeLabel[part]=Part
AttributeType[total]=number
AttributeMin[total]=1
AttributeMax[total]=999
AttributeLabel[total]=Number of parts
AttributeType[url]=text
AttributeLabel[url]=Address
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=series
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="series_note" custom:series="Series" custom:part="1"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="series_note" series="Series" part="1"></custom>
```

An invalid value is refused; for example

```xml
<custom name="series_note" part="ten"></custom>
```

gives

> Custom tag 'series_note' at /section/paragraph[1]/custom[1]: The attribute 'part' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Series note**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `series` | text | text field (Series name, at most 160 characters) | yes |
| `part` | number | number field (Part, 1-999) | yes |
| `total` | number | number field (Number of parts, 1-999) | no |
| `url` | text | text field (Address) | no |

The dialog shows these fields in this order; its screenshot (`images/series_note-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-series-note" data-exp-tag="series_note">Part 1 of the series <strong>Series</strong></p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-series-note" data-exp-tag="series_note">Part 1 of the series <strong>Series</strong></p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-series-note" data-exp-tag="series_note">Part 1 of the series <strong>Series</strong></p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "series_note",
    "tag": "series_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "series",
        "type": "text",
        "value": "Series"
      },
      {
        "name": "part",
        "type": "number",
        "value": "1"
      },
      {
        "name": "total",
        "type": "number",
        "value": null
      },
      {
        "name": "url",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
