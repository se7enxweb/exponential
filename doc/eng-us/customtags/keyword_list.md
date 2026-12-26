# Keywords (`keyword_list`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The keywords of a paper or article, shown as a short labelled line.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[keyword_list]
Label=Keywords
Description=The keywords of a paper or article, shown as a short labelled line.
Family=layout
Since=6.0.15
Icon=keywords
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=60
AttributeLabel[title]=Title
Contains=inline
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="keyword_list" custom:title="Title">Text</custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="keyword_list" title="Title">Text</custom>
```

An invalid value is refused; for example

```xml
<custom name="keyword_list" title="xxxxxxxxxxxx...">x</custom>  <!-- 70 characters -->
```

gives

> Custom tag 'keyword_list' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 60 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Keywords**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 60 characters) | no |

- `title`: Default: "Keywords".

The dialog shows these fields in this order; its screenshot (`images/keyword_list-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">Title:</strong> Text</p>
```

**E-mail**

```html
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">Title:</strong> Text</p>
```

**Print and PDF**

```html
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">Title:</strong> Text</p>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "keyword_list",
    "tag": "keyword_list",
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
