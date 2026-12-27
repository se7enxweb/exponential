# Subtitle (`subheading`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The subtitle that belongs to the title of a text or section.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[subheading]
Label=Subtitle
Description=The subtitle that belongs to the title of a text or section.
Family=layout
Since=6.0.15
Icon=type-h2
CustomAttributes[]
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="subheading">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="subheading">Text</custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="subheading" colour="red">x</custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Subtitle**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-subheading" data-exp-tag="subheading" role="doc-subtitle">Text</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-subheading" data-exp-tag="subheading" role="doc-subtitle">Text</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-subheading" data-exp-tag="subheading" role="doc-subtitle">Text</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "subheading",
    "tag": "subheading",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
