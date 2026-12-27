# Signature line (`signature_line`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A blank line for a handwritten signature on printouts, with a caption below.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[signature_line]
Label=Signature line
Description=A blank line for a handwritten signature on printouts, with a caption below.
Family=layout
Since=6.0.15
Icon=vector-pen
CustomAttributes[]
CustomAttributes[]=caption
AttributeType[caption]=text
AttributeMax[caption]=120
AttributeLabel[caption]=Caption
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="signature_line"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="signature_line"></custom>
```

An invalid value is refused; for example

```xml
<custom name="signature_line" caption="xxxxxxxxxxxx..."></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'signature_line' at /section/paragraph[1]/custom[1]: The attribute 'caption' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Signature line**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `caption` | text | text field (Caption, at most 120 characters) | no |

- `caption`: Default: "Place, date, signature".

The dialog shows these fields in this order; its screenshot (`images/signature_line-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-signature-line" data-exp-tag="signature_line"><span class="exp-tag-signature-line__line" aria-hidden="true"></span><p class="exp-tag-signature-line__caption">Place, date, signature</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-signature-line" data-exp-tag="signature_line"><span class="exp-tag-signature-line__line" aria-hidden="true"></span><p class="exp-tag-signature-line__caption">Place, date, signature</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-signature-line" data-exp-tag="signature_line"><span class="exp-tag-signature-line__line" aria-hidden="true"></span><p class="exp-tag-signature-line__caption">Place, date, signature</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "signature_line",
    "tag": "signature_line",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "caption",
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
