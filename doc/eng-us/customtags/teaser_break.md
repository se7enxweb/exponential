# Teaser break (`teaser_break`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Marks where the teaser of the text ends in lists and overviews.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[teaser_break]
Label=Teaser break
Description=Marks where the teaser of the text ends in lists and overviews.
Family=layout
Since=6.0.15
Icon=three-dots
CustomAttributes[]
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="teaser_break"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="teaser_break"></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="teaser_break" colour="red"></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Teaser break**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<span class="exp-tag exp-tag-teaser-break" data-exp-tag="teaser_break" hidden></span>
```

**E-mail**

```html
<span class="exp-tag exp-tag-teaser-break" data-exp-tag="teaser_break" hidden></span>
```

**Print and PDF**

```html
<span class="exp-tag exp-tag-teaser-break" data-exp-tag="teaser_break" hidden></span>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "teaser_break",
    "tag": "teaser_break",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
