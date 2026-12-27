# End text flow (`clear_float`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Ends the flow of text around a floated box, so the next block starts below it. Old ids it renders: `Umfliessen_beenden`.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[clear_float]
Label=End text flow
Description=Ends the flow of text around a floated box, so the next block starts below it.
Family=layout
Since=6.0.15
Icon=distribute-vertical
Aliases[]
Aliases[]=Umfliessen_beenden
CustomAttributes[]
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="clear_float"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="clear_float"></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="clear_float" colour="red"></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **End text flow**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-clear-float" data-exp-tag="clear_float" aria-hidden="true"></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-clear-float" data-exp-tag="clear_float" aria-hidden="true"></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-clear-float" data-exp-tag="clear_float" aria-hidden="true"></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "clear_float",
    "tag": "clear_float",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
