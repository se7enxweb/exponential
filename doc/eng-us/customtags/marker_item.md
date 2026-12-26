# Marker list item (`marker_item`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. One item of a marker list.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[marker_item]
Label=Marker list item
Description=One item of a marker list.
Family=layout
Since=6.0.15
Icon=list-item
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="marker_list" custom:marker="check"><paragraph><custom name="marker_item">Fast</custom></paragraph><paragraph><custom name="marker_item">Accessible</custom></paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="marker_list" marker="check"><paragraph><custom name="marker_item">Fast</custom></paragraph><paragraph><custom name="marker_item">Accessible</custom></paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="marker_item" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Marker list item**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-check exp-tag-marker-list--color-accent" data-exp-tag="marker_list">
<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Fast</li>

<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Accessible</li>
</ul>
```

**E-mail**

```html
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-check exp-tag-marker-list--color-accent" data-exp-tag="marker_list">
<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Fast</li>

<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Accessible</li>
</ul>
```

**Print and PDF**

```html
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-check exp-tag-marker-list--color-accent" data-exp-tag="marker_list">
<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Fast</li>

<li class="exp-tag exp-tag-marker-item" data-exp-tag="marker_item">Accessible</li>
</ul>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "marker_list",
    "tag": "marker_list",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "marker",
        "type": "select",
        "value": "check"
      },
      {
        "name": "color",
        "type": "color",
        "value": "accent"
      }
    ],
    "errors": [],
    "text": "Fast Accessible",
    "children": [
      {
        "name": "marker_item",
        "tag": "marker_item",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Fast",
        "children": []
      },
      {
        "name": "marker_item",
        "tag": "marker_item",
        "library": true,
        "inline": false,
        "attributes": [],
        "errors": [],
        "text": "Accessible",
        "children": []
      }
    ]
  }
]
```
