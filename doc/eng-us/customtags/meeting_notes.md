# Meeting notes (`meeting_notes`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. Notes of a meeting with its date and attendees, holding decisions and action items.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[meeting_notes]
Label=Meeting notes
Description=Notes of a meeting with its date and attendees, holding decisions and action items.
Family=layout
Since=6.0.15
Icon=meeting
CustomAttributes[]
CustomAttributes[]=title
CustomAttributes[]=date
CustomAttributes[]=attendees
AttributeType[title]=text
AttributeRequired[title]=true
AttributeMax[title]=160
AttributeLabel[title]=Title
AttributeType[date]=date
AttributeRequired[date]=true
AttributeDefault[date]=2026-01-01
AttributeLabel[date]=Date
AttributeType[attendees]=text
AttributeMax[attendees]=500
AttributeLabel[attendees]=Attendees
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
SearchText[]
SearchText[]=title
SearchText[]=attendees
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="meeting_notes" custom:title="Title" custom:date="2026-01-01"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="meeting_notes" title="Title" date="2026-01-01"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="meeting_notes" date="tomorrow"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'meeting_notes' at /section/paragraph[1]/custom[1]: The attribute 'date' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Meeting notes**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `title` | text | text field (Title, at most 160 characters) | yes |
| `date` | date | text field (Date) | yes |
| `attendees` | text | text field (Attendees, at most 500 characters) | no |

The dialog shows these fields in this order; its screenshot (`images/meeting_notes-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<section class="exp-tag exp-tag-meeting-notes" data-exp-tag="meeting_notes" aria-labelledby="exp-tag-meeting_notes-1"><h3 class="exp-tag-meeting-notes__title" id="exp-tag-meeting_notes-1">Title</h3><p class="exp-tag-meeting-notes__meta"><time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-meeting-notes__body"><p>Text</p></div></section>
```

**E-mail**

```html
<section class="exp-tag exp-tag-meeting-notes" data-exp-tag="meeting_notes" aria-labelledby="exp-tag-meeting_notes-1"><h3 class="exp-tag-meeting-notes__title" id="exp-tag-meeting_notes-1">Title</h3><p class="exp-tag-meeting-notes__meta"><time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-meeting-notes__body"><p>Text</p></div></section>
```

**Print and PDF**

```html
<section class="exp-tag exp-tag-meeting-notes" data-exp-tag="meeting_notes" aria-labelledby="exp-tag-meeting_notes-1"><h3 class="exp-tag-meeting-notes__title" id="exp-tag-meeting_notes-1">Title</h3><p class="exp-tag-meeting-notes__meta"><time datetime="2026-01-01">2026-01-01</time></p><div class="exp-tag-meeting-notes__body"><p>Text</p></div></section>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "meeting_notes",
    "tag": "meeting_notes",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "title",
        "type": "text",
        "value": "Title"
      },
      {
        "name": "date",
        "type": "date",
        "value": "2026-01-01"
      },
      {
        "name": "attendees",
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
