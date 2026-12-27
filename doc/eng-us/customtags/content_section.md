# Named section (`content_section`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A section with its own heading that screen readers list as a region. A `section` landmark named by its heading; choose the level that fits the page outline.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[content_section]
Label=Named section
Description=A section with its own heading that screen readers list as a region.
Family=layout
Since=6.0.15
Icon=layout-text-window
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=level
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[level]=select
AttributeDefault[level]=h2
AttributeOptions[level]=h2;h3;h4;h5
AttributeLabel[level]=Heading level
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="content_section" custom:title="Title" custom:level="h2"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="content_section" title="Title" level="h2"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="content_section" level="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'content_section' at /section/paragraph[1]/custom[1]: The attribute 'level' must be one of: h2, h3, h4, h5.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Named section**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | yes |
| `level` | select | drop-down list: h2, h3, h4, h5 (default h2) | no |

The dialog shows these fields in this order; its screenshot (`images/content_section-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-content-section exp-tag-content-section--level-h2" data-exp-tag="content_section" aria-labelledby="exp-tag-content_section-1"><h2 class="exp-tag-content-section__title" id="exp-tag-content_section-1">Title</h2><div class="exp-tag-content-section__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-content-section exp-tag-content-section--level-h2" data-exp-tag="content_section" aria-labelledby="exp-tag-content_section-1"><h2 class="exp-tag-content-section__title" id="exp-tag-content_section-1">Title</h2><div class="exp-tag-content-section__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-content-section exp-tag-content-section--level-h2" data-exp-tag="content_section" aria-labelledby="exp-tag-content_section-1"><h2 class="exp-tag-content-section__title" id="exp-tag-content_section-1">Title</h2><div class="exp-tag-content-section__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "content_section",
    "tag": "content_section",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "level",
        "type": "select",
        "value": "h2"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
