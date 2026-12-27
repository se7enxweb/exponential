# Skip link (`skip_link`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A link before a long block, such as a large table or embedded content, that lets keyboard users skip past it. Meets WCAG 2.4.1 (bypass blocks); the link appears when it gets keyboard focus.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[skip_link]
Label=Skip link
Description=A link before a long block, such as a large table or embedded content, that lets keyboard users skip past it.
Family=layout
Since=6.0.15
Icon=skip-forward
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=80
AttributeLabel[label]=Link text
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="skip_link"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="skip_link"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="skip_link" label="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'skip_link' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Skip link**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Link text, at most 80 characters) | no |

- `label`: Default: "Skip this part".

The dialog shows these fields in this order; its screenshot (`images/skip_link-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-skip-link" data-exp-tag="skip_link"><a class="exp-tag-skip-link__link" href="#exp-tag-skip_link-1-end">Skip this part</a><p>Text</p><span id="exp-tag-skip_link-1-end" class="exp-tag-skip-link__end" tabindex="-1"></span></div>
```

**E-mail**

```html
<p>Text</p>
```

**Print and PDF**

```html
<p>Text</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "skip_link",
    "tag": "skip_link",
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
