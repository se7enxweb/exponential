# Reading progress (`reading_progress`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A thin bar at the top of the window that shows how far the reader has scrolled through the text. Decoration only (`aria-hidden`); the scroll bar of the browser stays the accessible indicator. The module `customtags/reading_progress.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[reading_progress]
Label=Reading progress
Description=A thin bar at the top of the window that shows how far the reader has scrolled through the text.
Family=layout
Since=6.0.15
Icon=bar-chart-steps
CustomAttributes[]
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/reading_progress.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="reading_progress"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="reading_progress"></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="reading_progress" colour="red"></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Reading progress**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-reading-progress" data-exp-tag="reading_progress" hidden aria-hidden="true"><span class="exp-tag-reading-progress__bar"></span></div>
```

**E-mail**

```html
(empty)
```

**Print and PDF**

```html
(empty)
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "reading_progress",
    "tag": "reading_progress",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
