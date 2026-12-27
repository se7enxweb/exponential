# Cross-reference (`cross_reference`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A link to a numbered item elsewhere in the text, such as "see Figure 3".

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[cross_reference]
Label=Cross-reference
Description=A link to a numbered item elsewhere in the text, such as "see Figure 3".
Family=layout
Since=6.0.15
Icon=link-45deg
CustomAttributes[]
CustomAttributes[]=target
AttributeType[target]=text
AttributeRequired[target]=true
AttributeDefault[target]=section
AttributeMax[target]=64
AttributeValidation[target]=^[A-Za-z][A-Za-z0-9_-]{0,63}$
AttributeLabel[target]=Target anchor
Contains=text
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="cross_reference" custom:target="section">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="cross_reference" target="section">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="cross_reference" target="xxxxxxxxxxxx...">x</custom>  <!-- 74 characters -->
```

gives

> Custom tag 'cross_reference' at /section/paragraph[1]/custom[1]: The attribute 'target' must be at most 64 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Cross-reference**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `target` | text | text field (Target anchor, at most 64 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/cross_reference-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#section">Text</a>
 B</p>
```

**E-mail**

```html
<p>A 
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#section">Text</a>
 B</p>
```

**Print and PDF**

```html
<p>A 
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#section">Text</a>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "cross_reference",
    "tag": "cross_reference",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "target",
        "type": "text",
        "value": "section"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
