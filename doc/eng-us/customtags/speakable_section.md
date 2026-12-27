# Speakable section (`speakable_section`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Marks the passage that voice assistants should read out, as schema.org speakable content. Point the page's `speakable` property (schema.org) at the CSS selector `.exp-tag-speakable-section`.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[speakable_section]
Label=Speakable section
Description=Marks the passage that voice assistants should read out, as schema.org speakable content.
Family=layout
Since=6.0.15
Icon=speaker
CustomAttributes[]
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="speakable_section"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="speakable_section"><paragraph>Text</paragraph></custom>
```

An attribute the tag does not have is refused; for example

```xml
<custom name="speakable_section" colour="red"><paragraph>x</paragraph></custom>
```

gives

> Attribute 'custom:colour' is not allowed in <custom> element.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Speakable section**.
3. Fill in the dialog and choose **Insert**. Double-click the tag to open the dialog again.

The tag has no attributes; the dialog inserts it at once.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-speakable-section" data-exp-tag="speakable_section"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-speakable-section" data-exp-tag="speakable_section"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-speakable-section" data-exp-tag="speakable_section"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "speakable_section",
    "tag": "speakable_section",
    "library": true,
    "inline": false,
    "attributes": [],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
