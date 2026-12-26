# Title page (`title_page`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. The title page of a report or long document: title, subtitle, author, organization and date.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[title_page]
Label=Title page
Description=The title page of a report or long document: title, subtitle, author, organization and date.
Family=layout
Since=6.0.15
Icon=title-page
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=subtitle
CustomAttributes[]=author
CustomAttributes[]=organization
CustomAttributes[]=date
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=200
AttributeLabel[title]=Title
AttributeType[subtitle]=text
AttributeMax[subtitle]=200
AttributeLabel[subtitle]=Subtitle
AttributeType[author]=text
AttributeMax[author]=160
AttributeLabel[author]=Author
AttributeType[organization]=text
AttributeMax[organization]=160
AttributeLabel[organization]=Organization
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=none
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=subtitle
SearchText[]=author
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="title_page" custom:title="Title"></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="title_page" title="Title"></custom>
```

An invalid value is refused; for example

```xml
<custom name="title_page" date="tomorrow"></custom>
```

gives

> Custom tag 'title_page' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Title page**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 200 characters) | yes |
| `subtitle` | text | text field (Subtitle, at most 200 characters) | no |
| `author` | text | text field (Author, at most 160 characters) | no |
| `organization` | text | text field (Organization, at most 160 characters) | no |
| `date` | date | text field (Date) | no |

The dialog shows these fields in this order; its screenshot (`images/title_page-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<header class="exp-tag exp-tag-title-page" data-exp-tag="title_page"><h1 class="exp-tag-title-page__title">Title</h1></header>
```

**E-mail**

```html
<header class="exp-tag exp-tag-title-page" data-exp-tag="title_page"><h1 class="exp-tag-title-page__title">Title</h1></header>
```

**Print and PDF**

```html
<header class="exp-tag exp-tag-title-page" data-exp-tag="title_page"><h1 class="exp-tag-title-page__title">Title</h1></header>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "title_page",
    "tag": "title_page",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "subtitle",
        "type": "text",
        "value": null
      },
      {
        "name": "author",
        "type": "text",
        "value": null
      },
      {
        "name": "organization",
        "type": "text",
        "value": null
      },
      {
        "name": "date",
        "type": "date",
        "value": null
      }
    ],
    "errors": [],
    "text": "",
    "children": []
  }
]
```
