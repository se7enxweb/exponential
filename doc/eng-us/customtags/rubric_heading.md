# Informal heading (`rubric_heading`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A heading-like line that structures a passage but stays out of the table of contents.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[rubric_heading]
Label=Informal heading
Description=A heading-like line that structures a passage but stays out of the table of contents.
Family=layout
Since=6.0.15
Icon=type-h3
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="rubric_heading">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="rubric_heading">Text</custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="rubric_heading" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Informal heading**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-rubric-heading" data-exp-tag="rubric_heading">Text</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-rubric-heading" data-exp-tag="rubric_heading">Text</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-rubric-heading" data-exp-tag="rubric_heading">Text</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "rubric_heading",
    "tag": "rubric_heading",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
