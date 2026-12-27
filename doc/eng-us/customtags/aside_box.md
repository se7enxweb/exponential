# Aside box (`aside_box`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Related content beside the main text, such as background or a side story. An `aside` landmark named by its title.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[aside_box]
Label=Aside box
Description=Related content beside the main text, such as background or a side story.
Family=layout
Since=6.0.15
Icon=layout-sidebar-reverse
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=position
AttributeType[title]=text
AttributeMax[title]=120
AttributeLabel[title]=Title
AttributeType[position]=select
AttributeDefault[position]=inline
AttributeOptions[position]=inline;start;end
AttributeLabel[position]=Position
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="aside_box" custom:title="Title" custom:position="inline"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="aside_box" title="Title" position="inline"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="aside_box" position="purple"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'aside_box' at /section/paragraph[1]/custom[1]: The attribute 'position' must be one of: inline, start, end.

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Aside box**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 120 characters) | no |
| `position` | select | drop-down list: inline, start, end (default inline) | no |

- `position`: start and end float the box on wide screens.

The dialog shows these fields in this order; its screenshot (`images/aside_box-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-aside-box exp-tag-aside-box--position-inline" data-exp-tag="aside_box" aria-labelledby="exp-tag-aside_box-1"><p class="exp-tag-aside-box__title" id="exp-tag-aside_box-1">Title</p><div class="exp-tag-aside-box__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-aside-box exp-tag-aside-box--position-inline" data-exp-tag="aside_box" aria-labelledby="exp-tag-aside_box-1"><p class="exp-tag-aside-box__title" id="exp-tag-aside_box-1">Title</p><div class="exp-tag-aside-box__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-aside-box exp-tag-aside-box--position-inline" data-exp-tag="aside_box" aria-labelledby="exp-tag-aside_box-1"><p class="exp-tag-aside-box__title" id="exp-tag-aside_box-1">Title</p><div class="exp-tag-aside-box__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "aside_box",
    "tag": "aside_box",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "position",
        "type": "select",
        "value": "inline"
      }
    ],
    "errors": [],
    "text": "Text",
    "children": []
  }
]
```
