# Verse (`verse`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A poem or song lyrics with their line breaks and indents kept.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[verse]
Label=Verse
Description=A poem or song lyrics with their line breaks and indents kept.
Family=layout
Since=6.0.15
Icon=text-left
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=author
AttributeType[title]=text
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=author
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="verse" custom:title="Title"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="verse" title="Title"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="verse" title="xxxxxxxxxxxx..."><paragraph>x</paragraph></custom>  <!-- 170 characters -->
```

gives

> Custom tag 'verse' at /section/paragraph[1]/custom[1]: The attribute 'title' must be at most 160 characters long.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Verse**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | no |
| `author` | text | text field (Author, at most 120 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/verse-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse"><p class="exp-tag-verse__title">Title</p><div class="exp-tag-verse__body"><p>Text</p></div></figure>
```

**E-mail**

```html
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse"><p class="exp-tag-verse__title">Title</p><div class="exp-tag-verse__body"><p>Text</p></div></figure>
```

**Print and PDF**

```html
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse"><p class="exp-tag-verse__title">Title</p><div class="exp-tag-verse__body"><p>Text</p></div></figure>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "verse",
    "tag": "verse",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "author",
        "type": "text",
        "value": null
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
