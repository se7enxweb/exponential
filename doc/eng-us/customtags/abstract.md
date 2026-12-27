# Abstract (`abstract`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The abstract of a paper or report. Uses the DPUB-ARIA role `doc-abstract`.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[abstract]
Label=Abstract
Description=The abstract of a paper or report.
Family=layout
Since=6.0.15
Icon=file-earmark-text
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
<paragraph><custom name="abstract" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="abstract" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="abstract" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 130 characters -->
```

gives

> Custom tag 'abstract' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 120 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Abstract**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |

- `title`: Default: "Abstract".

The dialog shows these fields in this order; its screenshot (`images/abstract-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-abstract" data-exp-tag="abstract" role="doc-abstract" aria-labelledby="exp-tag-abstract-1"><h2 class="exp-tag-abstract__title" id="exp-tag-abstract-1">Title</h2><div class="exp-tag-abstract__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-abstract" data-exp-tag="abstract" role="doc-abstract" aria-labelledby="exp-tag-abstract-1"><h2 class="exp-tag-abstract__title" id="exp-tag-abstract-1">Title</h2><div class="exp-tag-abstract__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-abstract" data-exp-tag="abstract" role="doc-abstract" aria-labelledby="exp-tag-abstract-1"><h2 class="exp-tag-abstract__title" id="exp-tag-abstract-1">Title</h2><div class="exp-tag-abstract__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "abstract",
    "tag": "abstract",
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
