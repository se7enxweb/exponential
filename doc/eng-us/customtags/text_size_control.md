# Text size control (`text_size_control`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Buttons that let the reader make the text larger or smaller. Complements browser zoom, which keeps working (WCAG 1.4.4). The module `customtags/text_size_control.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_size_control]
Label=Text size control
Description=Buttons that let the reader make the text larger or smaller.
Family=layout
Since=6.0.15
Icon=text-size
CustomAttributes[]
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/text_size_control.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="text_size_control"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="text_size_control"></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="text_size_control" colour="red"></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Text size control**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-text-size-control" data-exp-tag="text_size_control" role="group" aria-label="Text size" hidden><button type="button" class="exp-tag-text-size-control__button" data-exp-step="-1">A&minus;</button><button type="button" class="exp-tag-text-size-control__button" data-exp-step="0">A</button><button type="button" class="exp-tag-text-size-control__button" data-exp-step="1">A+</button></div>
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
    "name": "text_size_control",
    "tag": "text_size_control",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
