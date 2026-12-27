# Paragraph indents (`paragraph_indent`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Book-style first-line indents or hanging indents for the paragraphs of a passage.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[paragraph_indent]
Label=Paragraph indents
Description=Book-style first-line indents or hanging indents for the paragraphs of a passage.
Family=layout
Since=6.0.15
Icon=text-indent-left
CustomAttributes[]
CustomAttributes[]=style
AttributeType[style]=select
AttributeDefault[style]=first_line
AttributeOptions[style]=first_line;hanging
AttributeLabel[style]=Indent
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="paragraph_indent" custom:style="first_line"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="paragraph_indent" style="first_line"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="paragraph_indent" style="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'paragraph_indent' at /section/paragraph[1]/custom[1]: The attribute 'style' must be one of: first_line, hanging.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Paragraph indents**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `style` | select | drop-down list: first_line, hanging (default first_line) | no |

The dialog shows these fields in this order; its screenshot (`images/paragraph_indent-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-paragraph-indent exp-tag-paragraph-indent--style-first_line" data-exp-tag="paragraph_indent"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-paragraph-indent exp-tag-paragraph-indent--style-first_line" data-exp-tag="paragraph_indent"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-paragraph-indent exp-tag-paragraph-indent--style-first_line" data-exp-tag="paragraph_indent"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "paragraph_indent",
    "tag": "paragraph_indent",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "style",
        "type": "select",
        "value": "first_line"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
