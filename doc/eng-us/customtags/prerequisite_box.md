# Before you begin (`prerequisite_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. What the reader needs before starting a guide: knowledge, tools or access.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[prerequisite_box]
Label=Before you begin
Description=What the reader needs before starting a guide: knowledge, tools or access.
Family=layout
Since=6.0.15
Icon=list-check
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="prerequisite_box" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="prerequisite_box" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="prerequisite_box" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'prerequisite_box' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Before you begin**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Before you begin".

The dialog shows these fields in this order; its screenshot (`images/prerequisite_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-prerequisite-box" data-exp-tag="prerequisite_box" role="note" aria-labelledby="exp-tag-prerequisite_box-1"><p class="exp-tag-prerequisite-box__title" id="exp-tag-prerequisite_box-1">Title</p><div class="exp-tag-prerequisite-box__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-prerequisite-box" data-exp-tag="prerequisite_box" role="note" aria-labelledby="exp-tag-prerequisite_box-1"><p class="exp-tag-prerequisite-box__title" id="exp-tag-prerequisite_box-1">Title</p><div class="exp-tag-prerequisite-box__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-prerequisite-box" data-exp-tag="prerequisite_box" role="note" aria-labelledby="exp-tag-prerequisite_box-1"><p class="exp-tag-prerequisite-box__title" id="exp-tag-prerequisite_box-1">Title</p><div class="exp-tag-prerequisite-box__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "prerequisite_box",
    "tag": "prerequisite_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
