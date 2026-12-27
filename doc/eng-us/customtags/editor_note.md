# Editor's note (`editor_note`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A note from the editors about the text, its context or how it was made.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[editor_note]
Label=Editor's note
Description=A note from the editors about the text, its context or how it was made.
Family=layout
Since=6.0.15
Icon=pencil-square
CustomAttributes[]
CustomAttributes[]=author
CustomAttributes[]=date
AttributeType[author]=text
AttributeMax[author]=120
AttributeLabel[author]=Author
AttributeType[date]=date
AttributeLabel[date]=Date
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="editor_note"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="editor_note"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="editor_note" date="tomorrow"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'editor_note' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Editor's note**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `author` | text | text field (Author, at most 120 characters) | no |
| `date` | date | text field (Date) | no |

The dialog shows these fields in this order; its screenshot (`images/editor_note-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<aside class="exp-tag exp-tag-editor-note" data-exp-tag="editor_note" role="note" aria-labelledby="exp-tag-editor_note-1"><p class="exp-tag-editor-note__title" id="exp-tag-editor_note-1">Editor’s note</p><div class="exp-tag-editor-note__body"><p>Text</p></div></aside>
```

**E-mail**

```html
<aside class="exp-tag exp-tag-editor-note" data-exp-tag="editor_note" role="note" aria-labelledby="exp-tag-editor_note-1"><p class="exp-tag-editor-note__title" id="exp-tag-editor_note-1">Editor’s note</p><div class="exp-tag-editor-note__body"><p>Text</p></div></aside>
```

**Print and PDF**

```html
<aside class="exp-tag exp-tag-editor-note" data-exp-tag="editor_note" role="note" aria-labelledby="exp-tag-editor_note-1"><p class="exp-tag-editor-note__title" id="exp-tag-editor_note-1">Editor’s note</p><div class="exp-tag-editor-note__body"><p>Text</p></div></aside>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "editor_note",
    "tag": "editor_note",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "author",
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
    "text": "Text",
    "children": []
  }
]
```
