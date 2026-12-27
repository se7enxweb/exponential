# Margin number (`margin_number`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A paragraph number in the margin, as in commentaries and legal texts, that others can cite.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[margin_number]
Label=Margin number
Description=A paragraph number in the margin, as in commentaries and legal texts, that others can cite.
Family=layout
Since=6.0.15
Icon=layout-sidebar
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=text
AttributeRequired[number]=true
AttributeDefault[number]=1
AttributeMax[number]=8
AttributeValidation[number]=^[0-9]{1,6}[a-z]?$
AttributeLabel[number]=Number
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="margin_number" custom:number="1"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="margin_number" number="1"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="margin_number" number="xxxxxxxxxxxxxxxxxx">x</custom>
```

gives

> Custom tag 'margin_number' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 8 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Margin number**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `number` | text | text field (Number, at most 8 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/margin_number-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-margin-number" data-exp-tag="margin_number" id="rn-1"><span class="exp-tag-sr">Margin number </span>1</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-margin-number" data-exp-tag="margin_number" id="rn-1"><span class="exp-tag-sr">Margin number </span>1</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-margin-number" data-exp-tag="margin_number" id="rn-1"><span class="exp-tag-sr">Margin number </span>1</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "margin_number",
    "tag": "margin_number",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
