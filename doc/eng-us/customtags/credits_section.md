# Credits (`credits_section`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Who contributed to a text or production: authors, photos, editing, translation.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[credits_section]
Label=Credits
Description=Who contributed to a text or production: authors, photos, editing, translation.
Family=layout
Since=6.0.15
Icon=credits
CustomAttributes[]
CustomAttributes[]=title
AttributeType[title]=text
AttributeMax[title]=80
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
<paragraph><custom name="credits_section" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="credits_section" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="credits_section" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 90 characters -->
```

gives

> Custom tag 'credits_section' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 80 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Credits**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 80 characters) | no |

- `title`: Default: "Credits".

The dialog shows these fields in this order; its screenshot (`images/credits_section-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-credits-section" data-exp-tag="credits_section" role="doc-credits" aria-labelledby="exp-tag-credits_section-1"><p class="exp-tag-credits-section__title" id="exp-tag-credits_section-1">Title</p><div class="exp-tag-credits-section__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-credits-section" data-exp-tag="credits_section" role="doc-credits" aria-labelledby="exp-tag-credits_section-1"><p class="exp-tag-credits-section__title" id="exp-tag-credits_section-1">Title</p><div class="exp-tag-credits-section__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-credits-section" data-exp-tag="credits_section" role="doc-credits" aria-labelledby="exp-tag-credits_section-1"><p class="exp-tag-credits-section__title" id="exp-tag-credits_section-1">Title</p><div class="exp-tag-credits-section__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "credits_section",
    "tag": "credits_section",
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
