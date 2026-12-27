# Print button (`print_link`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A button that opens the print dialog of the browser for the page. The module `customtags/print_link.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[print_link]
Label=Print button
Description=A button that opens the print dialog of the browser for the page.
Family=layout
Since=6.0.15
Icon=printer
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=60
AttributeLabel[label]=Button text
Contains=none
Interactive=true
JavaScript[]
JavaScript[]=customtags/print_link.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="print_link"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="print_link"></custom>
```

An invalid value is refused; for example

```xml
<custom name="print_link" label="xxxxxxxxxxxx..."></custom>  <!-- 70 characters -->
```

gives

> Custom tag 'print_link' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Print button**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Button text, at most 60 characters) | no |

- `label`: Default: "Print this page".

The dialog shows these fields in this order; its screenshot (`images/print_link-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-print-link" data-exp-tag="print_link"><button type="button" class="exp-tag-print-link__button" hidden>Print this page</button></p>
```

**E-mail**

```html
(empty)
```

**Print and PDF**

```html
(empty)
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "print_link",
    "tag": "print_link",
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
    "text": "",
    "children": []
  }
]
```
