# Label and value (`key_value`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short pair of a label and its value inside the text, such as "Status: open".

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[key_value]
Label=Label and value
Description=A short pair of a label and its value inside the text, such as "Status: open".
Family=layout
Since=6.0.15
Icon=key-value
CustomAttributes[]
CustomAttributes[]=label
AttributeType[label]=text
AttributeRequired[label]=true
AttributeDefault[label]=Label
AttributeMax[label]=60
AttributeLabel[label]=Label
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=label
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="key_value" custom:label="Label">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="key_value" label="Label">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="key_value" label="xxxxxxxxxxxx...">x</custom>  <!-- 70 characters -->
```

gives

> Custom tag 'key_value' at /section/paragraph[1]/custom[1]: The attribute 'label' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Label and value**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `label` | text | text field (Label, at most 60 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/key_value-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">Label:</span> Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">Label:</span> Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">Label:</span> Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "key_value",
    "tag": "key_value",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "label",
        "type": "text",
        "value": "Label"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
