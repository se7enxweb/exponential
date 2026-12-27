# Chapter opener (`chapter_opener`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The opening of a chapter with its number, title and subtitle.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[chapter_opener]
Label=Chapter opener
Description=The opening of a chapter with its number, title and subtitle.
Family=layout
Since=6.0.15
Icon=bookmark
CustomAttributes[]
CustomAttributes[]=number
CustomAttributes[]=title
CustomAttributes[]=subtitle
AttributeType[number]=text
AttributeMax[number]=16
AttributeLabel[number]=Number
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[subtitle]=text
AttributeMax[subtitle]=200
AttributeLabel[subtitle]=Subtitle
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=subtitle
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="chapter_opener" custom:title="Title"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="chapter_opener" title="Title"></custom>
```

An invalid value is refused; for example

```xml
<custom name="chapter_opener" number="xxxxxxxxxxxxxxxxxxxxxxxxxx"></custom>
```

gives

> Custom tag 'chapter_opener' at /section/paragraph[1]/custom[1]: The attribute 'number' must be at most 16 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Chapter opener**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `number` | text | text field (Number, at most 16 characters) | no |
| `title` | text | text field (Title, at most 160 characters) | yes |
| `subtitle` | text | text field (Subtitle, at most 200 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/chapter_opener-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<header class="exp-tag exp-tag-chapter-opener" data-exp-tag="chapter_opener"><h2 class="exp-tag-chapter-opener__title">Title</h2></header>
```

**E-mail**

```html
<header class="exp-tag exp-tag-chapter-opener" data-exp-tag="chapter_opener"><h2 class="exp-tag-chapter-opener__title">Title</h2></header>
```

**Print and PDF**

```html
<header class="exp-tag exp-tag-chapter-opener" data-exp-tag="chapter_opener"><h2 class="exp-tag-chapter-opener__title">Title</h2></header>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "chapter_opener",
    "tag": "chapter_opener",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "number",
        "type": "text",
        "value": null
      },
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "subtitle",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
