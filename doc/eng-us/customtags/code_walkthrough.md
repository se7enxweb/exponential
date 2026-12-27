# Code walkthrough (`code_walkthrough`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Code next to its explanation, so the reader can follow both at once. Put a code block first and the explanation after it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[code_walkthrough]
Label=Code walkthrough
Description=Code next to its explanation, so the reader can follow both at once.
Family=layout
Since=6.0.15
Icon=code-square
CustomAttributes[]
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="code_walkthrough"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="code_walkthrough"><paragraph>Text</paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="code_walkthrough" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Code walkthrough**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-code-walkthrough" data-exp-tag="code_walkthrough"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-code-walkthrough" data-exp-tag="code_walkthrough"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-code-walkthrough" data-exp-tag="code_walkthrough"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "code_walkthrough",
    "tag": "code_walkthrough",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
