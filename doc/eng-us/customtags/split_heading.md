# Split heading (`split_heading`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A heading in a narrow column beside its text in a wide one, a common layout for intro sections.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[split_heading]
Label=Split heading
Description=A heading in a narrow column beside its text in a wide one, a common layout for intro sections.
Family=layout
Since=6.0.15
Icon=split-heading
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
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
<paragraph><custom name="split_heading" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="split_heading" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="split_heading" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'split_heading' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Split heading**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | yes |

The dialog shows these fields in this order; its screenshot (`images/split_heading-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-split-heading" data-exp-tag="split_heading" aria-labelledby="exp-tag-split_heading-1"><h2 class="exp-tag-split-heading__title" id="exp-tag-split_heading-1">Title</h2><div class="exp-tag-split-heading__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-split-heading" data-exp-tag="split_heading" aria-labelledby="exp-tag-split_heading-1"><h2 class="exp-tag-split-heading__title" id="exp-tag-split_heading-1">Title</h2><div class="exp-tag-split-heading__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-split-heading" data-exp-tag="split_heading" aria-labelledby="exp-tag-split_heading-1"><h2 class="exp-tag-split-heading__title" id="exp-tag-split_heading-1">Title</h2><div class="exp-tag-split-heading__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "split_heading",
    "tag": "split_heading",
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
