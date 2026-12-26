# Number marker (`number_marker`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A circled number that points to a matching place in a picture, a code example or a legend.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[number_marker]
Label=Number marker
Description=A circled number that points to a matching place in a picture, a code example or a legend.
Family=layout
Since=6.0.15
Icon=number
CustomAttributes[]
CustomAttributes[]=number
AttributeType[number]=number
AttributeRequired[number]=true
AttributeDefault[number]=1
AttributeMin[number]=1
AttributeMax[number]=99
AttributeLabel[number]=Number
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="number_marker" custom:number="1"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="number_marker" number="1"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="number_marker" number="ten">x</custom>
```

gives

> Custom tag 'number_marker' at /section/paragraph[1]/custom[1]: The attribute 'number' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Number marker**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `number` | number | number field (Number, 1-99) | yes |

The dialog shows these fields in this order; its screenshot (`images/number_marker-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-number-marker" data-exp-tag="number_marker">1</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-number-marker" data-exp-tag="number_marker">1</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-number-marker" data-exp-tag="number_marker">1</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "number_marker",
    "tag": "number_marker",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "number",
        "type": "number",
        "value": "1"
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
