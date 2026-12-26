# Scheduled content (`scheduled_content`)

A block custom tag of the family layout, since 6.0.15, switched on with `[CustomTagSettings] EnabledLibraryTags[]`. A passage shown only from a start date and until an end date. Pages are cached; the change shows with the next rendering after a date is reached. Clear the view cache of the page at the date when it matters.

Format of every part: [Custom tag definition reference](../reference/custom-tag-definition.md); the family: [overview](README.md).

## Definition

```ini
[scheduled_content]
Label=Scheduled content
Description=A passage shown only from a start date and until an end date.
Family=layout
Since=6.0.15
Icon=schedule
CustomAttributes[]
CustomAttributes[]=start
CustomAttributes[]=end
AttributeType[start]=date
AttributeLabel[start]=Show from
AttributeType[end]=date
AttributeLabel[end]=Show until
Contains=block
StyleSheets[]
StyleSheets[]=customtags/layout.css
```

## Stored form (ezxml)

The tag in stored rich text, its attributes in the `custom:` namespace (§12 of the reference):

```xml
<paragraph><custom name="scheduled_content"><paragraph>Text</paragraph></custom></paragraph>
```

## Typing it by hand

In the simplified XML input (imports, the REST and GraphQL content APIs, `exp:content` scripts), without the prefix:

```xml
<custom name="scheduled_content"><paragraph>Text</paragraph></custom>
```

An invalid value is refused; for example

```xml
<custom name="scheduled_content" start="tomorrow"><paragraph>x</paragraph></custom>
```

gives

> Custom tag 'scheduled_content' at /section/paragraph[1]/custom[1]: The attribute 'start' must be a date (YYYY-MM-DD).

## Inserting it with the online editor

1. Place the cursor where the tag goes.
2. Choose the custom tag button of the toolbar, then **Scheduled content**.
3. Fill in the dialog and choose **OK**. Double-click the tag to open the dialog again.

| Attribute | Type | Field in the dialog | Required |
|---|---|---|---|
| `start` | date | text field (Show from) | no |
| `end` | date | text field (Show until) | no |

The dialog shows these fields in this order; its screenshot (`images/scheduled_content-dialog.png`) is added once a site runs 6.0.15.

## Outputs

The HTML each output gets for the stored example above (style sheet and script links, printed once per text on the web, left out):

**Web**

```html
<div class="exp-tag exp-tag-scheduled-content" data-exp-tag="scheduled_content"><p>Text</p></div>
```

**E-mail**

```html
<div class="exp-tag exp-tag-scheduled-content" data-exp-tag="scheduled_content"><p>Text</p></div>
```

**Print and PDF**

```html
<div class="exp-tag exp-tag-scheduled-content" data-exp-tag="scheduled_content"><p>Text</p></div>
```

**API** (`customTags` of the rich text field in REST and GraphQL, next to the HTML):

```json
[
  {
    "name": "scheduled_content",
    "tag": "scheduled_content",
    "library": true,
    "inline": false,
    "attributes": [
      {
        "name": "start",
        "type": "date",
        "value": null
      },
      {
        "name": "end",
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
