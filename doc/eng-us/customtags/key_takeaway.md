# Key takeaway (`key_takeaway`)

A block custom tag of the family layout, in the default set since 6.0.15. The one point the reader should remember, set apart from the text.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[key_takeaway]
Label=Key takeaway
Description=The one point the reader should remember, set apart from the text.
Family=layout
Since=6.0.15
Icon=key
InDefaultSet=true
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
<paragraph><custom name="key_takeaway" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="key_takeaway" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="key_takeaway" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'key_takeaway' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Key takeaway**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Key takeaway".

The dialog shows these fields in this order; its screenshot (`images/key_takeaway-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-key-takeaway" data-exp-tag="key_takeaway" role="note" aria-labelledby="exp-tag-key_takeaway-1"><p class="exp-tag-key-takeaway__title" id="exp-tag-key_takeaway-1">Title</p><div class="exp-tag-key-takeaway__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-key-takeaway" data-exp-tag="key_takeaway" role="note" aria-labelledby="exp-tag-key_takeaway-1"><p class="exp-tag-key-takeaway__title" id="exp-tag-key_takeaway-1">Title</p><div class="exp-tag-key-takeaway__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-key-takeaway" data-exp-tag="key_takeaway" role="note" aria-labelledby="exp-tag-key_takeaway-1"><p class="exp-tag-key-takeaway__title" id="exp-tag-key_takeaway-1">Title</p><div class="exp-tag-key-takeaway__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "key_takeaway",
    "tag": "key_takeaway",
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
