# Postscript (`postscript`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A postscript after the end of a letter or message.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[postscript]
Label=Postscript
Description=A postscript after the end of a letter or message.
Family=layout
Since=6.0.15
Icon=postscript
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeMax[label]=16
AttributeLabel[label]=Label
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="postscript"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="postscript"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="postscript" label="xxxxxxxxxxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'postscript' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 16 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Postscript**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Label, at most 16 characters) | no |

- `label`: Default: "P.S."

The dialog shows these fields in this order; its screenshot (`images/postscript-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">P.S.</span> <div class="exp-tag-postscript__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">P.S.</span> <div class="exp-tag-postscript__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">P.S.</span> <div class="exp-tag-postscript__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "postscript",
    "tag": "postscript",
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
