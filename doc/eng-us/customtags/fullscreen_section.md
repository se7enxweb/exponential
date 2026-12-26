# Full screen view (`fullscreen_section`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A passage with a button that shows it full screen, for wide code, tables or diagrams. The module `customtags/fullscreen_section.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[fullscreen_section]
Label=Full screen view
Description=A passage with a button that shows it full screen, for wide code, tables or diagrams.
Family=layout
Since=6.0.15
Icon=fullscreen
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Button text
Contains=block
JavaScript[]
JavaScript[]=customtags/fullscreen_section.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="fullscreen_section"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="fullscreen_section"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="fullscreen_section" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 70 characters -->
```

gives

> Custom tag 'fullscreen_section' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Full screen view**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Button text, at most 60 characters) | no |

- `label`: Default: "Full screen".

The dialog shows these fields in this order; its screenshot (`images/fullscreen_section-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-fullscreen-section" data-exp-tag="fullscreen_section"><button type="button" class="exp-tag-fullscreen-section__button" hidden>Full screen</button><div class="exp-tag-fullscreen-section__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-fullscreen-section" data-exp-tag="fullscreen_section"><button type="button" class="exp-tag-fullscreen-section__button" hidden>Full screen</button><div class="exp-tag-fullscreen-section__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-fullscreen-section" data-exp-tag="fullscreen_section"><button type="button" class="exp-tag-fullscreen-section__button" hidden>Full screen</button><div class="exp-tag-fullscreen-section__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "fullscreen_section",
    "tag": "fullscreen_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
