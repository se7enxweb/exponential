# Tinted section (`tinted_section`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A section on a colored background to set it apart.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[tinted_section]
Label=Tinted section
Description=A section on a colored background to set it apart.
Family=layout
Since=6.0.15
Icon=paint-bucket
CustomAttributes[]
CustomAttributes[]=color
CustomAttributes[]=title
AttributeType[color]=color
AttributeDefault[color]=neutral
AttributeLabel[color]=Color
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="tinted_section" custom:color="neutral" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="tinted_section" color="neutral" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="tinted_section" color="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'tinted_section' at /section/paragraph[1]/custom[1]: The attribute 'color' must be a color token: accent, neutral, info, success, warning, danger.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Tinted section**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `color` | color | drop-down list (Color) | no |
| `title` | text | text field (Title, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/tinted_section-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-neutral" data-exp-tag="tinted_section"><p class="exp-tag-tinted-section__title" id="exp-tag-tinted_section-1">Title</p><div class="exp-tag-tinted-section__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-neutral" data-exp-tag="tinted_section"><p class="exp-tag-tinted-section__title" id="exp-tag-tinted_section-1">Title</p><div class="exp-tag-tinted-section__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-tinted-section exp-tag-tinted-section--color-neutral" data-exp-tag="tinted_section"><p class="exp-tag-tinted-section__title" id="exp-tag-tinted_section-1">Title</p><div class="exp-tag-tinted-section__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "tinted_section",
    "tag": "tinted_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "color",
        "type": "color",
        "value": "neutral"
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
