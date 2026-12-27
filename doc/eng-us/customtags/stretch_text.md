# Expandable detail (`stretch_text`)

An inline custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A short phrase that expands into a longer explanation in place when the reader asks for it. The module `customtags/stretch_text.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[stretch_text]
Label=Expandable detail
Description=A short phrase that expands into a longer explanation in place when the reader asks for it.
Family=layout
Since=6.0.15
Icon=arrows-expand
CustomAttributes[]
CustomAttributes[]=summary
AttributeType[summary]=text
AttributeRequired[summary]=true
AttributeDefault[summary]=More
AttributeMax[summary]=160
AttributeLabel[summary]=Short form
Contains=inline
JavaScript[]
JavaScript[]=customtags/stretch_text.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
Outputs[]
Outputs[]=email
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph>A <custom name="stretch_text" custom:summary="More">Text</custom> B</paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<paragraph>A <custom name="stretch_text" summary="More">Text</custom> B</paragraph>
```

An invalid value is refused; for example

```xml
<custom name="stretch_text" summary="xxxxxxxxxxxx...">x</custom>  <!-- 170 characters -->
```

gives

> Custom tag 'stretch_text' at /section/paragraph[1]/custom[1]: The attribute 'summary' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes; select the text it wraps first.
2. Choose the custom tag button of the toolbar, then **Expandable detail**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `summary` | text | text field (Short form, at most 160 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/stretch_text-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p>A 
<span class="exp-tag exp-tag-stretch-text" data-exp-tag="stretch_text"><span class="exp-tag-stretch-text__summary">More</span> <span class="exp-tag-stretch-text__detail">(Text)</span></span>
 B</p>
```

**E-mail**

```html
<p>A 
More (Text)
 B</p>
```

**Print and PDF**

```html
<p>A 
<span class="exp-tag exp-tag-stretch-text" data-exp-tag="stretch_text"><span class="exp-tag-stretch-text__summary">More</span> <span class="exp-tag-stretch-text__detail">(Text)</span></span>
 B</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "stretch_text",
    "tag": "stretch_text",
    "library": true,
    "inline": true,
    "attributes": [
      {
        "name": "summary",
        "type": "text",
        "value": "More"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
