# Redacted text (`redacted`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A blacked-out gap that shows where text was withheld.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[redacted]
Label=Redacted text
Description=A blacked-out gap that shows where text was withheld.
Family=layout
Since=6.0.15
Icon=eraser
CustomAttributes[]
CustomAttributes[]=length
CustomAttributes[]=reason
AttributeType[length]=number
AttributeDefault[length]=8
AttributeMin[length]=1
AttributeMax[length]=60
AttributeLabel[length]=Length in characters
AttributeType[reason]=text
AttributeMax[reason]=120
AttributeLabel[reason]=Reason
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="redacted" custom:length="8"></custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="redacted" length="8"></custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="redacted" length="ten">x</custom>
```

gives

> Custom tag 'redacted' at /section/paragraph[1]/custom[1]: The attribute 'length' must be a number.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Redacted text**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `length` | number | number field (Length in characters, 1-60) | no |
| `reason` | text | text field (Reason, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/redacted-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;</span><span class="exp-tag-sr">redacted</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;</span><span class="exp-tag-sr">redacted</span></span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;&#9608;</span><span class="exp-tag-sr">redacted</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "redacted",
    "tag": "redacted",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "length",
        "type": "number",
        "value": "8"
      },
      {
        "name": "reason",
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
