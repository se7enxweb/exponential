# Numbered formula (`numbered_formula`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A formula on its own line with a number that the text can refer to. Link to `#formula-` and the number to refer to the formula.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[numbered_formula]
Label=Numbered formula
Description=A formula on its own line with a number that the text can refer to.
Family=layout
Since=6.0.15
Icon=calculator
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=text
AttributeRequired[number]=true
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.]{1,16}$
AttributeLabel[number]=Number
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="numbered_formula" custom:number="1">a² + b² = c²</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="numbered_formula" number="1">a² + b² = c²</custom>
```

An invalid value is refused; for example

```xml
<custom name="numbered_formula" number="xxxxxxxxxxxxxxxxxxxxxxxxxx">x</custom>
```

gives

> Custom tag 'numbered_formula' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Numbered formula**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `number` | text | text field (Number, at most 16 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/numbered_formula-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-1"><span class="exp-tag-numbered-formula__body">a² + b² = c²</span> <span class="exp-tag-numbered-formula__number">(1)</span></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-1"><span class="exp-tag-numbered-formula__body">a² + b² = c²</span> <span class="exp-tag-numbered-formula__number">(1)</span></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-numbered-formula" data-exp-tag="numbered_formula" id="formula-1"><span class="exp-tag-numbered-formula__body">a² + b² = c²</span> <span class="exp-tag-numbered-formula__number">(1)</span></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "numbered_formula",
    "tag": "numbered_formula",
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
    "text": "a² + b² = c²",
    "children": []
  }
]
```
