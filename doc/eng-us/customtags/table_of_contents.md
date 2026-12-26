# Table of contents (`table_of_contents`)

A block custom tag of the family layout, in the default set since 6.0.15. A list of the headings of the text, built in the browser, with links to each. Without JavaScript the tag shows its own content, so you can write a manual list inside as a fallback. A `nav` landmark named "Contents"; the list is an ordered list of links. The module `customtags/table_of_contents.js` only enhances it; it reads well without it.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[table_of_contents]
Label=Table of contents
Description=A list of the headings of the text, built in the browser, with links to each.
Family=layout
Since=6.0.15
Icon=toc
InDefaultSet=true
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=depth
AttributeType[title]=text
AttributeMax[title]=80
AttributeLabel[title]=Title
AttributeType[depth]=select
AttributeDefault[depth]=three
AttributeOptions[depth]=two;three;four
AttributeLabel[depth]=Deepest heading level
Contains=block
Interactive=true
JavaScript[]
JavaScript[]=customtags/table_of_contents.js
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="table_of_contents" custom:title="Title" custom:depth="three"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="table_of_contents" title="Title" depth="three"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="table_of_contents" depth="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'table_of_contents' at /section/paragraph[1]/custom[1]: The attribute 'depth' must be one of: two, three, four.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Table of contents**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 80 characters) | no |
| `depth` | select | drop-down list: two, three, four (default three) | no |

- `title`: Default: "Contents".

The dialog shows these fields in this order; its screenshot (`images/table_of_contents-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<nav class="exp-tag exp-tag-table-of-contents exp-tag-table-of-contents--depth-three" data-exp-tag="table_of_contents" aria-labelledby="exp-tag-table_of_contents-1"><p class="exp-tag-table-of-contents__title" id="exp-tag-table_of_contents-1">Title</p><div class="exp-tag-table-of-contents__body"><p>Text</p></div></nav>
```

**E-mail**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="table_of_contents"><p class="exp-tag-fallback__title"><strong>Title</strong></p><p>Text</p>
</div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-fallback" data-exp-tag="table_of_contents"><p class="exp-tag-fallback__title"><strong>Title</strong></p><p>Text</p>
</div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "table_of_contents",
    "tag": "table_of_contents",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "depth",
        "type": "select",
        "value": "three"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
