# Theorem (`theorem`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A theorem, lemma, corollary, proposition, definition or conjecture in a mathematical text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[theorem]
Label=Theorem
Description=A theorem, lemma, corollary, proposition, definition or conjecture in a mathematical text.
Family=layout
Since=6.0.15
Icon=infinity
CustomAttributes[]
CustomAttributes[]=kind
CustomAttributes[]=number
CustomAttributes[]=title
AttributeType[kind]=select
AttributeDefault[kind]=theorem
AttributeOptions[kind]=theorem;lemma;corollary;proposition;definition;conjecture
AttributeLabel[kind]=Kind
AttributeType[number]=text
AttributeMax[number]=16
AttributeValidation[number]=^[0-9A-Za-z.]{1,16}$
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Name
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="theorem" custom:kind="theorem" custom:title="Name"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="theorem" kind="theorem" title="Name"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="theorem" kind="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'theorem' at /section/paragraph[1]/custom[1]: The attribute 'kind' must be one of: theorem, lemma, corollary, proposition, definition, conjecture.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Theorem**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `kind` | select | drop-down list: theorem, lemma, corollary, proposition, definition, conjecture (default theorem) | no |
| `number` | text | text field (Number, at most 16 characters) | no |
| `title` | text | text field (Name, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/theorem-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-theorem exp-tag-theorem--kind-theorem" data-exp-tag="theorem"><span class="exp-tag-theorem__head">Theorem (Name).</span><div class="exp-tag-theorem__body"><p>Text</p></div></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-theorem exp-tag-theorem--kind-theorem" data-exp-tag="theorem"><span class="exp-tag-theorem__head">Theorem (Name).</span><div class="exp-tag-theorem__body"><p>Text</p></div></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-theorem exp-tag-theorem--kind-theorem" data-exp-tag="theorem"><span class="exp-tag-theorem__head">Theorem (Name).</span><div class="exp-tag-theorem__body"><p>Text</p></div></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "theorem",
    "tag": "theorem",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "kind",
        "type": "select",
        "value": "theorem"
      },
      {
        "name": "number",
        "type": "text",
        "value": null
      },
      {
        "name": "title",
        "type": "text",
        "value": "Name"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
