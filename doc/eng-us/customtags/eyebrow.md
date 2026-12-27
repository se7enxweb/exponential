# Eyebrow (`eyebrow`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short label above a heading that names the topic or section, also called a kicker.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[eyebrow]
Label=Eyebrow
Description=A short label above a heading that names the topic or section, also called a kicker.
Family=layout
Since=6.0.15
Icon=type
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="eyebrow">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="eyebrow">Text</custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="eyebrow" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Eyebrow**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-eyebrow" data-exp-tag="eyebrow">Text</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-eyebrow" data-exp-tag="eyebrow">Text</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-eyebrow" data-exp-tag="eyebrow">Text</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "eyebrow",
    "tag": "eyebrow",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
