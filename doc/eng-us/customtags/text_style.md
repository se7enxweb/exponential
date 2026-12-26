# Text style (`text_style`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A typographic style for a phrase: small capitals, upper case, lower case, fixed width, serif or tabular figures.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[text_style]
Label=Text style
Description=A typographic style for a phrase: small capitals, upper case, lower case, fixed width, serif or tabular figures.
Family=layout
Since=6.0.15
Icon=typography
CustomAttributes[]
CustomAttributes[]=style
AttributeType[style]=select
AttributeDefault[style]=small_caps
AttributeOptions[style]=small_caps;uppercase;lowercase;monospace;serif;sans_serif;tabular_numbers
AttributeLabel[style]=Style
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="text_style" custom:style="small_caps">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="text_style" style="small_caps">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="text_style" style="purple">x</custom>
```

gives

> Custom tag 'text_style' at /section/paragraph[1]/custom[1]: The attribute 'style' must be one of: small_caps, uppercase, lowercase, monospace, serif, sans_serif, tabular_numbers.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Text style**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `style` | select | drop-down list: small_caps, uppercase, lowercase, monospace, serif, sans_serif, tabular_numbers (default small_caps) | no |

The dialog shows these fields in this order; its screenshot (`images/text_style-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-text-style exp-tag-text-style--style-small_caps" data-exp-tag="text_style">Text</span>
 B</p>
```

**E-mail**

```html
<p>A 
<span class="exp-tag exp-tag-text-style exp-tag-text-style--style-small_caps" data-exp-tag="text_style">Text</span>
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-text-style exp-tag-text-style--style-small_caps" data-exp-tag="text_style">Text</span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "text_style",
    "tag": "text_style",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "style",
        "type": "select",
        "value": "small_caps"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
