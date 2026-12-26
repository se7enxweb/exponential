# Numbered example (`numbered_example`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. An example sentence numbered (1), (2) ... so the text can refer to it, as in linguistics.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[numbered_example]
Label=Numbered example
Description=An example sentence numbered (1), (2) ... so the text can refer to it, as in linguistics.
Family=layout
Since=6.0.15
Icon=example-number
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=text
AttributeRequired[number]=true
AttributeDefault[number]=1
AttributeMax[number]=8
AttributeValidation[number]=^[0-9]{1,4}[a-z]?$
AttributeLabel[number]=Number
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="numbered_example" custom:number="1"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="numbered_example" number="1"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="numbered_example" number="xxxxxxxxxxxxxxxxxx"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'numbered_example' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 8 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Numbered example**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `number` | text | text field (Number, at most 8 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/numbered_example-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-1"><span class="exp-tag-numbered-example__number">(1)</span><div class="exp-tag-numbered-example__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-1"><span class="exp-tag-numbered-example__number">(1)</span><div class="exp-tag-numbered-example__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-1"><span class="exp-tag-numbered-example__number">(1)</span><div class="exp-tag-numbered-example__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "numbered_example",
    "tag": "numbered_example",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
