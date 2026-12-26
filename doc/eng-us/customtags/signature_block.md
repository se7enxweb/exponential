# Signature (`signature_block`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The closing of a letter or statement with name, role, place and date.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[signature_block]
Label=Signature
Description=The closing of a letter or statement with name, role, place and date.
Family=layout
Since=6.0.15
Icon=signature
CustomAttributes[]
CustomAttributes[]=name
CustomAttributes[]=role
CustomAttributes[]=place
CustomAttributes[]=date
AttributeType[name]=text
AttributeRequired[name]=true
AttributeMax[name]=120
AttributeLabel[name]=Name
AttributeType[role]=text
AttributeMax[role]=120
AttributeLabel[role]=Position
AttributeType[place]=text
AttributeMax[place]=80
AttributeLabel[place]=Place
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=name
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="signature_block" custom:name="Name"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="signature_block" name="Name"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="signature_block" date="tomorrow"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'signature_block' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Signature**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `name` | text | text field (Name, at most 120 characters) | yes |
| `role` | text | text field (Position, at most 120 characters) | no |
| `place` | text | text field (Place, at most 80 characters) | no |
| `date` | date | text field (Date) | no |

The dialog shows these fields in this order; its screenshot (`images/signature_block-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-signature-block" data-exp-tag="signature_block"><div class="exp-tag-signature-block__body"><p>Text</p></div><p class="exp-tag-signature-block__name">Name</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-signature-block" data-exp-tag="signature_block"><div class="exp-tag-signature-block__body"><p>Text</p></div><p class="exp-tag-signature-block__name">Name</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-signature-block" data-exp-tag="signature_block"><div class="exp-tag-signature-block__body"><p>Text</p></div><p class="exp-tag-signature-block__name">Name</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "signature_block",
    "tag": "signature_block",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "name",
        "type": "text",
        "value": "Name"
      },
      {
        "name": "role",
        "type": "text",
        "value": null
      },
      {
        "name": "place",
        "type": "text",
        "value": null
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
