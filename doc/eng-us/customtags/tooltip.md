# Tooltip (`tooltip`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A word or phrase with a short explanation that opens when the reader activates it. A native popover on a button: it opens with Enter or a click and closes with Escape.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[tooltip]
Label=Tooltip
Description=A word or phrase with a short explanation that opens when the reader activates it.
Family=layout
Since=6.0.15
Icon=chat-square-dots
CustomAttributes[]
CustomAttributes[]=tip
AttributeType[tip]=text
AttributeRequired[tip]=true
AttributeDefault[tip]=Explanation
AttributeMax[tip]=300
AttributeLabel[tip]=Explanation
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=tip
Outputs[]
Outputs[]=email
Outputs[]=print
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="tooltip" custom:tip="Explanation">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="tooltip" tip="Explanation">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="tooltip" tip="xxxxxxxxxxxx...">x</custom>  <!-- 310 characters -->
```

gives

> Custom tag 'tooltip' at /section/paragraph[1]/custom[1]: The attribute 'tip' must be at most 300 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Tooltip**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `tip` | text | text field (Explanation, at most 300 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/tooltip-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-tooltip" data-exp-tag="tooltip"><button type="button" class="exp-tag-tooltip__trigger" popovertarget="exp-tag-tooltip-1">Text</button><span class="exp-tag-tooltip__tip" id="exp-tag-tooltip-1" popover>Explanation</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
Text (Explanation)
 B</p>
```

**Print and PDF**

```html
<p>A 
Text (Explanation)
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "tooltip",
    "tag": "tooltip",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "tip",
        "type": "text",
        "value": "Explanation"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
