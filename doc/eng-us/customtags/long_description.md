# Long description (`long_description`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A full text description of a complex chart or diagram, for readers who cannot see it. Meets WCAG 1.1.1 for complex images; place it right after the image.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[long_description]
Label=Long description
Description=A full text description of a complex chart or diagram, for readers who cannot see it.
Family=layout
Since=6.0.15
Icon=file-earmark-text
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=What is described
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="long_description" custom:title="What is described"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="long_description" title="What is described"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="long_description" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'long_description' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Long description**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (What is described, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/long_description-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<details class="exp-tag exp-tag-long-description" data-exp-tag="long_description"><summary class="exp-tag-long-description__summary">Description: What is described</summary><div class="exp-tag-long-description__body"><p>Text</p></div></details>
```

**E-mail**

```html
<div><p><strong>Description: What is described</strong></p><p>Text</p></div>
```

**Print and PDF**

```html
<details class="exp-tag exp-tag-long-description" data-exp-tag="long_description"><summary class="exp-tag-long-description__summary">Description: What is described</summary><div class="exp-tag-long-description__body"><p>Text</p></div></details>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "long_description",
    "tag": "long_description",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "What is described"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
